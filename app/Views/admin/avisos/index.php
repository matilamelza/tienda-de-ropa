<?php
$diasDe = fn($f) => max(0, (int) floor((time() - strtotime($f)) / 86400));

$linkWa = function (array $persona, array $g): string {
    $tel = $persona['telefono'];
    if (substr($tel, 0, 2) !== '54') $tel = '549' . ltrim($tel, '0');
    $txt = 'Hola' . ($persona['nombre'] ? ' ' . $persona['nombre'] : '') . '! Volvió el ' . $g['producto']
         . ($g['variante'] ? ' ' . $g['variante'] : '') . ' que buscabas 🙌 ' . url_absoluta('/producto/' . $g['slug']);
    return 'https://wa.me/' . $tel . '?text=' . rawurlencode($txt);
};
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Avisos de stock</h2>
    <p class="text-gray-500 text-sm">Clientes que dejaron su WhatsApp para que les avises cuando vuelva un talle.</p>
</div>

<?php if ($msg): ?>
    <div class="mb-6 px-4 py-3 rounded-xl text-sm border bg-green-50 text-green-700 border-green-200"><?= htmlspecialchars($msg[1]) ?></div>
<?php endif; ?>

<?php if (empty($grupos['volvio']) && empty($grupos['esperando'])): ?>
    <div class="bg-white rounded-lg shadow px-4 py-12 text-center text-gray-400 text-sm">
        Todavía nadie pidió que le avisen. Cuando un cliente elige un talle sin stock en la tienda, puede dejar su WhatsApp.
    </div>
<?php else: ?>
    <div class="space-y-6">

        <!-- ¡Volvió el stock! -->
        <section class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-5 py-4 border-b">
                <h3 class="font-bold text-gray-800">¡Volvió el stock! Avisales <span class="font-normal text-gray-400">(<?= count($grupos['volvio']) ?>)</span></h3>
                <p class="text-xs text-gray-400">Ya repusiste estos talles. Tocá 💬 para avisarle a cada uno: se abre WhatsApp con el mensaje listo y queda marcado como avisado.</p>
            </div>
            <?php if (empty($grupos['volvio'])): ?>
                <p class="px-5 py-6 text-sm text-gray-400">Nada para avisar por ahora.</p>
            <?php else: ?>
                <ul class="divide-y">
                    <?php foreach ($grupos['volvio'] as $g): ?>
                        <li class="px-5 py-4">
                            <p class="font-medium text-gray-900">
                                <?= htmlspecialchars($g['producto']) ?> <span class="font-normal text-gray-500">· <?= htmlspecialchars($g['variante'] ?: 'Única') ?></span>
                                <span class="ml-1 text-xs text-green-700"><?= (int) $g['disponible'] ?> en stock</span>
                            </p>
                            <ul class="mt-2 space-y-1.5">
                                <?php foreach ($g['personas'] as $pe): ?>
                                    <li class="aviso-fila flex items-center justify-between gap-3 text-sm" data-id="<?= (int) $pe['id_aviso'] ?>">
                                        <span class="text-gray-700">
                                            <?= htmlspecialchars($pe['nombre'] ?: 'Sin nombre') ?>
                                            <span class="text-gray-400">· <?= htmlspecialchars($pe['telefono']) ?> · hace <?= $diasDe($pe['creado_at']) ?> día(s)</span>
                                        </span>
                                        <a href="<?= htmlspecialchars($linkWa($pe, $g)) ?>" target="_blank" rel="noopener"
                                           onclick="marcarAvisado(<?= (int) $pe['id_aviso'] ?>, this)"
                                           class="shrink-0 px-3 py-1.5 rounded-lg bg-green-600 text-white hover:bg-green-700">💬 Avisar</a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <!-- Esperando que repongas -->
        <section class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-5 py-4 border-b">
                <h3 class="font-bold text-gray-800">Esperando que repongas <span class="font-normal text-gray-400">(<?= count($grupos['esperando']) ?>)</span></h3>
                <p class="text-xs text-gray-400">Talles sin stock que la gente está esperando. Los más pedidos, arriba: te dicen qué reponer primero.</p>
            </div>
            <?php if (empty($grupos['esperando'])): ?>
                <p class="px-5 py-6 text-sm text-gray-400">Nadie esperando.</p>
            <?php else: ?>
                <ul class="divide-y">
                    <?php foreach ($grupos['esperando'] as $g): ?>
                        <li class="px-5 py-4 flex flex-col md:flex-row md:items-start gap-2">
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-gray-900">
                                    <a href="<?= BASE_URL ?>/admin/productos/variantes?id=<?= (int) $g['id_producto'] ?>" class="hover:underline"><?= htmlspecialchars($g['producto']) ?></a>
                                    <span class="font-normal text-gray-500">· <?= htmlspecialchars($g['variante'] ?: 'Única') ?></span>
                                </p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    <?php foreach ($g['personas'] as $k => $pe): ?>
                                        <?= $k ? ' · ' : '' ?><?= htmlspecialchars($pe['nombre'] ?: $pe['telefono']) ?>
                                    <?php endforeach; ?>
                                </p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold text-gray-900"><?= count($g['personas']) ?> persona<?= count($g['personas']) !== 1 ? 's' : '' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>

<script>
// Al tocar "Avisar": se marca como avisado de fondo y la fila se apaga
function marcarAvisado(id, boton) {
    try {
        const datos = new FormData();
        datos.append('csrf_token', <?= json_encode(csrf_token()) ?>);
        datos.append('ids[]', id);
        datos.append('accion', 'avisado');
        fetch('<?= BASE_URL ?>/admin/avisos/marcar', { method: 'POST', body: datos, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
        const fila = boton.closest('.aviso-fila');
        fila.classList.add('opacity-40');
        boton.outerHTML = '<span class="shrink-0 text-xs text-green-700">✓ Avisado</span>';
    } catch (e) {}
}
</script>