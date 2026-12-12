<?php
$configLogin = new ConfiguracionTienda();
$nombreLogin = $configLogin->get('tienda_nombre', 'Tienda');
$logoLogin = $configLogin->get('tienda_logo', '');
$logoLogin = trim((string) $logoLogin);
$logoUrl = $logoLogin === '' ? '' : (preg_match('~^https?://~i', $logoLogin) ? $logoLogin : rtrim(BASE_URL, '/') . '/' . ltrim($logoLogin, '/'));
$esc = function ($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$error = $_GET['error'] ?? '';
$mensaje = '';
if ($error === 'credenciales') $mensaje = 'Email o contraseña incorrectos.';
elseif ($error === 'campos') $mensaje = 'Completá todos los campos.';
elseif ($error === 'bloqueado') $mensaje = 'Demasiados intentos fallidos. Probá de nuevo en ' . max(1, (int) ($_GET['min'] ?? 15)) . ' minuto(s).';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresar · <?= $esc($nombreLogin) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: ui-sans-serif, system-ui, sans-serif
        }

        .brand-panel {
            background: radial-gradient(ellipse at 10% 90%, #203b61 0, transparent 55%), #111827
        }

        .field:focus-within {
            border-color: #0756a0;
            box-shadow: 0 0 0 3px #0756a015
        }

        [hidden] {
            display: none !important
        }

        /* Dashboard de demostración: HTML estático, sin datos privados. */
        .preview-wrap {
            container-type: inline-size;
            margin: 24px 0 0;
            pointer-events: none;
            user-select: none
        }

        .preview-frame {
            display: grid;
            grid-template-columns: 14% minmax(0, 1fr);
            background: #f1f2f4;
            color: #17212e;
            border: 1px solid #dce1e8;
            border-radius: 9px;
            overflow: hidden;
            box-shadow: 0 18px 48px #0005;
            font-size: 1.05cqw;
            line-height: 1.35;
            text-align: left
        }

        .preview-frame svg {
            width: 1.65cqw;
            height: 1.65cqw;
            flex: none;
            color: #64748b
        }

        .preview-side {
            background: white;
            border-right: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
            padding: .65cqw;
            min-width: 0
        }

        .preview-brand {
            display: flex;
            align-items: center;
            gap: .5cqw;
            padding: .4cqw 0 1cqw;
            border-bottom: 1px solid #e5e7eb;
            white-space: nowrap
        }

        .preview-brand>svg:first-child {
            width: 2.4cqw;
            height: 2.4cqw
        }

        .preview-brand>svg:last-child {
            margin-left: auto;
            width: 1.2cqw
        }

        .preview-brand small,
        .preview-footer small {
            display: block;
            color: #64748b;
            font-size: .85cqw
        }

        .preview-sale {
            background: #111827;
            color: white;
            border-radius: .5cqw;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .5cqw;
            padding: .65cqw 0;
            margin: .8cqw 0 .3cqw;
            font-weight: 600;
            white-space: nowrap
        }

        .preview-sale svg {
            color: white
        }

        .preview-group {
            text-transform: uppercase;
            font-size: .76cqw;
            font-weight: 700;
            letter-spacing: .06em;
            color: #64748b;
            margin: .7cqw .3cqw .3cqw
        }

        .preview-nav {
            display: flex;
            align-items: center;
            gap: .5cqw;
            padding: .4cqw .3cqw;
            border-radius: .4cqw;
            white-space: nowrap
        }

        .preview-nav.selected {
            background: #e8f0fc;
            color: #075985;
            font-weight: 700
        }

        .preview-nav.selected svg {
            color: #075985
        }

        .preview-nav i {
            margin-left: auto;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 50%;
            padding: .1cqw .4cqw;
            font-style: normal
        }

        .preview-footer {
            margin-top: auto;
            border-top: 1px solid #e5e7eb;
            padding-top: .7cqw
        }

        .preview-footer>div {
            display: flex;
            gap: .5cqw;
            align-items: center;
            padding: .5cqw .2cqw
        }

        .preview-footer>div:first-child {
            border: 1px solid #e5e7eb;
            border-radius: .4cqw
        }

        .preview-main {
            padding: 1.4cqw;
            min-width: 0
        }

        .preview-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.2cqw
        }

        .preview-heading h3 {
            font-size: 1.9cqw;
            font-weight: 750;
            line-height: 1.15
        }

        .preview-heading p {
            color: #64748b;
            font-size: 1.15cqw
        }

        .preview-tabs {
            display: flex;
            align-items: center;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: .5cqw;
            padding: .25cqw;
            gap: .7cqw;
            font-size: .85cqw;
            white-space: nowrap
        }

        .preview-tabs b {
            background: #111827;
            color: white;
            padding: .45cqw .65cqw;
            border-radius: .35cqw;
            font-weight: 500
        }

        .preview-tabs span:last-child {
            padding-right: .4cqw
        }

        .preview-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: .6cqw;
            box-shadow: 0 1px 1px #0000000a
        }

        .preview-today {
            display: flex;
            gap: 1.6cqw;
            padding: 1cqw 1.2cqw;
            color: #64748b
        }

        .preview-today b {
            color: #111827;
            margin-left: .25cqw
        }

        .preview-frame .green {
            color: #15803d
        }

        .preview-goal {
            display: flex;
            align-items: center;
            gap: .8cqw;
            color: #64748b;
            margin: 1.2cqw 0;
            font-size: .95cqw
        }

        .preview-goal b {
            font-weight: 500;
            margin-left: auto
        }

        .preview-goal>div {
            width: 12%;
            height: .45cqw;
            background: #e2e8f0;
            border-radius: 1cqw
        }

        .preview-goal>div span {
            display: block;
            width: 65%;
            height: 100%;
            background: #16a34a;
            border-radius: 1cqw
        }

        .preview-kpis {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .8cqw
        }

        .preview-kpi {
            padding: 1.1cqw;
            min-height: 6.7cqw
        }

        .preview-kpi>div {
            display: flex;
            justify-content: space-between;
            color: #64748b
        }

        .preview-kpi strong {
            display: block;
            font-size: 2.15cqw;
            line-height: 1.25;
            margin: .5cqw 0 .2cqw;
            letter-spacing: -.05em
        }

        .preview-kpi small {
            font-size: .82cqw;
            color: #94a3b8;
            display: block
        }

        .preview-cash,
        .preview-visits {
            display: flex;
            align-items: center;
            gap: 1.3cqw;
            padding: 1cqw 1.2cqw;
            margin-top: 1.1cqw
        }

        .preview-cash>span:first-child,
        .preview-visits>span:first-child {
            font-size: 1.7cqw
        }

        .preview-cash small,
        .preview-visits small {
            display: block;
            color: #64748b;
            font-size: .85cqw
        }

        .preview-cash b {
            display: block;
            font-size: 1.1cqw
        }

        .preview-arrow {
            margin-left: auto;
            color: #94a3b8
        }

        .preview-visits>div {
            flex: 1;
            color: #64748b
        }

        .preview-visits b {
            color: #111827
        }

        .preview-visits em {
            font-style: normal;
            color: #15803d;
            background: #f0fdf4;
            border-radius: .4cqw;
            padding: .2cqw .4cqw
        }

        .preview-bottom {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1cqw;
            margin-top: 1.1cqw
        }

        .preview-sales,
        .preview-tasks {
            padding: 1.1cqw;
            min-width: 0
        }

        .preview-card-title {
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .preview-card-title small {
            font-size: .75cqw;
            color: #64748b
        }

        .preview-card-title small span {
            color: #b7791f
        }

        .preview-graph {
            display: flex;
            justify-content: space-around;
            align-items: flex-end;
            height: 7cqw;
            margin: 1cqw .5cqw 1.3cqw;
            background: repeating-linear-gradient(to top, #e5e7eb 0 1px, transparent 1px 25%)
        }

        .preview-graph>div {
            height: 100%;
            width: 8%;
            display: flex;
            align-items: flex-end;
            position: relative
        }

        .preview-graph i {
            display: block;
            width: 100%;
            background: #263447;
            border-radius: .2cqw .2cqw 0 0
        }

        .preview-graph small {
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            color: #64748b;
            font-size: .8cqw
        }

        .preview-tasks>div {
            display: flex;
            justify-content: space-between;
            background: #fefce8;
            border-radius: .4cqw;
            padding: .6cqw;
            margin-top: .8cqw;
            font-size: .85cqw
        }

        .preview-tasks>div:last-child {
            background: #eff6ff
        }

        .preview-caption {
            text-align: center;
            color: #94a3b8;
            font-size: 10px;
            margin: 8px 0 22px
        }

        .brand-content {
            width: 100%;
            max-width: 780px;
            margin: auto;
            min-width: 0
        }

        .brand-heading h1 {
            font-size: clamp(25px, 2.2vw, 38px);
            font-weight: 700;
            letter-spacing: -.035em;
            line-height: 1.2
        }

        .brand-heading p {
            margin-top: 8px;
            color: #cbd5e1;
            font-size: 14px
        }

        .preview-wrap {
            margin: 22px auto 0;
            max-width: min(100%, 700px)
        }

        .preview-caption {
            margin: 9px 0 0
        }

        .brand-credit {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid #334155;
            padding-top: 16px;
            color: #94a3b8;
            flex-shrink: 0
        }

        .brand-credit p {
            font-size: 12px
        }

        .brand-credit strong {
            display: block;
            color: white;
            font-size: 15px;
            margin-top: 3px;
            font-weight: 600
        }

        .field input:-webkit-autofill,
        .field input:-webkit-autofill:hover,
        .field input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px #fff inset;
            -webkit-text-fill-color: #0f172a;
            caret-color: #0f172a
        }

        .field input:autofill {
            box-shadow: 0 0 0 1000px #fff inset
        }

        @media(min-width:1024px) {
            .brand-panel {
                padding: clamp(22px, 3vw, 52px);
                gap: 24px;
                min-width: 0
            }

            .preview-wrap {
                max-width: min(100%, 700px, calc((100vh - 250px) * 1.65));
            }
        }

        @media(min-width:1024px) and (max-height:650px) {
            .brand-panel {
                padding: 20px 28px;
                gap: 14px
            }

            .preview-wrap {
                margin-top: 14px;
                max-width: min(100%, 540px)
            }

            .brand-credit {
                padding-top: 10px
            }
        }
    </style>
</head>

<body class="min-h-screen bg-white text-slate-900">
    <main class="min-h-screen grid lg:grid-cols-[55%_45%]">
        <aside class="brand-panel hidden lg:flex flex-col justify-between text-white p-12 xl:p-16 gap-12">
            <div class="brand-content">
                <div class="brand-heading">
                    <h1>Gestión de tiendas online</h1>
                    <p>Ventas, pedidos, productos y clientes.</p>
                </div>
                <?php
                $demoIconos = [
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
                $demoIcono = function ($nombre) use ($demoIconos) {
                    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . ($demoIconos[$nombre] ?? '') . '</svg>';
                };
                $demoMenu = [
                    'General' => ['dashboard' => 'Dashboard', 'estadisticas' => 'Estadísticas'],
                    'Ventas' => ['pedidos' => 'Pedidos', 'encargues' => 'Encargues', 'avisos' => 'Avisos de stock', 'caja' => 'Caja', 'clientes' => 'Clientes'],
                    'Catálogo' => ['productos' => 'Productos', 'promociones' => 'Promociones', 'catalogo' => 'Catálogo PDF', 'categorias' => 'Atributos'],
                    'Administración' => ['personalizar' => 'Personalización', 'claves' => 'Contraseñas', 'cuenta' => 'Mi cuenta'],
                ];
                ?>
                <div class="preview-wrap" aria-hidden="true">
                    <div class="preview-frame">
                        <div class="preview-side">
                            <div class="preview-brand"><?= $demoIcono('local') ?><div><b>Mi tienda</b><small>Administración</small></div><?= $demoIcono('panel') ?></div>
                            <div class="preview-sale"><?= $demoIcono('mas') ?> Nueva venta</div>
                            <?php foreach ($demoMenu as $grupo => $items): ?>
                                <div class="preview-group"><?= $esc($grupo) ?></div>
                                <?php foreach ($items as $key => $label): ?>
                                    <div class="preview-nav <?= $key === 'dashboard' ? 'selected' : '' ?>"><?= $demoIcono($key) ?><span><?= $esc($label) ?></span><?php if ($key === 'pedidos'): ?><i>4</i><?php endif; ?></div>
                            <?php endforeach;
                            endforeach; ?>
                            <div class="preview-footer">
                                <div><?= $demoIcono('tienda') ?> Ver tienda</div>
                                <div><?= $demoIcono('salir') ?><span>Cerrar sesión<small>Administrador</small></span></div>
                            </div>
                        </div>
                        <div class="preview-main">
                            <div class="preview-heading">
                                <div>
                                    <h3>Dashboard</h3>
                                    <p>Cómo viene la tienda</p>
                                </div>
                                <div class="preview-tabs"><b>Este mes</b><span>Mes pasado</span><span>Últimos 30 días</span><span>Todo</span></div>
                            </div>
                            <div class="preview-card preview-today"><b>Hoy</b><span>Pedidos <b>5</b></span><span>Vendido <b>$125.000</b></span><span>Cobrado <b class="green">$100.000</b></span><span>Visitas <b>32</b></span></div>
                            <div class="preview-goal">🎯 Meta de ventas del mes <b>65% alcanzado</b>
                                <div><span></span></div>
                            </div>
                            <div class="preview-kpis">
                                <?php foreach ([['Ventas', '$845.200', 'pedidos confirmados, listos o entregados', ''], ['Cobrado', '$720.200', 'lo que entró de verdad a la caja', 'green'], ['Falta cobrar', '$125.000', 'en 5 pedidos confirmados', ''], ['Ganancia', '$285.200', 'descontando costos cargados', 'green'], ['Pedidos concretados', '40', '', ''], ['Ticket promedio', '$21.130', '', '']] as $kpi): ?>
                                    <div class="preview-card preview-kpi">
                                        <div><?= $esc($kpi[0]) ?><span>—</span></div><strong class="<?= $esc($kpi[3]) ?>"><?= $esc($kpi[1]) ?></strong><small><?= $esc($kpi[2]) ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="preview-card preview-cash"><span>💰</span><?php foreach ([['Plata hoy', '$100.000'], ['Efectivo', '$35.000'], ['Banco', '$45.000'], ['Mercado Pago', '$20.000']] as $item): ?><div><small><?= $esc($item[0]) ?></small><b><?= $esc($item[1]) ?></b></div><?php endforeach; ?><span class="preview-arrow">→</span></div>
                            <div class="preview-card preview-visits"><span>👥</span>
                                <div><b>186 visitantes</b> · 324 páginas vistas<small>Ver qué miran, qué buscan y de dónde llegan</small></div><em>↑ 18%</em><span>→</span>
                            </div>
                            <div class="preview-bottom">
                                <div class="preview-card preview-sales">
                                    <div class="preview-card-title"><b>Ventas por día</b><small>■ Este período <span>— Anterior</span></small></div>
                                    <div class="preview-graph"><?php foreach ([42, 65, 49, 78, 61, 95, 73] as $i => $h): ?><div><i style="height:<?= $h ?>%"></i><small><?= ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'][$i] ?></small></div><?php endforeach; ?></div>
                                </div>
                                <div class="preview-card preview-tasks"><b>Para hacer hoy</b>
                                    <div>☎ Pedidos esperando contacto <strong>4</strong></div>
                                    <div>□ Encargues pendientes <strong>2</strong></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="preview-caption">Vista de demostración · Datos ilustrativos</p>

            </div>
            <footer class="brand-credit">
                <div>
                    <p>Desarrollado por</p><strong>Matías Lamelza</strong>
                </div>
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m8 6-6 6 6 6m8-12 6 6-6 6M14 4l-4 16" />
                </svg>
            </footer>
        </aside>
        <section class="flex flex-col items-center justify-center px-6 py-10 sm:px-12">
            <div class="w-full max-w-sm">
                <div class="text-center mb-8">
                    <div class="mx-auto w-24 h-24 flex items-center justify-center mb-4 rounded-xl bg-white">
                        <?php if (!empty($logoLogin)): ?><img class="w-full h-full object-contain p-1" src="<?= $esc($logoUrl) ?>" alt="<?= $esc($nombreLogin) ?>" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden><?php else: ?><span><?php endif; ?><svg class="w-10 h-10 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                    <path d="M3 9l2-5h14l2 5v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0zM5 14v7h14v-7M10 21v-6h4v6" />
                                </svg></span></div>
                    <p class="text-sm font-semibold text-slate-600 mb-3"><?= $esc($nombreLogin) ?></p>
                    <h2 class="text-3xl font-bold tracking-tight">¡Bienvenido!</h2>
                    <p class="text-sm text-slate-500 mt-2">Ingresá a tu panel de administración.</p>
                </div>
                <?php if ($mensaje !== ''): ?><div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"><?= $esc($mensaje) ?></div><?php endif; ?>
                <form id="loginForm" action="<?= BASE_URL ?>/admin/ingresar" method="POST" class="space-y-5">
                    <?= csrf_field() ?>
                    <div><label for="email" class="block text-sm font-medium mb-2">Correo electrónico</label>
                        <div class="field flex items-center gap-3 border border-slate-300 rounded-xl px-4"><svg class="w-5 h-5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <path d="m3 7 9 6 9-6" />
                            </svg><input id="email" name="email" type="email" required autofocus autocomplete="username" placeholder="nombre@ejemplo.com" class="w-full min-w-0 py-3.5 text-sm outline-none bg-transparent"></div>
                    </div>
                    <div><label for="password" class="block text-sm font-medium mb-2">Contraseña</label>
                        <div class="field flex items-center gap-3 border border-slate-300 rounded-xl px-4"><svg class="w-5 h-5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                <rect x="4" y="10" width="16" height="11" rx="2" />
                                <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                            </svg><input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Tu contraseña" class="w-full min-w-0 py-3.5 text-sm outline-none bg-transparent"><button id="togglePassword" type="button" aria-label="Mostrar contraseña" aria-pressed="false" class="text-slate-500 hover:text-slate-900 p-1"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                    <path id="eyeSlash" d="m3 3 18 18" hidden />
                                </svg></button></div>
                    </div>
                    <button id="submitLogin" type="submit" class="w-full flex items-center justify-center gap-2 bg-gray-900 hover:bg-gray-800 disabled:opacity-60 text-white rounded-xl py-3.5 text-sm font-semibold transition"><span id="submitText">Iniciar sesión</span><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14m-6-6 6 6-6 6" />
                        </svg></button>
                </form>
                <p class="mt-6 text-center text-xs text-slate-500">Acceso exclusivo para administradores.</p>
                <div class="mt-7 pt-5 border-t border-slate-200 text-center"><a href="<?= BASE_URL ?>/tienda" class="text-sm text-slate-500 hover:text-slate-900">← Volver a la tienda</a></div>
                <p class="lg:hidden mt-10 text-center text-xs text-slate-400">Desarrollado por <span class="font-medium text-slate-600">Matías Lamelza</span></p>
            </div>
        </section>
    </main>
    <script>
        const password = document.getElementById('password');
        const toggle = document.getElementById('togglePassword');
        toggle.addEventListener('click', function() {
            const visible = password.type === 'password';
            password.type = visible ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(visible));
            toggle.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
            document.getElementById('eyeSlash').toggleAttribute('hidden', !visible);
        });
        const submit = document.getElementById('submitLogin');
        const submitText = document.getElementById('submitText');
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            if (submit.disabled) {
                e.preventDefault();
                return;
            }
            submit.disabled = true;
            submitText.textContent = 'Ingresando…';
        });
        window.addEventListener('pageshow', function() {
            submit.disabled = false;
            submitText.textContent = 'Iniciar sesión';
        });
    </script>
</body>

</html>