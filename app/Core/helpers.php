<?php

function generarSlug($texto)
{
    $texto = mb_strtolower(trim((string) $texto), 'UTF-8');

    $texto = strtr($texto, [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
        'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        'â' => 'a', 'ê' => 'e', 'î' => 'i', 'ô' => 'o', 'û' => 'u',
        'ñ' => 'n', 'ç' => 'c',
    ]);

    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);

    return trim($texto, '-');
}

/** "42 / Negro", o solo "42" si no tiene color (o solo el color si no tiene talle). */
function variante_texto(?string $talle, ?string $color): string
{
    return implode(' / ', array_filter([trim((string) $talle), trim((string) $color)], 'strlen'));
}

/** URL del listado de productos tal como la dejó el admin (con filtros, orden y página). */
function url_listado_productos(): string
{
    $url = $_SESSION['productos_lista_url'] ?? '';

    // Solo se acepta una URL del propio listado
    return strpos($url, BASE_URL . '/admin/productos') === 0 ? $url : BASE_URL . '/admin/productos';
}

/** URL completa (con https y dominio) a partir de una ruta del sitio. Las redes la necesitan así. */
function url_absoluta(string $ruta = ''): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return ($https ? 'https' : 'http') . '://' . $host . BASE_URL . '/' . ltrim($ruta, '/');
}

/** Precio con un % de descuento aplicado (redondeado a centavos). */
function precio_con_descuento(float $precio, float $pct): float
{
    if ($pct <= 0) {
        return $precio;
    }

    return round($precio * (1 - min($pct, 100) / 100), 2);
}

/**
 * Precio real de una variante, con la promoción vigente aplicada.
 * $v tiene que traer: precio (especial o null), precio_base y las columnas de
 * Promocion::columnasDescuento() (descuento_pct, descuento_id_promocion).
 *
 * Devuelve: precio (el que se cobra), lista (sin descuento), pct e id_promocion (null si no hay).
 */
function precio_item(array $v): array
{
    $lista = ($v['precio'] ?? null) !== null && $v['precio'] !== ''
        ? (float) $v['precio']
        : (float) $v['precio_base'];

    $pct = (float) ($v['descuento_pct'] ?? 0);

    return [
        'precio'       => precio_con_descuento($lista, $pct),
        'lista'        => $lista,
        'pct'          => $pct,
        'id_promocion' => $pct > 0 ? (int) ($v['descuento_id_promocion'] ?? 0) ?: null : null,
    ];
}

/** "25" o "12,5" (sin decimales de más) */
function pct_texto(float $pct): string
{
    return rtrim(rtrim(number_format($pct, 2, ',', ''), '0'), ',');
}

/**
 * Precio para la tienda: si hay descuento, el final grande y el de lista tachado.
 * $claseFinal: clases del precio final (tamaño, peso).
 */
function html_precio(float $lista, float $pct = 0, string $claseFinal = 'font-bold'): string
{
    $fmt = fn($n) => '$' . number_format($n, 0, ',', '.');

    if ($pct <= 0) {
        return '<span class="' . $claseFinal . '">' . $fmt($lista) . '</span>';
    }

    return '<span class="' . $claseFinal . '" style="color: var(--color-acento)">' . $fmt(precio_con_descuento($lista, $pct)) . '</span>'
         . ' <span class="text-sm text-gray-400 line-through font-normal">' . $fmt($lista) . '</span>';
}

/** Etiqueta de oferta para poner sobre la foto (esquina superior derecha). */
function html_badge_oferta(float $pct, ?string $etiqueta = null): string
{
    if ($pct <= 0) {
        return '';
    }

    $texto = ($etiqueta ? htmlspecialchars($etiqueta) . ' ' : '') . '-' . pct_texto($pct) . '%';

    return '<span class="absolute top-3 right-3 bg-red-600 text-white text-xs font-bold px-2.5 py-1 rounded-full shadow-sm">'
         . $texto . '</span>';
}

/** Número para el CSV, como lo entiende el Excel en español: 89000 o 89000,5 */
function numero_csv($n): string
{
    if ($n === null || $n === '') {
        return '';
    }
    $n = (float) $n;
    return floor($n) == $n ? (string) (int) $n : str_replace('.', ',', rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.'));
}

/**
 * Lee un número escrito "a la argentina" o no: "89.000,50", "89000,50", "89000.50", "$ 89.000".
 * Devuelve null si está vacío, o false si no es un número.
 */
function leer_numero($valor)
{
    $v = trim(str_replace(['$', ' ', "\xC2\xA0"], '', (string) $valor));

    if ($v === '') {
        return null;
    }

    if (strpos($v, ',') !== false) {
        // Coma decimal: los puntos son de miles
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
    } elseif (substr_count($v, '.') > 1) {
        // Varios puntos: son de miles (89.000.000)
        $v = str_replace('.', '', $v);
    }

    return is_numeric($v) ? (float) $v : false;
}

/**
 * Seña de un producto por encargue.
 * $v: fila con encargue_sena_tipo, encargue_sena_pct y encargue_sena_monto
 */
function sena_encargue(array $v, float $precioUnitario, int $cantidad): float
{
    if (($v['encargue_sena_tipo'] ?? 'pct') === 'monto') {
        $porUnidad = min((float) ($v['encargue_sena_monto'] ?? 0), $precioUnitario);
        return round($porUnidad * $cantidad, 2);
    }
    return round($precioUnitario * $cantidad * (float) ($v['encargue_sena_pct'] ?? 0) / 100, 2);
}

/**
 * "3 cuotas sin interés de $29.667" (o null si no aplica).
 * $corto = true → "3 x $29.667 sin interés" (para las tarjetas)
 */
function texto_cuotas(float $precio, array $conf, bool $corto = false): ?string
{
    $cant  = (int) ($conf['cuotas_cantidad'] ?? 0);
    $desde = (float) ($conf['cuotas_desde'] ?? 0);

    if ($cant < 2 || $precio <= 0 || $precio < $desde) {
        return null;
    }
    $cuota = '$' . number_format($precio / $cant, 0, ',', '.');

    return $corto
        ? $cant . ' x ' . $cuota . ' sin interés'
        : $cant . ' cuotas sin interés de ' . $cuota;
}

/** Monto desde el que el envío es gratis (0 = no hay envío gratis). */
function envio_gratis_desde(array $conf): float
{
    return max(0, (float) ($conf['envio_gratis_desde'] ?? 0));
}