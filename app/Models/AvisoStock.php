<?php

require_once __DIR__ . '/Conexion.php';

class AvisoStock extends Conexion
{
    /**
     * Anota a alguien que espera un talle. Si ya estaba esperando ese mismo talle, no lo duplica.
     * Devuelve null si salió bien, o el texto del error.
     */
    public function crear(int $idVariante, string $telefono, ?string $nombre): ?string
    {
        $telefono = preg_replace('/\D/', '', $telefono);
        if (strlen($telefono) < 8 || strlen($telefono) > 15) {
            return 'Revisá el número de WhatsApp.';
        }
        $nombre = $nombre !== null && trim($nombre) !== '' ? mb_substr(trim($nombre), 0, 80) : null;

        $stmt = $this->db->prepare(
            "SELECT pv.id_producto FROM producto_variantes pv
             INNER JOIN productos p ON p.id_producto = pv.id_producto
             WHERE pv.id_variante = ? AND p.eliminado_at IS NULL"
        );
        $stmt->bind_param("i", $idVariante);
        $stmt->execute();
        $v = $stmt->get_result()->fetch_assoc();
        if (!$v) {
            return 'Ese producto ya no existe.';
        }

        // ¿Ya está esperando este talle?
        $stmt = $this->db->prepare("SELECT 1 FROM avisos_stock WHERE id_variante = ? AND telefono = ? AND avisado_at IS NULL LIMIT 1");
        $stmt->bind_param("is", $idVariante, $telefono);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            return null;
        }

        $idProducto = (int) $v['id_producto'];
        $stmt = $this->db->prepare("INSERT INTO avisos_stock (id_producto, id_variante, nombre, telefono) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $idProducto, $idVariante, $nombre, $telefono);
        $stmt->execute();

        return null;
    }

    /**
     * Avisos pendientes, agrupados por talle.
     * Devuelve ['volvio' => [...], 'esperando' => [...]]
     */
    public function pendientesAgrupados(): array
    {
        $filas = $this->db->query(
            "SELECT a.*, p.nombre AS producto, p.slug, t.nombre AS talle, c.nombre AS color,
                    (pv.stock - pv.stock_reservado) AS disponible, pv.activo AS variante_activa
             FROM avisos_stock a
             INNER JOIN producto_variantes pv ON pv.id_variante = a.id_variante
             INNER JOIN productos p ON p.id_producto = a.id_producto
             LEFT JOIN talles t  ON t.id_talle = pv.id_talle
             LEFT JOIN colores c ON c.id_color = pv.id_color
             WHERE a.avisado_at IS NULL AND p.eliminado_at IS NULL
             ORDER BY p.nombre ASC, t.orden ASC, a.creado_at ASC"
        )->fetch_all(MYSQLI_ASSOC);

        $grupos = ['volvio' => [], 'esperando' => []];
        foreach ($filas as $f) {
            $parte = (int) $f['disponible'] > 0 && (int) $f['variante_activa'] === 1 ? 'volvio' : 'esperando';
            $clave = (int) $f['id_variante'];

            if (!isset($grupos[$parte][$clave])) {
                $grupos[$parte][$clave] = [
                    'producto'    => $f['producto'],
                    'slug'        => $f['slug'],
                    'id_producto' => (int) $f['id_producto'],
                    'variante'    => variante_texto($f['talle'], $f['color']),
                    'disponible'  => (int) $f['disponible'],
                    'personas'    => [],
                ];
            }
            $grupos[$parte][$clave]['personas'][] = $f;
        }

        // Lo más pedido primero
        foreach ($grupos as &$lista) {
            uasort($lista, fn($a, $b) => count($b['personas']) <=> count($a['personas']));
            $lista = array_values($lista);
        }
        unset($lista);

        return $grupos;
    }

    /** Para los avisos del menú y del dashboard. */
    public function contar(): array
    {
        $r = $this->db->query(
            "SELECT COUNT(*) AS pendientes,
                    COALESCE(SUM((pv.stock - pv.stock_reservado) > 0 AND pv.activo = 1), 0) AS para_avisar
             FROM avisos_stock a
             INNER JOIN producto_variantes pv ON pv.id_variante = a.id_variante
             INNER JOIN productos p ON p.id_producto = a.id_producto
             WHERE a.avisado_at IS NULL AND p.eliminado_at IS NULL"
        )->fetch_assoc();

        return array_map('intval', $r);
    }

    /** Marca como avisados, o los quita de la lista. */
    public function marcar(array $ids, string $accion): int
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return 0;
        }
        $lista = implode(',', $ids);   // enteros

        $this->db->query($accion === 'quitar'
            ? "DELETE FROM avisos_stock WHERE id_aviso IN ($lista)"
            : "UPDATE avisos_stock SET avisado_at = NOW() WHERE id_aviso IN ($lista) AND avisado_at IS NULL");

        return $this->db->affected_rows;
    }
}