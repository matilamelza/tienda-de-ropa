<?php
$pesos  = fn($n) => '$' . number_format((float) $n, 0, ',', '.');
$diasDe = fn($f) => $f ? max(0, (int) floor((time() - strtotime($f)) / 86400)) : 0;

$wa = function (array $it): ?string {
    $tel = preg_replace('/\D/', '', $it['telefono'] ?? '');
    if ($tel === '') return null;
    if (substr($tel, 0, 2) !== '54') $tel = '549' . ltrim($tel, '0');
    $txt = 'Hola ' . ($it['nombre'] ?? '') . '! Llegó tu ' . $it['producto'] . ' (pedido #' . (int) $it['id_pedido'] . '). Coordinamos la entrega?';
    return 'https://wa.me/' . $tel . '?text=' . rawurlencode($txt);
};

$secciones = [
    'pendiente' => ['Para pedir al proveedor', 'Lo que encargaron los clientes y todavía no pediste.', 'pedido', 'Marcar como pedido'],
    'pedido'    => ['En camino',               'Ya lo pediste al proveedor. Cuando llegue, marcalo: se suma al stock y se reserva para el cliente.', 'llego', 'Llegó'],
    'llego'     => ['Llegaron',                'Ya está en el local. Avisale al cliente y entregalo desde el pedido.', null, null],
];
$totalAbiertos = array_sum(array_map('count', $grupos));
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Encargues</h2>
    <p class="text-gray-500 text-sm">Los productos por encargue de los pedidos abiertos, agrupados para pedírselos al proveedor.</p>
</div>

<?php if ($msg): ?>
    <div class="mb-6 px-4 py-3 rounded-xl text-sm border
        <?= $msg[0] === 'ok' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
        <?= htmlspecialchars($msg[1]) ?>
    </div>
<?php endif; ?>

<?php if ($totalAbiertos === 0): ?>
    <div class="bg-white rounded-lg shadow px-4 py-12 text-center text-gray-400 text-sm">
        No hay encargues abiertos. Para vender por encargue, marcá el producto desde su ficha ("Venta por encargue").
    </div>
<?php else: ?>
    <div class="space-y-6">
        <?php foreach ($secciones as $paso => [$titulo, $ayuda, $siguiente, $boton]): ?>
            <?php $lista = $grupos[$paso]; ?>
            <section class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-5 py-4 border-b flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-gray-800"><?= $titulo ?> <span class="font-normal text-gray-400">(<?= count($lista) ?>)</span></h3>
                        <p class="text-xs text-gray-400"><?= $ayuda ?></p>
                    </div>
                </div>

                <?php if (empty($lista)): ?>
                    <p class="px-5 py-6 text-sm text-gray-400">Nada por acá.</p>
                <?php else: ?>
                    <ul class="divide-y">
                        <?php foreach ($lista as $g): ?>
                            <li class="px-5 py-4 flex flex-col md:flex-row md:items-start gap-3">
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium text-gray-900">
                                        <?= htmlspecialchars($g['producto']) ?>
                                        <span class="font-normal text-gray-500">· <?= htmlspecialchars($g['variante'] ?: 'Única') ?></span>
                                    </p>
                                    <p class="text-sm text-gray-700 mt-0.5">
                                        <strong><?= (int) $g['unidades'] ?></strong> unidad<?= $g['unidades'] !== 1 ? 'es' : '' ?>
                                        <?php if ($paso !== 'pendiente' && $g['desde']): ?>
                                            <span class="text-gray-400">· <?= $paso === 'pedido' ? 'pedido' : 'llegó' ?> hace <?= $diasDe($g['desde']) ?> día(s)</span>
                                        <?php endif; ?>
                                    </p>
                                    <div class="flex flex-wrap gap-x-3 gap-y-1 mt-1.5 text-xs">
                                        <?php foreach ($g['items'] as $it): ?>
                                            <span class="inline-flex items-center gap-1">
                                                <a href="<?= BASE_URL ?>/admin/pedido/<?= (int) $it['id_pedido'] ?>" class="text-gray-600 hover:underline">
                                                    #<?= (int) $it['id_pedido'] ?> · <?= htmlspecialchars(trim(($it['nombre'] ?? '') . ' ' . ($it['apellido'] ?? '')) ?: 'Sin nombre') ?><?= (int) $it['cantidad'] > 1 ? ' (' . (int) $it['cantidad'] . ')' : '' ?>
                                                </a>
                                                <?php if ($paso === 'llego' && ($link = $wa($it))): ?>
                                                    <a href="<?= htmlspecialchars($link) ?>" target="_blank" rel="noopener" class="text-green-600" title="Avisarle que llegó">💬</a>
                                                <?php endif; ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <?php if ($siguiente): ?>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/encargues/avanzar" class="shrink-0"
                                          onsubmit="return confirm('<?= $siguiente === 'llego' ? '¿Llegaron las ' . (int) $g['unidades'] . ' unidad(es)? Se suman al stock y se reservan para los clientes.' : '¿Marcar como pedido al proveedor?' ?>')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="paso" value="<?= $siguiente ?>">
                                        <?php foreach ($g['items'] as $it): ?>
                                            <input type="hidden" name="ids[]" value="<?= (int) $it['id_item'] ?>">
                                        <?php endforeach; ?>
                                        <button class="px-4 py-2 rounded-lg text-sm <?= $siguiente === 'llego' ? 'bg-gray-900 text-white hover:bg-gray-800' : 'border hover:bg-gray-50' ?>">
                                            <?= $boton ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>