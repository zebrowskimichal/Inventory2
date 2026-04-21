<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$locationId = (int)($_GET['location_id'] ?? 0);
if (!$locationId) redirectWithMessage('locations.php', 'Nie wybrano lokalizacji.', 'error');
$locCheck = $pdo->prepare("SELECT name FROM locations WHERE id = ?");
$locCheck->execute([$locationId]);
$location = $locCheck->fetch();
if (!$location) redirectWithMessage('locations.php', 'Lokalizacja nie istnieje.', 'error');

$transStmt = $pdo->prepare("
    SELECT t.*, u.username, i.name as item_name
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    JOIN containers c ON i.container_id = c.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE c.location_id = ?
    ORDER BY t.created_at DESC
");
$transStmt->execute([$locationId]);
$transactions = $transStmt->fetchAll();
include 'header.php';
?>
<h1>Historia zmian – lokalizacja: <?= h($location['name']) ?></h1>
<a href="locations.php" class="btn btn-secondary mb-3">Powrót</a>
<div class="card"><div class="card-body p-0">
    <?php if (empty($transactions)): ?><div class="p-3">Brak zmian.</div>
    <?php else: ?>
    <div class="table-responsive"><table class="table table-striped mb-0"><thead><tr><th>Data</th><th>Przedmiot</th><th>Użytkownik</th><th>Akcja</th><th>Szczegóły</th></tr></thead><tbody>
    <?php foreach ($transactions as $t): ?>
    <tr><td><?= date('Y-m-d H:i:s', strtotime($t['created_at'])) ?></td><td><a href="item_detail.php?id=<?= $t['item_id'] ?>"><?= h($t['item_name']) ?></a></td><td><?= h($t['username']) ?></td>
    <td><?= match($t['action']) { 'create' => 'Utworzenie', 'update' => 'Edycja', 'quantity_change' => 'Zmiana ilości', default => $t['action'] } ?></td>
    <td><?php if ($t['action'] === 'update' && $t['field_name']): ?><?= h($t['field_name']) ?>: <span class="text-danger"><?= h($t['old_value'] ?? 'puste') ?></span> → <span class="text-success"><?= h($t['new_value'] ?? 'puste') ?></span><?php elseif ($t['action'] === 'quantity_change'): ?>Ilość: <span class="text-danger"><?= h($t['old_value']) ?></span> → <span class="text-success"><?= h($t['new_value']) ?></span><?php elseif ($t['action'] === 'create'): ?>Utworzono<?php else: ?><?= h($t['field_name'] ?? '') ?>: <?= h($t['old_value'] ?? '') ?> → <?= h($t['new_value'] ?? '') ?><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</div></div>
<?php include 'footer.php'; ?>