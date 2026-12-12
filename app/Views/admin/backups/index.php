<?php
$peso = function (int $b): string {
    return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 0, ',', '.') . ' KB';
};
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Copias de seguridad</h2>
        <p class="text-gray-500 text-sm">Se hace una por día, sola. Se guardan las últimas <?= Backup::CONSERVAR ?>.</p>
    </div>
    <form method="POST" action="<?= BASE_URL ?>/admin/backups/crear" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Haciendo la copia…';">
        <?= csrf_field() ?>
        <button class="bg-gray-900 text-white px-4 py-2 rounded-lg hover:bg-gray-800">Hacer copia ahora</button>
    </form>
</div>

<?php if ($msg): ?>
    <div class="mb-6 px-4 py-3 rounded-xl text-sm border max-w-3xl
        <?= $msg[0] === 'ok' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
        <?= htmlspecialchars($msg[1]) ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-lg shadow overflow-hidden max-w-3xl">
    <?php if (empty($copias)): ?>
        <p class="px-4 py-12 text-center text-gray-400 text-sm">Todavía no hay copias. Tocá "Hacer copia ahora" para la primera.</p>
    <?php else: ?>
        <ul class="divide-y">
            <?php foreach ($copias as $i => $c): ?>
                <li class="px-4 py-3 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-gray-900">
                            <?= date('d/m/Y', $c['fecha']) ?> <span class="text-gray-500 font-normal"><?= date('H:i', $c['fecha']) ?></span>
                            <?php if ($i === 0): ?><span class="ml-1 text-xs text-green-700">· la más reciente</span><?php endif; ?>
                        </p>
                        <p class="text-xs text-gray-400"><?= htmlspecialchars($c['nombre']) ?> · <?= $peso($c['peso']) ?></p>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/backups/descargar?f=<?= urlencode($c['nombre']) ?>"
                       class="text-sm text-gray-600 hover:text-gray-900 border rounded-lg px-3 py-1.5">Descargar</a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<div class="max-w-3xl mt-6 text-sm text-gray-500 bg-gray-50 rounded-xl p-4 space-y-1">
    <p class="font-semibold text-gray-700">¿Cómo se restaura?</p>
    <p>En phpMyAdmin: elegí la base → <strong>Importar</strong> → subí el archivo <code>.sql.gz</code> tal cual (no hace falta descomprimirlo) → Continuar.</p>
    <p>Reemplaza todo lo que hay en la base por lo de esa copia. Antes de restaurar, hacé una copia de lo actual, por las dudas.</p>
    <p class="text-xs text-gray-400">Las copias son de la base de datos (productos, pedidos, caja, clientes, configuración). Las fotos no se incluyen.</p>
</div>