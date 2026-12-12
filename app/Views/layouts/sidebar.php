<?php
$rutaActual = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');

$esActivo = function (string $ruta, bool $exacta = false) use ($rutaActual): bool {
    $ruta = rtrim(BASE_URL . $ruta, '/');
    return $exacta ? $rutaActual === $ruta : strpos($rutaActual . '/', $ruta . '/') === 0;
};

// Números rojos al lado de cada sección
$badges = [
    '/admin/pedidos' => (new Pedido())->contarSinAtender(),
    '/admin/resets'  => (new UsuarioCliente())->contarResetsPendientes(),
    '/admin/encargues' => (new GestionPedido())->contarEncargues()['pendientes'],
    '/admin/avisos' => (new AvisoStock())->contar()['para_avisar'],
];

/** Íconos de línea (contenido del <svg>) */
$iconos = [
    'local' => '<path d="M3 9l2-5h14l2 5v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/><path d="M5 14v7h14v-7M10 21v-6h4v6"/>',
    'dashboard'    => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
    'estadisticas' => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
    'pedidos'      => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
    'caja'         => '<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/>',
    'clientes'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'productos'    => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
    'promociones'  => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
    'catalogo'     => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/>',
    'categorias'   => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
    'marcas'       => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r="1"/>',
    'talles'       => '<path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.41 2.41 0 0 1 0-3.4l2.6-2.6a2.41 2.41 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2"/><path d="m11.5 9.5 2-2"/><path d="m8.5 6.5 2-2"/><path d="m17.5 15.5 2-2"/>',
    'guias'        => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    'colores'      => '<circle cx="13.5" cy="6.5" r="1"/><circle cx="17.5" cy="10.5" r="1"/><circle cx="8.5" cy="7.5" r="1"/><circle cx="6.5" cy="12.5" r="1"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
    'personalizar' => '<path d="M4 21v-7"/><path d="M4 10V3"/><path d="M12 21v-9"/><path d="M12 8V3"/><path d="M20 21v-5"/><path d="M20 12V3"/><path d="M2 14h4"/><path d="M10 8h4"/><path d="M18 16h4"/>',
    'claves'       => '<path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z"/><circle cx="16.5" cy="7.5" r="1"/>',
    'cuenta'       => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'mas'          => '<path d="M12 5v14"/><path d="M5 12h14"/>',
    'tienda'       => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
    'salir'        => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    'panel'        => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/>',
    'encargues'    => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.3 7 12 12l8.7-5"/><path d="M12 22V12"/>',
    'avisos'       => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
];
$icono = fn(string $n, string $cls = 'w-5 h-5') =>
    '<svg class="' . $cls . ' shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">' . ($iconos[$n] ?? '') . '</svg>';

$menu = [
    'General' => [
        ['/admin',              'Dashboard',    'dashboard',    true],
        ['/admin/estadisticas', 'Estadísticas', 'estadisticas', false],
    ],
    'Ventas' => [
        ['/admin/pedidos',      'Pedidos',      'pedidos',      false],
        ['/admin/encargues',    'Encargues',    'encargues',    false],
        ['/admin/avisos',       'Avisos de stock', 'avisos',    false],
        ['/admin/caja',         'Caja',         'caja',         false],
        ['/admin/clientes',     'Clientes',     'clientes',     false],
    ],
    'Catálogo' => [
        ['/admin/productos',   'Productos',    'productos',   false],
        ['/admin/promociones', 'Promociones',  'promociones', false],
        ['/admin/catalogo',    'Catálogo PDF', 'catalogo',    false],
    ],
    'Atributos' => [
        ['/admin/categorias',  'Categorías',   'categorias',  false],
        ['/admin/marcas',      'Marcas',       'marcas',      false],
        ['/admin/talles',      'Talles',       'talles',      false],
        ['/admin/guias',       'Guías de talles', 'guias',    false],
        ['/admin/colores',     'Colores',      'colores',     false],
    ],
    'Administración' => [
        ['/admin/configuracion', 'Personalización', 'personalizar', false],
        ['/admin/resets',        'Contraseñas',     'claves',       false],
        ['/admin/cuenta',        'Mi cuenta',       'cuenta',       false],
    ],
];
$atributos = $menu['Atributos'];
unset($menu['Atributos']);
$atributosActivo = false;
foreach ($atributos as $item) { if ($esActivo($item[0], $item[3])) $atributosActivo = true; }
?>

<!-- Modo compacto: se aplica antes de dibujar el menú, para que no "salte" al cargar -->
<script>
try { if (localStorage.getItem('sbMini') === '1') document.documentElement.classList.add('sb-mini'); } catch (e) {}
</script>

<style>
#sidebar {
    --sb-primary: #0756a0;
    --sb-accent: #168bff;
    --sb-soft: #eaf2fc;
    --sb-text: #334155;
    --sb-muted: #64748b;
    --sb-border: #e2e8f0;
    width: 248px;
    height: 100vh;
    height: 100dvh;
    background: #fff;
    color: var(--sb-text);
    border-right: 1px solid var(--sb-border);
    transition: width .2s ease, transform .2s ease;
}
#sidebar .sb-encabezado { min-height: 65px; border-bottom: 1px solid var(--sb-border); }
#sidebar .sb-control { color: var(--sb-muted); border-radius: 8px; padding: 8px; }
#sidebar .sb-control:hover { background: var(--sb-soft); color: var(--sb-primary); }
#sidebar .sb-store { display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid var(--sb-border); border-radius: 10px; background: #f8fafc; }
#sidebar .sb-store > svg { color: var(--sb-primary); }
#sidebar .sb-store-name { font-size: 13px; font-weight: 700; color: #1e293b; }
#sidebar .sb-store-sub { font-size: 11px; color: var(--sb-muted); }
#sidebar .sb-link { position: relative; display: flex; align-items: center; gap: 10px; min-height: 33px; padding: 6px 10px; border-radius: 8px; color: var(--sb-text); font-size: 13px; font-weight: 500; transition: background .15s, color .15s; }
#sidebar .sb-link svg { color: var(--sb-muted); }
#sidebar .sb-link:hover { background: #f1f5f9; color: var(--sb-primary); }
#sidebar .sb-link:hover svg, #sidebar .sb-link.sb-active svg { color: var(--sb-primary); }
#sidebar .sb-link.sb-active { background: var(--sb-soft); color: var(--sb-primary); font-weight: 700; }
#sidebar .sb-link.sb-active::before { content: ''; position: absolute; left: 0; top: 8px; bottom: 8px; width: 3px; border-radius: 3px; background: var(--sb-accent); }
#sidebar .sb-link.sb-sale { background: #111827; color: #fff; justify-content: center; min-height: 38px; font-weight: 600; }
#sidebar .sb-link.sb-sale svg { color: #fff; }
#sidebar .sb-link.sb-sale:hover { background: #253247; }
#sidebar .sb-grupo-txt { color: var(--sb-muted); font-size: 10px; letter-spacing: .09em; font-weight: 700; text-transform: uppercase; }
#sidebar .sb-num { background: #fee2e2; color: #b91c1c; }
#sidebar .sb-dot { display: none; }
#sidebar .sb-footer { border-top: 1px solid var(--sb-border); }
#sidebar .sb-link.sb-public { border: 1px solid var(--sb-border); background: #fff; color: var(--sb-text); }
#sidebar .sb-link.sb-public svg { color: var(--sb-muted); }
#sidebarNav { min-height: 0; scrollbar-width: thin; scrollbar-color: transparent transparent; }
#sidebarNav::-webkit-scrollbar { width: 4px; }
#sidebarNav::-webkit-scrollbar-thumb { background: transparent; border-radius: 4px; }
#sidebar a:focus-visible, #sidebar button:focus-visible { outline: 2px solid var(--sb-accent); outline-offset: 2px; }
@media (min-width: 1024px) {
    html.sb-mini #sidebar { width: 72px; }
    html.sb-mini #sidebar .sb-texto,
    html.sb-mini #sidebar .sb-num,
    html.sb-mini #sidebar .sb-grupo-txt { display: none; }
    html.sb-mini #sidebar .sb-grupo-linea { display: block; }
    html.sb-mini #sidebar .sb-dot:not(.\!hidden) { display: block; }
    html.sb-mini #sidebar .sb-link,
    html.sb-mini #sidebar .sb-encabezado,
    html.sb-mini #sidebar .sb-store { justify-content: center; padding-left: 0; padding-right: 0; }
    html.sb-mini #sidebar .sb-control { margin: 0; }
}
#sidebar .sb-encabezado { min-height: 64px; padding: 10px 12px; }
#sidebar .sb-store { padding: 0; border: 0; background: transparent; }
#sidebar .sb-store > svg { color: #475569; }
#sidebar .sb-store-name { font-size: 14px; }
#sidebar .sb-link.sb-active::before { display: none; }
#sidebar .sb-attributes summary { cursor: pointer; list-style: none; }
#sidebar .sb-attributes summary::-webkit-details-marker { display: none; }
#sidebar .sb-attributes[open] .sb-chevron { transform: rotate(180deg); }
#sidebar .sb-submenu { margin-left: 18px; padding-left: 7px; border-left: 1px solid var(--sb-border); }
#sidebar .sb-submenu .sb-link { font-size: 12px; }
#sidebarNav:hover, #sidebarNav:focus-within { scrollbar-color: #cbd5e1 transparent; }
#sidebarNav:hover::-webkit-scrollbar-thumb, #sidebarNav:focus-within::-webkit-scrollbar-thumb { background: #cbd5e1; }

/* Logo del comercio */
#sidebar .sb-store-logo {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    background: #ffffff;
    overflow: hidden;
}

#sidebar .sb-store-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

#sidebar .sb-store-logo svg {
    width: 22px;
    height: 22px;
    color: #64748b;
}

#sidebar .sb-store-logo [hidden] {
    display: none !important;
}
@media (min-width: 1024px) {
    html.sb-mini #sidebar .sb-encabezado { flex-direction: column; padding: 8px; }
    html.sb-mini #sidebar .sb-store { flex: none; }
    html.sb-mini #sidebar .sb-submenu { margin-left: 0; padding-left: 0; border: 0; }
}
@media (prefers-reduced-motion: reduce) { #sidebar, #sidebar .sb-link { transition: none; } }
</style>

<!-- Fondo oscuro del menú en mobile -->
<div id="sidebarOverlay" onclick="cerrarSidebar()" class="lg:hidden fixed inset-0 z-40 bg-black/50 hidden"></div>

<aside id="sidebar"
       class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 shrink-0 flex flex-col
              -translate-x-full lg:translate-x-0">

    <div class="sb-encabezado flex items-center gap-2 shrink-0">
        <a href="<?= BASE_URL ?>/admin" class="sb-store min-w-0 flex-1" title="<?= htmlspecialchars($nombreTiendaAdmin, ENT_QUOTES, 'UTF-8') ?>">
            <div class="sb-store-logo">
                <?php if (!empty($logoTiendaAdmin)): ?>
                    <img
                        src="<?= BASE_URL ?>/<?= htmlspecialchars(ltrim($logoTiendaAdmin, '/'), ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($nombreTiendaAdmin, ENT_QUOTES, 'UTF-8') ?>"
                        onerror="this.hidden = true; this.nextElementSibling.hidden = false;"
                    >

                    <span hidden>
                        <?= $icono('local') ?>
                    </span>
                <?php else: ?>
                    <span>
                        <?= $icono('local') ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="sb-texto min-w-0 flex-1">
                <p class="sb-store-name truncate"><?= htmlspecialchars($nombreTiendaAdmin) ?></p>
                <p class="sb-store-sub">Administración</p>
            </div>
        </a>
        <button type="button" onclick="alternarMenuCompacto()" title="Contraer / expandir menú" class="sb-control hidden lg:flex"><?= $icono('panel') ?></button>
        <button type="button" onclick="cerrarSidebar()" aria-label="Cerrar menú" class="sb-control lg:hidden">✕</button>
    </div>

    <!-- Acción rápida -->
    <div class="px-3 pt-3 shrink-0">
        <a href="<?= BASE_URL ?>/admin/venta/nueva" data-nombre="Nueva venta"
           class="sb-link sb-sale" title="Nueva venta">
            <?= $icono('mas') ?>
            <span class="sb-texto">Nueva venta</span>
        </a>
    </div>

    <!-- Menú -->
    <nav id="sidebarNav" class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-2 space-y-2">
        <?php foreach ($menu as $grupo => $links): ?>
            <div>
                <p class="sb-grupo-txt px-2 mb-1.5"><?= $grupo ?></p>
                <div class="sb-grupo-linea hidden mx-auto mb-2 w-6 border-t border-slate-200"></div>

                <div class="space-y-0">
                    <?php foreach ($links as [$ruta, $texto, $ico, $exacta]): ?>
                        <?php
                        $activo = $esActivo($ruta, $exacta);
                        $cant   = array_key_exists($ruta, $badges) ? (int) $badges[$ruta] : null;
                        ?>
                        <a href="<?= BASE_URL . $ruta ?>" data-nombre="<?= htmlspecialchars($texto) ?>"
                           title="<?= htmlspecialchars($texto) ?>" <?= $activo ? 'aria-current="page"' : '' ?>
                           class="sb-link <?= $activo ? 'sb-active' : '' ?>">
                            <span class="relative">
                                <?= $icono($ico) ?>
                                <?php if ($cant !== null): ?>
                                    <span class="sb-dot absolute -top-1 -right-1 w-2 h-2 rounded-full bg-red-500 ring-2 ring-white <?= $cant > 0 ? '' : '!hidden' ?>"></span>
                                <?php endif; ?>
                            </span>
                            <span class="sb-texto flex-1 truncate"><?= $texto ?></span>
                            <?php if ($cant !== null): ?>
                                <span data-badge="<?= htmlspecialchars($ruta) ?>"
                                      class="sb-num <?= $cant > 0 ? 'flex' : 'hidden' ?> text-[10px] font-bold rounded-full min-w-5 h-5 px-1 items-center justify-center">
                                    <?= $cant > 99 ? '99+' : $cant ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                    <?php if ($grupo === 'Catálogo'): ?>
                        <details class="sb-attributes" <?= $atributosActivo ? 'open' : '' ?>>
                            <summary class="sb-link <?= $atributosActivo ? 'sb-active' : '' ?>" title="Atributos">
                                <?= $icono('categorias') ?>
                                <span class="sb-texto flex-1">Atributos</span>
                                <svg class="sb-texto sb-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <div class="sb-submenu">
                                <?php foreach ($atributos as [$ruta, $texto, $ico, $exacta]): ?>
                                    <?php $activo = $esActivo($ruta, $exacta); ?>
                                    <a href="<?= BASE_URL . $ruta ?>" title="<?= htmlspecialchars($texto) ?>" class="sb-link <?= $activo ? 'sb-active' : '' ?>" <?= $activo ? 'aria-current="page"' : '' ?>>
                                        <?= $icono($ico) ?><span class="sb-texto flex-1 truncate"><?= htmlspecialchars($texto) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endif; ?>

                </div>
            </div>
        <?php endforeach; ?>
    </nav>

    <!-- Pie: ver tienda y sesión -->
    <div class="sb-footer p-3 space-y-1 shrink-0">
        <a href="<?= BASE_URL ?>/tienda" target="_blank" rel="noopener noreferrer" data-nombre="Ver tienda" title="Ver tienda"
           class="sb-link sb-public">
            <?= $icono('tienda') ?>
            <span class="sb-texto">Ver tienda</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/logout" data-nombre="Cerrar sesión"
           class="sb-link" title="Cerrar sesión">
            <?= $icono('salir') ?>
            <span class="sb-texto flex-1 min-w-0 truncate">
                <span class="block truncate">Cerrar sesión</span><span class="block text-xs text-slate-500 truncate"><?= htmlspecialchars($_SESSION['admin']['nombre'] ?? '') ?></span>
            </span>
        </a>
    </div>
</aside>

<script>
function alternarMenuCompacto() {
    const mini = document.documentElement.classList.toggle('sb-mini');
    try { localStorage.setItem('sbMini', mini ? '1' : '0'); } catch (e) {}
}
</script>