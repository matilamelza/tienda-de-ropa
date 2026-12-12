<?php

class EncargueController extends Controller
{
    /** Pantalla de encargues: para pedir, en camino y llegados. */
    public function index()
    {
        $msg = $_SESSION['encargues_msg'] ?? null;
        unset($_SESSION['encargues_msg']);

        $this->view('admin/encargues/index', [
            'grupos' => (new GestionPedido())->encarguesAgrupados(),
            'msg'    => $msg,
        ]);
    }

    /** Avanza encargues (desde la pantalla de Encargues o desde un pedido). */
    public function avanzar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . '/admin/encargues');
        }

        $res = (new GestionPedido())->avanzarItems((array) ($_POST['ids'] ?? []), $_POST['paso'] ?? '');

        // Si viene de un pedido, vuelve al pedido
        $idPedido = (int) ($_POST['volver_pedido'] ?? 0);
        if ($idPedido) {
            $_SESSION['pedido_msg'] = [$res['ok'] ? 'ok' : 'error', $res['mensaje']];
            $this->redirect(BASE_URL . '/admin/pedido/' . $idPedido);
        }

        $_SESSION['encargues_msg'] = [$res['ok'] ? 'ok' : 'error', $res['mensaje']];
    $this->redirect(BASE_URL . '/admin/encargues');
    }
}