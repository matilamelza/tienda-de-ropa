<?php
$fotosArray = [];
while ($f = $fotos->fetch_assoc()) {
    $fotosArray[] = $f;
}

$fotoPrincipal = $fotosArray[0]['imagen'] ?? null;
$urlsFotos     = array_map(fn($f) => BASE_URL . '/public/uploads/productos/' . $f['imagen'], $fotosArray);

$variantesArray = [];
while ($v = $variantes->fetch_assoc()) {
    $variantesArray[] = $v;
}

// Solo variantes activas, y si el producto maneja colores o no
$variantesArray = array_values(array_filter($variantesArray, fn($v) => (int) $v['activo'] === 1));
$hayColores     = count(array_filter(array_column($variantesArray, 'color'))) > 0;

$metodosPago = trim($conf['metodos_pago'] ?? '');
$politica    = trim($conf['politica_cambios'] ?? '');

// Promoción vigente del producto
$pctDesc = !empty($descuento) ? (float) $descuento['pct'] : 0;

// Ruta de navegación (si el modelo trae el slug de la categoría, se linkea)
$catSlug = $producto['categoria_slug'] ?? null;
$marca   = $producto['marca'] ?? null;


// Venta por encargue
$porEncargue = (int) ($producto['por_encargue'] ?? 0) === 1;
$demora      = trim((string) ($producto['encargue_demora'] ?? ''));
$senaPct     = (float) ($producto['encargue_sena_pct'] ?? 30);
$senaTipo  = ($producto['encargue_sena_tipo'] ?? 'pct') === 'monto' ? 'monto' : 'pct';
$senaMonto = (float) ($producto['encargue_sena_monto'] ?? 0);

// Precio a consultar: no se muestra el precio y se consulta por WhatsApp
$precioOculto = (int) ($producto['precio_consultar'] ?? 0) === 1;

// WhatsApp de la tienda (para "Consultar")
$whatsappTienda = preg_replace('/\D/', '', $conf['tienda_whatsapp'] ?? '');

// Datos para Google (schema.org)
$hayStock    = count(array_filter($variantesArray, fn($v) => (int) $v['stock_disponible'] > 0)) > 0;
$precioFinal = $pctDesc > 0 ? precio_con_descuento((float) $producto['precio_base'], $pctDesc) : (float) $producto['precio_base'];
$urlProducto = url_absoluta('/producto/' . $producto['slug']);
$schema = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Product',
    'name'        => $producto['nombre'],
    'description' => trim((string) ($producto['descripcion'] ?? '')) ?: $producto['nombre'],
    'image'       => array_map('url_absoluta', array_map(fn($f) => '/public/uploads/productos/' . $f['imagen'], $fotosArray)),
    'category'    => $producto['categoria'],
    'offers'      => [
        '@type'         => 'Offer',
        'url'           => $urlProducto,
        'priceCurrency' => 'ARS',
        'price'         => number_format($precioFinal, 2, '.', ''),
        'availability'  => $porEncargue ? 'https://schema.org/PreOrder' : ($hayStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'),
        'itemCondition' => 'https://schema.org/NewCondition',
    ],
];
if ($precioOculto) {
    unset($schema['offers']);   // sin precio para Google
}
if ($marca) {
    $schema['brand'] = ['@type' => 'Brand', 'name' => $marca];
}

?>

<section class="max-w-7xl mx-auto px-4 py-10">

    <!-- Ruta de navegación -->
    <nav class="mb-6 text-sm text-gray-500 flex flex-wrap items-center gap-1.5" aria-label="Estás en">
        <a href="<?= BASE_URL ?>/tienda" class="hover:text-gray-900">Inicio</a>
        <span class="text-gray-300">›</span>
        <?php if ($catSlug): ?>
            <a href="<?= BASE_URL ?>/categoria/<?= htmlspecialchars($catSlug) ?>" class="hover:text-gray-900"><?= htmlspecialchars($producto['categoria']) ?></a>
        <?php else: ?>
            <span><?= htmlspecialchars($producto['categoria']) ?></span>
        <?php endif; ?>
        <span class="text-gray-300">›</span>
        <span class="text-gray-900 truncate max-w-[60vw]"><?= htmlspecialchars($producto['nombre']) ?></span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">

        <!-- GALERÍA -->
        <div>
            <div id="galeria" class="relative bg-gray-100 rounded-3xl overflow-hidden aspect-[4/5] select-none group">
                <?php if ($fotoPrincipal): ?>
                    <img id="imagenPrincipal"
                         src="<?= htmlspecialchars($urlsFotos[0]) ?>"
                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                         class="w-full h-full object-cover cursor-zoom-in transition-opacity duration-200"
                         draggable="false"
                         onclick="abrirVisor(fotoActual)">

                    <!-- Lupa -->
                    <span class="absolute bottom-3 right-3 bg-white/85 text-gray-700 text-xs px-2.5 py-1 rounded-full shadow-sm pointer-events-none">
                        🔍 Tocá para ampliar
                    </span>

                    <?php if (count($urlsFotos) > 1): ?>
                        <!-- Flechas (compu) -->
                        <button type="button" onclick="mostrarFoto(fotoActual - 1)" aria-label="Foto anterior"
                                class="hidden md:flex absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 items-center justify-center rounded-full bg-white/85 shadow opacity-0 group-hover:opacity-100 transition">
                            ‹
                        </button>
                        <button type="button" onclick="mostrarFoto(fotoActual + 1)" aria-label="Foto siguiente"
                                class="hidden md:flex absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 items-center justify-center rounded-full bg-white/85 shadow opacity-0 group-hover:opacity-100 transition">
                            ›
                        </button>

                        <!-- Puntitos (celular) -->
                        <div class="md:hidden absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-1.5">
                            <?php foreach ($urlsFotos as $i => $u): ?>
                                <span class="punto-foto w-2 h-2 rounded-full <?= $i === 0 ? 'bg-white' : 'bg-white/50' ?> shadow"></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-gray-400">
                        Sin imagen
                    </div>
                <?php endif; ?>

                <?php if (!$precioOculto): ?>
                    <?= html_badge_oferta($pctDesc, $descuento['etiqueta'] ?? null) ?>
                <?php endif; ?>
            </div>

            <?php if (count($fotosArray) > 1): ?>
                <div class="grid grid-cols-5 gap-3 mt-4">
                    <?php foreach ($urlsFotos as $i => $u): ?>
                        <button type="button"
                                onclick="mostrarFoto(<?= $i ?>)"
                                class="miniatura aspect-square rounded-xl overflow-hidden border-2 bg-gray-100 <?= $i === 0 ? 'border-gray-900' : 'border-transparent hover:border-gray-400' ?>">
                            <img src="<?= htmlspecialchars($u) ?>"
                                 alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                                 loading="lazy"
                                 class="w-full h-full object-cover">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- INFO PRODUCTO -->
        <div class="lg:pt-6">

            <p class="text-sm uppercase tracking-widest text-gray-400 mb-2">
                <?= htmlspecialchars($marca ?: $producto['categoria']) ?>
            </p>

            <h1 class="text-4xl font-bold text-gray-900 mb-4">
                <?php echo htmlspecialchars($producto['nombre']); ?>
            </h1>

            <?php if ($pctDesc > 0 && !$precioOculto): ?>
                <div class="inline-flex flex-wrap items-center gap-2 bg-red-50 text-red-700 text-sm font-semibold px-3 py-1.5 rounded-full mb-3">
                    🔥 <?= $descuento['etiqueta'] ? htmlspecialchars($descuento['etiqueta']) . ' · ' : '' ?>-<?= pct_texto($pctDesc) ?>% OFF
                    <?php if (!empty($descuento['hasta'])): ?>
                        <span class="font-normal">· hasta el <?= date('d/m', strtotime($descuento['hasta'])) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <p id="precioProducto" class="text-3xl mb-6">
                <?php if ($precioOculto): ?>
                    <span class="font-bold text-gray-900">Precio a consultar</span>
                <?php else: ?>
                    <?= html_precio((float) $producto['precio_base'], $pctDesc, 'font-bold text-gray-900') ?>
                <?php endif; ?>
            </p>

            <?php $txtCuotas = $precioOculto ? null : texto_cuotas($pctDesc > 0 ? precio_con_descuento((float) $producto['precio_base'], $pctDesc) : (float) $producto['precio_base'], $conf); ?>
            <?php if ($txtCuotas): ?>
                <p class="-mt-4 mb-6 text-sm text-gray-600">💳 <?= htmlspecialchars($txtCuotas) ?></p>
            <?php endif; ?>

            <?php if ($porEncargue): ?>
                <p class="-mt-4 mb-6 inline-flex items-center gap-2 text-sm text-gray-700 bg-gray-50 px-3 py-1.5 rounded-full">
                    📦 Por encargue<?= $demora !== '' ? ' · llega en ' . htmlspecialchars($demora) : '' ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($producto['descripcion'])): ?>
                <p class="text-gray-600 leading-relaxed mb-8">
                    <?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?>
                </p>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/carrito/agregar" method="POST" class="space-y-6" id="formAgregar">
                <input type="hidden" name="id_variante" id="id_variante">

                <?= csrf_field() ?>

                <!-- TALLE -->
                <div>
                    <div class="flex justify-between mb-2">
                        <label class="font-semibold text-gray-800">Talle</label>
                        <?php if (!empty($guia)): ?>
                            <button type="button" onclick="abrirGuia()" class="text-sm text-gray-600 underline underline-offset-2 hover:text-gray-900">
                                📏 ¿Qué talle soy?
                            </button>
                        <?php else: ?>
                            <span class="text-sm text-gray-400">Elegí una opción</span>
                        <?php endif; ?>
                    </div>

                    <div id="tallesBox" class="flex flex-wrap gap-2"></div>

                    <?php if (!empty($producto['nota_calce'])): ?>
                        <p class="text-sm text-gray-500 mt-2">ℹ️ <?= htmlspecialchars($producto['nota_calce']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- COLOR -->
                <div id="bloqueColor" class="<?= $hayColores ? '' : 'hidden' ?>">
                    <div class="flex justify-between mb-2">
                        <label class="font-semibold text-gray-800">Color</label>
                        <span class="text-sm text-gray-400">Disponible según talle</span>
                    </div>

                    <div id="coloresBox" class="flex flex-wrap gap-2"></div>
                </div>

                <!-- STOCK -->
                <div id="stockBox" class="hidden rounded-2xl border p-4 text-sm"></div>

                <!-- CANTIDAD (con precio a consultar no hace falta) -->
                <div class="<?= $precioOculto ? 'hidden' : '' ?>">
                    <label class="font-semibold text-gray-800 block mb-2">Cantidad</label>

                    <div class="flex items-center w-36 border rounded-full overflow-hidden">
                        <button type="button" onclick="cambiarCantidad(-1)"
                                class="w-10 h-10 hover:bg-gray-100">
                            -
                        </button>

                        <input type="text" id="cantidad" name="cantidad" value="1" readonly
                               class="w-14 text-center border-0 focus:outline-none">

                        <button type="button" onclick="cambiarCantidad(1)"
                                class="w-10 h-10 hover:bg-gray-100">
                            +
                        </button>
                    </div>
                </div>

                <button type="submit"
                        id="btnAgregar"
                        disabled
                        class="w-full bg-gray-300 text-white py-4 rounded-full font-semibold cursor-not-allowed">
                    Seleccioná talle y color
                </button>

                <?php if ($whatsappTienda && !$precioOculto): ?>
                    <a href="#" id="btnConsultar" target="_blank" rel="noopener"
                       class="w-full flex items-center justify-center gap-2 py-3.5 rounded-full border font-semibold text-gray-800 hover:border-gray-900 transition -mt-2">
                        <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.3-.4.8-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.8-1.2.2-.6.2-1.1.1-1.2l-.4-.3z"/>
                        </svg>
                        Consultar por WhatsApp
                    </a>
                <?php endif; ?>

            </form>

            <!-- INFO DE COMPRA -->
            <div class="mt-10 space-y-3 text-sm">

                <?php if ($metodosPago !== ''): ?>
                    <div class="bg-gray-50 rounded-2xl p-4 flex gap-3">
                        <span class="text-xl">💳</span>
                        <div>
                            <p class="font-semibold text-gray-900">Medios de pago</p>
                            <p class="text-gray-500"><?= htmlspecialchars($metodosPago) ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php
                $txtEnvio    = trim($conf['envio_texto'] ?? '') ?: 'Coordinamos la entrega por WhatsApp una vez confirmado el pedido.';
                $gratisDesde = envio_gratis_desde($conf);
                ?>
                <div class="bg-gray-50 rounded-2xl p-4 flex gap-3">
                    <span class="text-xl">🚚</span>
                    <div>
                        <p class="font-semibold text-gray-900">Envíos</p>
                        <p class="text-gray-500 whitespace-pre-line"><?= htmlspecialchars($txtEnvio) ?></p>
                        <?php if ($gratisDesde > 0): ?>
                            <p class="text-green-700 font-medium mt-1">Envío gratis desde $<?= number_format($gratisDesde, 0, ',', '.') ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($politica !== ''): ?>
                    <details class="group bg-gray-50 rounded-2xl p-4">
                        <summary class="cursor-pointer list-none flex gap-3 items-center">
                            <span class="text-xl">🔄</span>
                            <span class="font-semibold text-gray-900 flex-1">Cambios y devoluciones</span>
                            <span class="text-gray-400 transition group-open:rotate-180">▾</span>
                        </summary>
                        <p class="mt-3 pl-9 text-gray-500 whitespace-pre-line"><?= htmlspecialchars($politica) ?></p>
                    </details>
                <?php endif; ?>

            </div>

        </div>

    </div>

</section>

<?php if (!empty($relacionados)): ?>
<!-- ── También te puede gustar ─────────────────────────────────────────────── -->
<section class="max-w-7xl mx-auto px-4 pb-16">
    <h2 class="text-2xl font-bold text-gray-900 mb-6">También te puede gustar</h2>

    <!-- Mobile: se desliza de costado · Desktop: grilla -->
    <div class="flex md:grid md:grid-cols-4 gap-4 md:gap-8 overflow-x-auto md:overflow-visible snap-x snap-mandatory -mx-4 px-4 md:mx-0 md:px-0 pb-2">
        <?php foreach ($relacionados as $r): ?>
            <a href="<?= BASE_URL ?>/producto/<?= htmlspecialchars($r['slug']) ?>"
               class="group block shrink-0 w-[65%] sm:w-[40%] md:w-auto snap-start">
                <div class="relative aspect-[3/4] bg-gray-100 rounded-2xl overflow-hidden shadow-sm group-hover:shadow-lg transition">
                    <?php if (!empty($r['foto_principal'])): ?>
                        <img src="<?= BASE_URL ?>/public/uploads/productos/<?= htmlspecialchars($r['foto_principal']) ?>"
                             alt="<?= htmlspecialchars($r['nombre']) ?>"
                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                             loading="lazy">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-gray-400 text-sm">Sin imagen</div>
                    <?php endif; ?>

                    <?php if (empty($r['precio_consultar'])): ?>
                        <?= html_badge_oferta((float) ($r['descuento_pct'] ?? 0), $r['descuento_etiqueta'] ?? null) ?>
                    <?php endif; ?>
                </div>
                <div class="mt-3">
                    <p class="text-xs text-gray-400">
                        <?= htmlspecialchars($r['categoria']) ?><?= !empty($r['marca']) ? ' · ' . htmlspecialchars($r['marca']) : '' ?>
                    </p>
                    <h3 class="font-semibold text-gray-900 mt-1 line-clamp-2"><?= htmlspecialchars($r['nombre']) ?></h3>
                    <?php if (!empty($r['precio_consultar'])): ?>
                        <p class="mt-1 text-sm font-medium text-gray-700">💬 Consultar precio</p>
                    <?php else: ?>
                        <p class="mt-1"><?= html_precio((float) $r['precio_base'], (float) ($r['descuento_pct'] ?? 0)) ?></p>
                    <?php endif; ?>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ── Visor de fotos a pantalla completa ──────────────────────────────────── -->
<?php if ($fotoPrincipal): ?>
<div id="visor" class="hidden fixed inset-0 z-[60] bg-black/95 select-none" role="dialog" aria-modal="true">
    <div class="absolute top-0 inset-x-0 flex items-center justify-between p-4 text-white z-10">
        <span id="visorContador" class="text-sm opacity-80"></span>
        <button type="button" onclick="cerrarVisor()" aria-label="Cerrar"
                class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-white/10 text-2xl">✕</button>
    </div>

    <div id="visorArea" class="absolute inset-0 flex items-center justify-center overflow-hidden" onclick="if (event.target === this) cerrarVisor()">
        <img id="visorImg" src="" alt=""
             class="max-w-full max-h-full object-contain transition-transform duration-200 md:cursor-zoom-in"
             style="touch-action: pan-y pinch-zoom" draggable="false">
    </div>

    <?php if (count($urlsFotos) > 1): ?>
        <button type="button" onclick="visorMover(-1)" aria-label="Foto anterior"
                class="absolute left-2 md:left-6 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white text-3xl">‹</button>
        <button type="button" onclick="visorMover(1)" aria-label="Foto siguiente"
                class="absolute right-2 md:right-6 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white text-3xl">›</button>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!empty($guia)): ?>
<?php
$colMedidas = array_keys(array_filter($guia['columnas'], fn($c) => $c['tipo'] === 'medida'));
$colTalle   = array_key_first(array_filter($guia['columnas'], fn($c) => $c['tipo'] === 'talle')) ?? 0;
$consejos   = array_filter(array_map('trim', explode("\n", (string) $guia['consejos'])));
?>
<!-- ── Guía de talles ──────────────────────────────────────────────────── -->
<div id="modalGuia" class="hidden fixed inset-0 z-[60]">
    <div class="absolute inset-0 bg-black/50" onclick="cerrarGuia()"></div>
    <div class="absolute inset-x-0 bottom-0 md:inset-0 md:flex md:items-center md:justify-center md:p-6 pointer-events-none">
        <div class="pointer-events-auto bg-white w-full md:max-w-2xl max-h-[90vh] overflow-y-auto rounded-t-3xl md:rounded-3xl shadow-xl">
            <div class="sticky top-0 bg-white flex items-center justify-between px-6 py-4 border-b">
                <h3 class="text-lg font-bold text-gray-900">Guía de talles</h3>
                <button type="button" onclick="cerrarGuia()" class="text-2xl leading-none text-gray-400 hover:text-gray-900" aria-label="Cerrar">✕</button>
            </div>

            <div class="p-6 space-y-6">
                <?php if ($colMedidas): ?>
                    <!-- Ayudante -->
                    <div class="bg-gray-50 rounded-2xl p-4">
                        <p class="font-semibold text-gray-900 mb-3">¿No sabés tu talle? Escribí tu medida</p>
                        <div class="flex flex-wrap gap-3">
                            <?php foreach ($colMedidas as $i): ?>
                                <label class="text-sm">
                                    <span class="block text-gray-500 mb-1"><?= htmlspecialchars($guia['columnas'][$i]['nombre']) ?></span>
                                    <input type="text" inputmode="decimal" data-medida="<?= $i ?>" placeholder="Ej: 25"
                                           class="w-32 border rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gray-200">
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p id="guiaResultado" class="hidden mt-3 text-sm"></p>
                    </div>
                <?php endif; ?>

                <!-- Tabla -->
                <div class="overflow-x-auto border rounded-2xl">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <?php foreach ($guia['columnas'] as $c): ?>
                                    <th class="px-4 py-3 text-left font-semibold whitespace-nowrap"><?= htmlspecialchars($c['nombre']) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($guia['filas'] as $r => $fila): ?>
                                <tr class="border-t transition" data-fila="<?= $r ?>">
                                    <?php foreach ($fila as $i => $valor): ?>
                                        <td class="px-4 py-2.5 whitespace-nowrap <?= $i === $colTalle ? 'font-semibold text-gray-900' : 'text-gray-600' ?>">
                                            <?= htmlspecialchars($valor) ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($guia['imagen']) || $consejos): ?>
                    <div class="grid grid-cols-1 <?= !empty($guia['imagen']) && $consejos ? 'md:grid-cols-2' : '' ?> gap-5 items-start">
                        <?php if (!empty($guia['imagen'])): ?>
                            <img src="<?= BASE_URL ?>/public/uploads/guias/<?= htmlspecialchars($guia['imagen']) ?>" alt="Cómo medirse"
                                 class="w-full rounded-2xl border bg-gray-50 object-contain max-h-72">
                        <?php endif; ?>
                        <?php if ($consejos): ?>
                            <div>
                                <p class="font-semibold text-gray-900 mb-2">Cómo medirte</p>
                                <ul class="space-y-2 text-sm text-gray-600">
                                    <?php foreach ($consejos as $c): ?>
                                        <li class="flex gap-2"><span class="text-gray-400">•</span><span><?= htmlspecialchars($c) ?></span></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($producto['nota_calce'])): ?>
                    <p class="text-sm bg-gray-50 rounded-xl px-4 py-3 text-gray-700">ℹ️ <strong>Este modelo:</strong> <?= htmlspecialchars($producto['nota_calce']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ── Barra fija del celular (aparece cuando el botón de compra sale de la pantalla) ── -->
<div id="barraCompra" class="md:hidden fixed inset-x-0 bottom-0 z-40 bg-white border-t shadow-[0_-4px_12px_rgba(0,0,0,0.06)]
                             px-4 py-3 flex items-center gap-3 translate-y-full transition-transform duration-200">
    <div class="min-w-0 flex-1">
        <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($producto['nombre']) ?></p>
        <p id="barraPrecio" class="text-lg leading-tight"></p>
    </div>
    <button type="button" id="barraBoton" class="shrink-0 px-5 py-3 rounded-full font-semibold text-sm"></button>
</div>
<!-- Espacio para que la barra no tape el final de la página -->
<div class="md:hidden h-20"></div>
<style>
  /* En la ficha, el botón flotante de WhatsApp sube un poco para no tapar la barra */
  @media (max-width: 767px) { a[aria-label="Escribinos por WhatsApp"] { bottom: 5.5rem; } }
</style>

<!-- ── Panel "Agregado al carrito" ──────────────────────────────────────── -->
<div id="panelCarrito" class="hidden fixed inset-0 z-[70]">
    <div class="absolute inset-0 bg-black/40" onclick="cerrarPanelCarrito()"></div>
    <aside class="absolute inset-x-0 bottom-0 max-h-[90vh] md:max-h-none md:inset-x-auto md:top-0 md:right-0 md:h-full md:w-96 bg-white
                  rounded-t-3xl md:rounded-none shadow-xl flex flex-col">
        <div class="flex items-center justify-between px-5 py-4 border-b">
            <p class="font-bold text-gray-900 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-green-600 text-white text-sm flex items-center justify-center">✓</span>
                <span id="panelTitulo">Agregado al carrito</span>
            </p>
            <button type="button" onclick="cerrarPanelCarrito()" class="text-2xl leading-none text-gray-400 hover:text-gray-900" aria-label="Cerrar">✕</button>
        </div>

        <p id="panelAviso" class="hidden mx-5 mt-4 text-xs text-orange-600"></p>

        <div class="px-5 pt-4 pb-2 flex items-center justify-between text-sm">
            <span class="font-semibold text-gray-900">Tu carrito</span>
            <span class="text-gray-400"><span id="panelCantidad">0</span> producto(s)</span>
        </div>

        <ul id="panelLista" class="flex-1 min-h-0 overflow-y-auto px-5 divide-y max-h-[45vh] md:max-h-none"></ul>

        <div class="px-5 pt-4 pb-6 border-t space-y-2">
            <div class="flex items-center justify-between mb-2">
                <span class="text-gray-500">Total</span>
                <span id="panelTotal" class="text-xl font-bold text-gray-900"></span>
            </div>
            <a href="<?= BASE_URL ?>/carrito" class="btn-primario w-full py-3.5 rounded-full font-semibold flex items-center justify-center">
                Ir al carrito
            </a>
            <button type="button" onclick="cerrarPanelCarrito()" class="w-full py-3.5 rounded-full border font-semibold text-gray-800 hover:border-gray-900">
                Seguir comprando
            </button>
        </div>

       
    </aside>
</div>

<!-- ── Datos para Google ────────────────────────────────────────────────── -->
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

<script>
const variantes   = <?php echo json_encode($variantesArray, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const HAY_COLORES = <?= $hayColores ? 'true' : 'false' ?>;

const PRECIO_BASE = <?= json_encode((float) $producto['precio_base']) ?>;
const DESCUENTO   = <?= json_encode($pctDesc) ?>;

const POR_ENCARGUE = <?= $porEncargue ? 'true' : 'false' ?>;
const DEMORA       = <?= json_encode($demora) ?>;
const SENA_PCT     = <?= json_encode($senaPct) ?>;
const SENA_TIPO  = <?= json_encode($senaTipo) ?>;
const SENA_MONTO = <?= json_encode($senaMonto) ?>;
const MAX_ENCARGUE = 10;

// Precio a consultar: el botón principal abre WhatsApp en vez de agregar al carrito
const PRECIO_OCULTO = <?= $precioOculto ? 'true' : 'false' ?>;
const HAY_WHATSAPP  = <?= $whatsappTienda ? 'true' : 'false' ?>;

/** ¿Se puede elegir esta variante? (por encargue, siempre) */
function hayStockVariante(v) {
    return POR_ENCARGUE || parseInt(v.stock_disponible) > 0;
}

// ══════════════════════════════════════════════════════════════
// FOTOS: galería, deslizar y visor a pantalla completa
// ══════════════════════════════════════════════════════════════
const FOTOS    = <?= json_encode(array_values($urlsFotos), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
let fotoActual = 0;

/** Muestra la foto i en la galería (da la vuelta al llegar al final). */
function mostrarFoto(i) {
    if (!FOTOS.length) return;
    fotoActual = (i + FOTOS.length) % FOTOS.length;

    const img = document.getElementById('imagenPrincipal');
    img.style.opacity = '0.4';
    img.src = FOTOS[fotoActual];
    img.onload = () => img.style.opacity = '1';

    document.querySelectorAll('.miniatura').forEach((m, k) => {
        m.className = 'miniatura aspect-square rounded-xl overflow-hidden border-2 bg-gray-100 '
            + (k === fotoActual ? 'border-gray-900' : 'border-transparent hover:border-gray-400');
    });
    document.querySelectorAll('.punto-foto').forEach((p, k) => {
        p.className = 'punto-foto w-2 h-2 rounded-full shadow ' + (k === fotoActual ? 'bg-white' : 'bg-white/50');
    });
}

/** Detecta un deslizamiento horizontal sobre un elemento y llama a alMover(-1 | 1). */
function activarDeslizar(elemento, alMover) {
    let x0 = null, y0 = null;

    elemento.addEventListener('touchstart', e => {
        if (e.touches.length !== 1) { x0 = null; return; }   // dos dedos = zoom, no deslizar
        x0 = e.touches[0].clientX;
        y0 = e.touches[0].clientY;
    }, { passive: true });

    elemento.addEventListener('touchend', e => {
        if (x0 === null) return;
        const dx = e.changedTouches[0].clientX - x0;
        const dy = e.changedTouches[0].clientY - y0;
        x0 = null;
        if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
            alMover(dx < 0 ? 1 : -1);
        }
    }, { passive: true });
}

// ── Visor ─────────────────────────────────────────────────────
const visor    = document.getElementById('visor');
const visorImg = document.getElementById('visorImg');
let visorFoto  = 0;
let visorZoom  = false;

function pintarVisor() {
    visorImg.src = FOTOS[visorFoto];
    visorZoom = false;
    visorImg.style.transform = '';
    visorImg.classList.remove('md:cursor-zoom-out');
    document.getElementById('visorContador').textContent = FOTOS.length > 1 ? (visorFoto + 1) + ' / ' + FOTOS.length : '';
}

function abrirVisor(i) {
    if (!visor) return;
    visorFoto = i;
    pintarVisor();
    visor.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function cerrarVisor() {
    visor.classList.add('hidden');
    document.body.style.overflow = '';
    mostrarFoto(visorFoto);   // la galería queda en la última foto vista
}

function visorMover(paso) {
    visorFoto = (visorFoto + paso + FOTOS.length) % FOTOS.length;
    pintarVisor();
}

function mostrarFotoPaso(paso) { mostrarFoto(fotoActual + paso); }

if (visor) {
    // Compu: clic = zoom donde está el mouse; mover el mouse recorre la foto; otro clic vuelve
    const moverZoom = e => {
        const r = visorImg.getBoundingClientRect();
        const x = ((e.clientX - r.left) / r.width) * 100;
        const y = ((e.clientY - r.top) / r.height) * 100;
        visorImg.style.transformOrigin = x + '% ' + y + '%';
        visorImg.style.transform = 'scale(2.2)';
    };

    visorImg.addEventListener('click', e => {
        if (window.matchMedia('(hover: none)').matches) return;   // en el celular se usa el pellizco
        visorZoom = !visorZoom;
        visorImg.classList.toggle('md:cursor-zoom-out', visorZoom);
        if (visorZoom) {
            moverZoom(e);
        } else {
            visorImg.style.transform = '';
        }
    });
    visorImg.addEventListener('mousemove', e => { if (visorZoom) moverZoom(e); });

    document.addEventListener('keydown', e => {
        if (visor.classList.contains('hidden')) return;
        if (e.key === 'Escape')     cerrarVisor();
        if (e.key === 'ArrowLeft')  visorMover(-1);
        if (e.key === 'ArrowRight') visorMover(1);
    });

    if (FOTOS.length > 1) {
        activarDeslizar(document.getElementById('galeria'), mostrarFotoPaso);
        activarDeslizar(document.getElementById('visorArea'), visorMover);
    }
}

// ══════════════════════════════════════════════════════════════
// TALLES, COLORES, STOCK Y PRECIO
// ══════════════════════════════════════════════════════════════
function formatoPesos(n) {
    return '$' + Math.round(n).toLocaleString('es-AR');
}

/** ¿Hay stock de este talle (en algún color)? */
function talleConStock(talle) {
   return variantes.some(v => v.talle === talle && hayStockVariante(v));
}

/** Precio de la variante elegida (o del producto), con el descuento aplicado. */
function mostrarPrecio(variante) {
    const lista = variante && variante.precio !== null && variante.precio !== '' ? parseFloat(variante.precio) : PRECIO_BASE;
    const caja  = document.getElementById('precioProducto');

    if (PRECIO_OCULTO) {
        caja.innerHTML = '<span class="font-bold text-gray-900">Precio a consultar</span>';
        return;
    }

    if (DESCUENTO > 0) {
        const final = Math.round(lista * (1 - DESCUENTO / 100) * 100) / 100;
        caja.innerHTML = `<span class="font-bold" style="color: var(--color-acento)">${formatoPesos(final)}</span>
                          <span class="text-sm text-gray-400 line-through font-normal">${formatoPesos(lista)}</span>`;
    } else {
        caja.innerHTML = `<span class="font-bold text-gray-900">${formatoPesos(lista)}</span>`;
    }
}

let talleSeleccionado    = null;
let colorSeleccionado    = null;
let varianteSeleccionada = null;

const tallesBox     = document.getElementById('tallesBox');
const coloresBox    = document.getElementById('coloresBox');
const stockBox      = document.getElementById('stockBox');
const btnAgregar    = document.getElementById('btnAgregar');
const cantidadInput = document.getElementById('cantidad');

/** Estadísticas: avisa de fondo qué talle eligió (y si había stock). No frena nada. */
function avisarTalle(talle) {
    try {
        const token = document.querySelector('input[name="csrf_token"]');
        if (!token || !navigator.sendBeacon) return;

        const datos = new FormData();
        datos.append('csrf_token', token.value);
        datos.append('id_producto', <?= (int) $producto['id_producto'] ?>);
        datos.append('talle', talle);
        datos.append('con_stock', talleConStock(talle) ? '1' : '');

        navigator.sendBeacon('<?= BASE_URL ?>/evento/talle', datos);
    } catch (e) {}
}

/** Elegir un talle: si tiene un solo color (o ninguno), se elige solo. */
function seleccionarTalle(talle) {
    avisarTalle(talle);
    talleSeleccionado    = talle;
    colorSeleccionado    = null;
    varianteSeleccionada = null;
    cantidadInput.value  = 1;

    const delTalle = variantes.filter(v => v.talle === talle);
    const colores  = [...new Set(delTalle.map(v => v.color).filter(Boolean))];

    if (colores.length === 0) {
        varianteSeleccionada = delTalle[0] || null;           // sin color
    } else if (colores.length === 1) {
        colorSeleccionado    = colores[0];                    // un solo color: ya elegido
        varianteSeleccionada = delTalle.find(v => v.color === colores[0]);
    }

    cargarTalles();
    cargarColores();
    actualizarStock();
}

// ══════════════════════════════════════════════════════════════
// GUÍA DE TALLES
// ══════════════════════════════════════════════════════════════
const GUIA = <?= !empty($guia) ? json_encode(['filas' => $guia['filas'], 'columnas' => $guia['columnas']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) : 'null' ?>;

function abrirGuia() {
    document.getElementById('modalGuia').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function cerrarGuia() {
    document.getElementById('modalGuia').classList.add('hidden');
    document.body.style.overflow = '';
}

/** "24,5" → {min: 24.5, max: 24.5}; "88–94" → {min: 88, max: 94}; texto → null */
function leerMedida(texto) {
    const nums = String(texto).replace(/,/g, '.').match(/\d+(\.\d+)?/g);
    if (!nums) return null;
    const v = nums.map(Number);
    return { min: Math.min(...v), max: Math.max(...v), rango: v.length > 1 };
}

function recomendarTalle() {
    if (!GUIA) return;
    const entradas = [...document.querySelectorAll('[data-medida]')]
        .map(i => ({ col: +i.dataset.medida, valor: parseFloat(i.value.replace(',', '.')) }))
        .filter(e => !isNaN(e.valor) && e.valor > 0);

    const filasHtml = document.querySelectorAll('#modalGuia tbody tr');
    filasHtml.forEach(tr => tr.classList.remove('bg-gray-900', 'text-white'));
    const res = document.getElementById('guiaResultado');

    if (!entradas.length) { res.classList.add('hidden'); return; }

    const colTalle = GUIA.columnas.findIndex(c => c.tipo === 'talle');
    let mejor = null, mejorPuntaje = Infinity;

    GUIA.filas.forEach((fila, r) => {
        let puntaje = 0, valida = true;
        entradas.forEach(e => {
            const m = leerMedida(fila[e.col]);
            if (!m) { valida = false; return; }
            if (m.rango) {
                // Rango (ropa): 0 si está adentro; si no, la distancia al borde
                puntaje += e.valor < m.min ? m.min - e.valor : (e.valor > m.max ? (e.valor - m.max) * 2 : 0);
            } else {
                // Medida única (calzado): el talle cuya medida alcanza a cubrir la tuya, lo más justo posible
                puntaje += m.max >= e.valor ? m.max - e.valor : (e.valor - m.max) * 10;
            }
        });
        // Empate: gana la fila de abajo (el talle más grande)
        if (valida && puntaje <= mejorPuntaje) { mejorPuntaje = puntaje; mejor = r; }
    });

    if (mejor === null) { res.classList.add('hidden'); return; }

    filasHtml[mejor].classList.add('bg-gray-900', 'text-white');
    filasHtml[mejor].querySelectorAll('td').forEach(td => td.classList.remove('text-gray-600', 'text-gray-900'));
    filasHtml[mejor].scrollIntoView({ block: 'nearest', behavior: 'smooth' });

    const talle = GUIA.filas[mejor][colTalle];
    res.innerHTML = mejorPuntaje === 0
        ? `Tu talle es el <strong>${talle}</strong>.`
        : `Te recomendamos el <strong>${talle}</strong>${mejorPuntaje > 3 ? ' (tu medida está fuera de la tabla: confirmanos por WhatsApp)' : ''}.`;
    res.classList.remove('hidden');

    // Si ese talle existe en el producto, ofrecer elegirlo
    if (variantes.some(v => v.talle === talle)) {
        res.innerHTML += ` <button type="button" class="underline font-semibold" onclick="cerrarGuia(); seleccionarTalle('${talle.replace(/'/g, "\\'")}')">Elegirlo</button>`;
    }
}

document.querySelectorAll('[data-medida]').forEach(i => i.addEventListener('input', recomendarTalle));
document.addEventListener('keydown', e => {
    const m = document.getElementById('modalGuia');
    if (e.key === 'Escape' && m && !m.classList.contains('hidden')) cerrarGuia();
});

function cargarTalles() {
    const talles = [...new Set(variantes.map(v => v.talle).filter(Boolean))];

    tallesBox.innerHTML = '';

    talles.forEach(talle => {
        const hay     = talleConStock(talle);
        const elegido = talleSeleccionado === talle;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = talle;
        btn.title = hay ? '' : 'Sin stock';

        if (elegido) {
            btn.className = hay
                ? 'px-5 py-3 rounded-full border text-sm bg-gray-900 text-white border-gray-900'
                : 'px-5 py-3 rounded-full border text-sm bg-gray-200 text-gray-500 border-gray-300 line-through';
        } else {
            btn.className = hay
                ? 'px-5 py-3 rounded-full border text-sm hover:border-gray-900'
                : 'px-5 py-3 rounded-full border border-gray-200 text-sm text-gray-300 line-through';
        }

        btn.onclick = () => seleccionarTalle(talle);
        tallesBox.appendChild(btn);
    });
}

function cargarColores() {
    coloresBox.innerHTML = '';

    if (!HAY_COLORES) return;

    if (!talleSeleccionado) {
        coloresBox.innerHTML = '<p class="text-sm text-gray-400">Primero seleccioná un talle.</p>';
        return;
    }

    const delTalle = variantes.filter(v => v.talle === talleSeleccionado && v.color);
    const colores  = [...new Set(delTalle.map(v => v.color))];

    if (colores.length === 0) {
        coloresBox.innerHTML = '<p class="text-sm text-gray-400">Este talle viene en un solo color.</p>';
        return;
    }

    colores.forEach(color => {
        const variante = delTalle.find(v => v.color === color);
        const hay      = hayStockVariante(variante);
        const elegido  = colorSeleccionado === color;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.title = hay ? '' : 'Sin stock en este talle';

        if (elegido) {
            btn.className = 'flex items-center gap-2 px-4 py-3 rounded-full border text-sm '
                + (hay ? 'bg-gray-900 text-white border-gray-900' : 'bg-gray-200 text-gray-500 border-gray-300 line-through');
        } else {
            btn.className = 'flex items-center gap-2 px-4 py-3 rounded-full border text-sm '
                + (hay ? 'hover:border-gray-900' : 'border-gray-200 text-gray-300 line-through');
        }

        const muestra = document.createElement('span');
        muestra.className = 'w-4 h-4 rounded-full border' + (hay ? '' : ' opacity-40');
        muestra.style.background = variante.codigo_hex || '#fff';

        const nombre = document.createElement('span');
        nombre.textContent = color;

        btn.appendChild(muestra);
        btn.appendChild(nombre);

        btn.onclick = () => {
            colorSeleccionado    = color;
            varianteSeleccionada = variante;
            cantidadInput.value  = 1;
            cargarColores();
            actualizarStock();
        };

        coloresBox.appendChild(btn);
    });
}

function actualizarStock() {
    const idInput = document.getElementById('id_variante');
    mostrarPrecio(varianteSeleccionada);

    if (!varianteSeleccionada) {
        idInput.value = '';
        stockBox.className = 'hidden';
        btnAgregar.disabled = true;
        btnAgregar.className = 'w-full bg-gray-300 text-white py-4 rounded-full font-semibold cursor-not-allowed';
        btnAgregar.textContent = !talleSeleccionado
            ? (HAY_COLORES ? 'Seleccioná talle y color' : 'Seleccioná un talle')
            : 'Seleccioná un color';

        sincronizarBarra();
        return;
    }

    // Por encargo: no importa el stock, se muestra la demora y la seña
    if (POR_ENCARGUE) {
        const lista = varianteSeleccionada.precio !== null && varianteSeleccionada.precio !== ''
            ? parseFloat(varianteSeleccionada.precio)
            : PRECIO_BASE;

        const final = DESCUENTO > 0
            ? lista * (1 - DESCUENTO / 100)
            : lista;

        const sena = SENA_TIPO === 'monto'
            ? Math.min(SENA_MONTO, final)
            : Math.round(final * SENA_PCT / 100);

        // Con precio a consultar, la seña no se muestra (dejaría ver el precio)
        const hayFee = !PRECIO_OCULTO && (SENA_TIPO === 'monto'
            ? SENA_MONTO > 0
            : SENA_PCT > 0);

        idInput.value = varianteSeleccionada.id_variante;
        stockBox.className = 'rounded-2xl border p-4 text-sm';

        stockBox.innerHTML = `
            <strong class="text-gray-900">
                📦 Por encargo${DEMORA ? ' · llega en ' + DEMORA : ''}
            </strong>

            ${hayFee ? `
                <span class="block text-gray-500 mt-1">
                    Seña: <strong class="text-gray-900">${formatoPesos(sena)}</strong>
                    ${SENA_TIPO === 'pct' ? '(' + SENA_PCT + '%)' : ''}
                    por unidad. El resto, cuando llegue.
                </span>
            ` : ''}
        `;

        btnAgregar.disabled = false;
        btnAgregar.className = 'btn-primario w-full py-4 rounded-full font-semibold';
        btnAgregar.textContent = 'Encargar';

        sincronizarBarra();
        return;
    }

    const stock = parseInt(varianteSeleccionada.stock_disponible);

    stockBox.className = 'rounded-2xl border p-4 text-sm';

    if (stock <= 0) {
        idInput.value = '';
        stockBox.innerHTML = `
            <strong class="text-red-600">Sin stock en este talle</strong>
            <div id="avisoBox" class="mt-2">
                <p class="text-gray-600 mb-2">¿Querés que te avisemos cuando vuelva?</p>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="tel" id="avisoTel" placeholder="Tu WhatsApp" inputmode="tel"
                           class="flex-1 min-w-0 border rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gray-200">
                    <input type="text" id="avisoNombre" placeholder="Tu nombre (opcional)" maxlength="80"
                           class="flex-1 min-w-0 border rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gray-200">
                    <button type="button" onclick="pedirAviso(${parseInt(varianteSeleccionada.id_variante)})"
                            class="btn-primario px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap">Avisame</button>
                </div>
                <p id="avisoError" class="hidden text-xs text-red-600 mt-1"></p>
            </div>`;

        btnAgregar.disabled = true;
        btnAgregar.className = 'w-full bg-gray-300 text-white py-4 rounded-full font-semibold cursor-not-allowed';
        btnAgregar.textContent = 'Sin stock';
    } else {
        idInput.value = varianteSeleccionada.id_variante;

        stockBox.innerHTML = stock <= 3
            ? `<strong class="text-orange-600">¡Últimas ${stock} unidades!</strong>`
            : '<strong class="text-green-700">Disponible</strong>';

        btnAgregar.disabled = false;
        btnAgregar.className = 'btn-primario w-full py-4 rounded-full font-semibold';
        btnAgregar.textContent = 'Agregar al carrito';
    }

    sincronizarBarra();
}

function cambiarCantidad(valor) {
    let cantidad = parseInt(cantidadInput.value);
    let stock    = POR_ENCARGUE ? MAX_ENCARGUE : (varianteSeleccionada ? parseInt(varianteSeleccionada.stock_disponible) : 1);

    cantidad += valor;

    if (cantidad < 1) cantidad = 1;
    if (cantidad > stock) cantidad = stock;

    cantidadInput.value = cantidad;
}

cargarTalles();
cargarColores();
actualizarStock();

// Si el producto tiene un solo talle, se elige solo
const tallesUnicos = [...new Set(variantes.map(v => v.talle).filter(Boolean))];
if (tallesUnicos.length === 1) {
    seleccionarTalle(tallesUnicos[0]);
}

// ══════════════════════════════════════════════════════════════
// CONSULTAR POR WHATSAPP
// ══════════════════════════════════════════════════════════════
const WHATSAPP = <?= json_encode($whatsappTienda) ?>;
const URL_PRODUCTO = <?= json_encode($urlProducto) ?>;
const NOMBRE_PRODUCTO = <?= json_encode($producto['nombre']) ?>;

function linkConsulta() {
    let texto = PRECIO_OCULTO
        ? 'Hola! Quería saber el precio de *' + NOMBRE_PRODUCTO + '*'
        : 'Hola! Quería consultar por *' + NOMBRE_PRODUCTO + '*';
    if (talleSeleccionado) texto += ', talle ' + talleSeleccionado;
    if (colorSeleccionado) texto += ', color ' + colorSeleccionado;
    return 'https://wa.me/' + WHATSAPP + '?text=' + encodeURIComponent(texto + '.\n' + URL_PRODUCTO);
}

const btnConsultar = document.getElementById('btnConsultar');
if (btnConsultar) {
    // Se arma al tocarlo, así incluye el talle y el color que eligió
    btnConsultar.addEventListener('click', () => { btnConsultar.href = linkConsulta(); });
}

// ══════════════════════════════════════════════════════════════
// BARRA FIJA DEL CELULAR
// ══════════════════════════════════════════════════════════════
const barra      = document.getElementById('barraCompra');
const barraBoton = document.getElementById('barraBoton');

/** Precio a consultar: el botón principal pasa a ser "Consultar precio por WhatsApp". */
function aplicarModoConsulta() {
    if (!PRECIO_OCULTO) return;

    // Talle elegido pero sin stock (y no es encargue): queda como está ("Sin stock" + avisame)
    if (varianteSeleccionada && !hayStockVariante(varianteSeleccionada)) return;

    if (!HAY_WHATSAPP) {
        btnAgregar.disabled = true;
        btnAgregar.className = 'w-full bg-gray-300 text-white py-4 rounded-full font-semibold cursor-not-allowed';
        btnAgregar.textContent = 'Precio a consultar';
        return;
    }

    // Se puede consultar aunque todavía no haya elegido talle
    btnAgregar.disabled = false;
    btnAgregar.className = 'btn-primario w-full py-4 rounded-full font-semibold';
    btnAgregar.textContent = 'Consultar precio por WhatsApp';
}

function sincronizarBarra() {
    aplicarModoConsulta();
    const boton = document.getElementById('barraBoton');
    if (!boton) return;
    document.getElementById('barraPrecio').innerHTML = document.getElementById('precioProducto').innerHTML;
    boton.textContent = btnAgregar.disabled && !talleSeleccionado ? 'Elegir talle' : btnAgregar.textContent;
    boton.className = 'shrink-0 px-5 py-3 rounded-full font-semibold text-sm '
        + (btnAgregar.disabled && talleSeleccionado ? 'bg-gray-300 text-white' : 'btn-primario');
}

if (barra) {
    barraBoton.addEventListener('click', () => {
        if (!btnAgregar.disabled) {
            document.getElementById('formAgregar').requestSubmit();
        } else {
            // Todavía no eligió talle: lo lleva a los talles
            tallesBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // Se muestra solo cuando el botón de compra original no está a la vista
    new IntersectionObserver(e => {
        barra.classList.toggle('translate-y-full', e[0].isIntersecting || e[0].boundingClientRect.top > window.innerHeight);
    }).observe(btnAgregar);

    sincronizarBarra();
}

// ══════════════════════════════════════════════════════════════
// AGREGAR AL CARRITO SIN SALIR DE LA PÁGINA
// ══════════════════════════════════════════════════════════════
const formAgregar = document.getElementById('formAgregar');
const panel       = document.getElementById('panelCarrito');

function abrirPanelCarrito() {
    panel.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function cerrarPanelCarrito() {
    panel.classList.add('hidden');
    document.body.style.overflow = '';
}

formAgregar.addEventListener('submit', async e => {
    e.preventDefault();

    // Precio a consultar: abre WhatsApp con el producto, talle y color
    if (PRECIO_OCULTO) {
        if (!btnAgregar.disabled && HAY_WHATSAPP) {
            window.open(linkConsulta(), '_blank', 'noopener');
        }
        return;
    }
    if (btnAgregar.disabled || !document.getElementById('id_variante').value) return;

    const textoBoton = btnAgregar.textContent;
    btnAgregar.disabled = true;
    btnAgregar.textContent = 'Agregando…';

    try {
        const r = await fetch(formAgregar.action, {
            method: 'POST',
            body: new FormData(formAgregar),
            headers: { 'X-Requested-With': 'fetch' },
            credentials: 'same-origin',
        });
        const j = await r.json();

        if (!j.ok) {
            stockBox.className = 'rounded-2xl border p-4 text-sm';
            stockBox.innerHTML = '<strong class="text-red-600">' + j.mensaje + '</strong>';
        } else {
            // Contador del encabezado
            const contador = document.getElementById('contadorCarrito');
            if (contador) {
                contador.textContent = j.cantidad_total > 99 ? '99+' : j.cantidad_total;
                contador.classList.remove('hidden');
                contador.classList.add('flex');
            }

            // Panel
                       // Panel: el carrito completo, con lo recién agregado resaltado
            const idAgregado = parseInt(document.getElementById('id_variante').value);
            const esc = t => { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; };

            document.getElementById('panelLista').innerHTML = j.items.map(it => `
                <li class="py-3 flex gap-3 ${it.id_variante === idAgregado ? 'bg-green-50 -mx-5 px-5' : ''}">
                    <div class="w-14 h-16 rounded-lg bg-gray-100 overflow-hidden shrink-0">
                        ${it.foto ? `<img src="${esc(it.foto)}" alt="" class="w-full h-full object-cover">` : ''}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-900 truncate">${esc(it.nombre)}</p>
                        <p class="text-xs text-gray-500">${esc(it.variante || '')}${it.variante ? ' · ' : ''}${it.cantidad} u.</p>
                        ${it.id_variante === idAgregado ? '<p class="text-xs text-green-700 font-medium">Recién agregado</p>' : ''}
                    </div>
                    <span class="text-sm font-semibold text-gray-900 whitespace-nowrap">${formatoPesos(it.subtotal)}</span>
                </li>`).join('');

            document.getElementById('panelCantidad').textContent = j.items.length;
            document.getElementById('panelTotal').textContent = formatoPesos(j.total);

            const aviso = document.getElementById('panelAviso');
            aviso.classList.toggle('hidden', j.mensaje === 'Agregado al carrito.');
            aviso.textContent = j.mensaje;

            abrirPanelCarrito();

            // Que se vea lo recién agregado
            const nuevo = document.querySelector('#panelLista li.bg-green-50');
            if (nuevo) nuevo.scrollIntoView({ block: 'nearest' });
        }
    } catch (err) {
        formAgregar.submit();   // si algo falló, se agrega a la antigua (va al carrito)
        return;
    }

    btnAgregar.disabled = false;
    btnAgregar.textContent = textoBoton;
    cantidadInput.value = 1;
});

document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !panel.classList.contains('hidden')) cerrarPanelCarrito();
});

// ══════════════════════════════════════════════════════════════
// AVISAME CUANDO VUELVA
// ══════════════════════════════════════════════════════════════
async function pedirAviso(idVariante) {
    const tel   = document.getElementById('avisoTel').value.trim();
    const error = document.getElementById('avisoError');
    if (tel.replace(/\D/g, '').length < 8) {
        error.textContent = 'Escribí tu número de WhatsApp.';
        error.classList.remove('hidden');
        return;
    }

    const datos = new FormData();
    datos.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
    datos.append('id_variante', idVariante);
    datos.append('telefono', tel);
    datos.append('nombre', document.getElementById('avisoNombre').value.trim());

    try {
        const r = await fetch('<?= BASE_URL ?>/aviso/stock', { method: 'POST', body: datos, credentials: 'same-origin' });
        const j = await r.json();
        if (j.ok) {
            document.getElementById('avisoBox').innerHTML =
                '<p class="text-green-700 font-medium">✓ Listo, te avisamos por WhatsApp cuando vuelva.</p>';
        } else {
            error.textContent = j.mensaje || 'No se pudo guardar. Probá de nuevo.';
            error.classList.remove('hidden');
        }
    } catch (e) {
        error.textContent = 'No se pudo guardar. Probá de nuevo.';
        error.classList.remove('hidden');
    }
}
</script>