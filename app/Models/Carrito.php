<?php

require_once __DIR__ . '/Conexion.php';

class Carrito extends Conexion
{
        public function buscarVarianteDetalle($id_variante)
    {
        $sql = "SELECT
                    pv.*,
                    (pv.stock - pv.stock_reservado) AS disponible,
                    p.nombre       AS producto,
                    p.precio_base,
                    p.precio_consultar,
                    p.precio_costo,
                    p.id_producto,
                    p.slug,
                    p.por_encargue,
                    p.encargue_demora,
                    p.encargue_sena_pct,
                    p.encargue_sena_tipo,
                    p.encargue_sena_monto,
                    t.nombre AS talle,
                    c.nombre AS color,
                    (
                        SELECT pf.imagen
                        FROM producto_fotos pf
                        WHERE pf.id_producto = p.id_producto
                        ORDER BY pf.principal DESC, pf.orden ASC, pf.id_foto ASC
                        LIMIT 1
                    ) AS foto,
                    " . Promocion::columnasDescuento('p') . "
                FROM producto_variantes pv
                INNER JOIN productos p ON p.id_producto = pv.id_producto
                LEFT JOIN talles t ON t.id_talle = pv.id_talle
                LEFT JOIN colores c ON c.id_color = pv.id_color
                WHERE pv.id_variante = ?
                AND p.eliminado_at IS NULL
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id_variante);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

        /** Foto principal de un producto (para el panel del carrito). */
    public function fotoProducto(int $idProducto): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT imagen FROM producto_fotos WHERE id_producto = ?
             ORDER BY principal DESC, orden ASC, id_foto ASC LIMIT 1"
        );
        $stmt->bind_param("i", $idProducto);
        $stmt->execute();
        $f = $stmt->get_result()->fetch_assoc();

        return $f['imagen'] ?? null;
    }
}