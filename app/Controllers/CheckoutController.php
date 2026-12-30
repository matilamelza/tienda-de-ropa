<?php

class CheckoutController extends Controller
{
    /**
     * Arma los productos del carrito con el precio real (promoción incluida),
     * marca los que son por encargue y calcula la seña.
     * Devuelve [items, total, sena, hayFaltante]
     *   $paraGuardar = true → devuelve los ítems con el formato que guarda el pedido
     */
    private function armarItems(bool $paraGuardar): array
    {
        $carritoModel = new Carrito();
        $items    = [];
        $total    = 0;
        $sena     = 0;
        $faltante = false;

        foreach ($_SESSION['carrito'] ?? [] as $id_variante => $itemCarrito) {
            $variante = $carritoModel->buscarVarianteDetalle((int) $id_variante);
            if (!$variante) {
                $faltante = true;
                continue;
            }

            $esEncargue = (int) ($variante['por_encargue'] ?? 0) === 1;
            $cantidad   = (int) $itemCarrito['cantidad'];

            // Sin stock suficiente (y no es encargue)
            if (!$esEncargue && $variante['disponible'] < $cantidad) {
                $faltante = true;
                continue;
            }

            if ((int) ($variante['precio_consultar'] ?? 0) === 1) {
                $faltante = true;
                continue;
            }

            // Mismo precio que vio en el carrito (con la promoción vigente)
            $px       = precio_item($variante);
            $precio   = (float) $px['precio'];
            $subtotal = round($precio * $cantidad, 2);
            $senaItem = $esEncargue ? sena_encargue($variante, $precio, $cantidad) : 0;

            if ($paraGuardar) {
                $items[] = [
                    'id_variante'     => (int) $id_variante,
                    'producto'        => $variante['producto'],
                    'talle'           => $variante['talle'],
                    'color'           => $variante['color'] ?? '',
                    'cantidad'        => $cantidad,
                    'precio_unitario' => $precio,
                    'precio_lista'    => (float) $px['lista'],
                    'id_promocion'    => $px['id_promocion'] ?? null,
                    'costo_unitario'  => $variante['precio_costo'] !== null ? (float) $variante['precio_costo'] : null,
                    'subtotal'        => $subtotal,
                    'encargue'        => $esEncargue,
                ];
            } else {
                $items[] = [
                    'variante' => $variante,
                    'precio'   => $precio,
                    'lista'    => (float) $px['lista'],
                    'pct'      => (float) $px['pct'],
                    'cantidad' => $cantidad,
                    'subtotal' => $subtotal,
                    'encargue' => $esEncargue,
                    'sena'     => $senaItem,
                ];
            }

            $total += $subtotal;
            $sena  += $senaItem;
        }

        return [$items, round($total, 2), round($sena, 2), $faltante];
    }

    public function index()
    {
        $clienteLogueado = $_SESSION['cliente'] ?? null;
        $cfgTienda       = new ConfiguracionTienda();
        $permiteInvitado = $cfgTienda->get('permitir_invitados', '1') === '1';
        $modoInvitado    = $permiteInvitado && isset($_GET['invitado']) && $_GET['invitado'] == 1;

        if (!$clienteLogueado && !$modoInvitado) {
            $this->redirect(BASE_URL . '/ingresar');
        }

        if (empty($_SESSION['carrito'])) {
            $this->redirect(BASE_URL . '/carrito');
        }

        [$items, $total, $sena, $faltante] = $this->armarItems(false);

        // Si algo se quedó sin stock, vuelve al carrito, que ajusta las cantidades
        if ($faltante || !$items) {
            $this->redirect(BASE_URL . '/carrito');
        }

        $this->view('checkout/index', [
            'items'           => $items,
            'total'           => $total,
            'sena'            => $sena,
            'categoriasMenu'  => (new Categoria())->listarMenu(),
            'clienteLogueado' => $clienteLogueado,
        ], 'tienda');
    }

    public function guardar()
    {
        $cfgTienda = new ConfiguracionTienda();
        if (empty($_SESSION['cliente']) && $cfgTienda->get('permitir_invitados', '1') !== '1') {
            $this->redirect(BASE_URL . '/ingresar');
        }

        if (empty($_SESSION['carrito'])) {
            $this->redirect(BASE_URL . '/carrito');
        }

        [$items, $total, $sena, $faltante] = $this->armarItems(true);

        if ($faltante || !$items) {
            $this->redirect(BASE_URL . '/carrito');
        }

        $pedidoModel = new Pedido();

        try {
            $pedidoModel->begin();

            $cliente = $pedidoModel->buscarCliente($_POST['telefono'], $_POST['email']);

            if ($cliente) {
                $id_cliente = $cliente['id_cliente'];
            } else {
                $id_cliente = $pedidoModel->crearCliente([
                    'nombre'    => trim($_POST['nombre']),
                    'apellido'  => trim($_POST['apellido'] ?? ''),
                    'email'     => trim($_POST['email'] ?? ''),
                    'telefono'  => trim($_POST['telefono'] ?? ''),
                    'direccion' => trim($_POST['direccion'] ?? ''),
                    'localidad' => trim($_POST['localidad'] ?? '')
                ]);
            }

            $id_usuario_cliente = isset($_SESSION['cliente'])
                ? (int) $_SESSION['cliente']['id_usuario_cliente']
                : null;

            $id_pedido = $pedidoModel->crearPedido(
                $id_cliente,
                $id_usuario_cliente,
                $total,
                trim($_POST['observaciones'] ?? '')
            );

            foreach ($items as $item) {
                $pedidoModel->agregarItem($id_pedido, $item);
            }

            if ($sena > 0) {
                $pedidoModel->guardarSena($id_pedido, $sena);
            }

            $pedidoModel->commit();

            // Estadísticas: qué visitante hizo el pedido y de qué campaña venía
            if (!visita_ignorada()) {
                $pedidoModel->marcarOrigen($id_pedido, visitante_id(), campania_actual());
            }

            // Subtotal, origen e historial inicial
            (new GestionPedido())->inicializar($id_pedido, 'web');

            unset($_SESSION['carrito']);
            unset($_SESSION['ultimo_pedido_whatsapp']);

            // ── Link de WhatsApp con el detalle del pedido ──────────────────
            $telefonoTienda = preg_replace('/\D/', '', $cfgTienda->get('tienda_whatsapp'));

            if ($telefonoTienda !== '') {
                $mensaje  = "Hola, quiero consultar por mi pedido #" . $id_pedido . "\n\n";
                $mensaje .= "Detalle del pedido:\n";

                foreach ($items as $item) {
                    $mensaje .= "- " . $item['producto'] . " ";
                    $mensaje .= "(" . variante_texto($item['talle'], $item['color']) . ") ";
                    $mensaje .= "x" . $item['cantidad'] . " - $";
                    $mensaje .= number_format($item['subtotal'], 2, ',', '.');
                    $mensaje .= !empty($item['encargue']) ? " (por encargue)" : '';
                    $mensaje .= "\n";
                }

                $mensaje .= "\nTotal: $" . number_format($total, 2, ',', '.');
                if ($sena > 0) {
                    $mensaje .= "\nSeña por los productos por encargue: $" . number_format($sena, 2, ',', '.');
                }
                $mensaje .= "\n\nMis datos:";
                $mensaje .= "\nNombre: " . trim($_POST['nombre'] . ' ' . ($_POST['apellido'] ?? ''));
                $mensaje .= "\nTeléfono: " . ($_POST['telefono'] ?? '');
                $mensaje .= "\nEmail: " . ($_POST['email'] ?? '');

                $_SESSION['ultimo_pedido_whatsapp'] = "https://wa.me/" . $telefonoTienda . "?text=" . urlencode($mensaje);
            }

            $this->redirect(BASE_URL . '/pedido/gracias?id=' . $id_pedido);

        } catch (Exception $e) {
            $pedidoModel->rollback();
            die('Error al guardar el pedido: ' . $e->getMessage());
        }
    }

    public function gracias()
    {
        $categoriaModel = new Categoria();
        $categoriasMenu = $categoriaModel->listarMenu();

        $this->view('checkout/gracias', [
            'categoriasMenu' => $categoriasMenu,
            'id_pedido'      => (int) ($_GET['id'] ?? 0)
        ], 'tienda');
    }
}