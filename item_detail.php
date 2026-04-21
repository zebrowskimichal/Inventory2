<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$itemId = (int)($_GET['id'] ?? 0);
if (!$itemId) redirectWithMessage('items.php', 'Nieprawidłowy identyfikator.', 'error');

$stmt = $pdo->prepare("
    SELECT i.*, c.name as category_name, con.name as container_name, l.name as location_name
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    LEFT JOIN containers con ON i.container_id = con.id
    LEFT JOIN locations l ON con.location_id = l.id
    WHERE i.id = ?
");
$stmt->execute([$itemId]);
$item = $stmt->fetch();
if (!$item) redirectWithMessage('items.php', 'Przedmiot nie istnieje.', 'error');

$transStmt = $pdo->prepare("
    SELECT t.*, u.username
    FROM transactions t
    LEFT JOIN users u ON t.user_id = u.id
    WHERE t.item_id = ?
    ORDER BY t.created_at DESC
");
$transStmt->execute([$itemId]);
$transactions = $transStmt->fetchAll();

$totalInLocation = 0;
if ($item['container_id']) {
    $locStmt = $pdo->prepare("SELECT SUM(quantity) as total FROM items WHERE container_id = ?");
    $locStmt->execute([$item['container_id']]);
    $totalInLocation = $locStmt->fetchColumn() ?: 0;
}

include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Szczegóły przedmiotu</h1>
    <div>
        <button id="saveQuantityBtn" class="btn btn-success me-2" style="display: none;">💾 Zapisz zmianę ilości</button>
        <a href="item_form.php?id=<?= $itemId ?>" class="btn btn-primary me-2">Edytuj</a>
        <a href="items.php" class="btn btn-secondary">Powrót</a>
    </div>
</div>
<div id="messageArea"></div>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white"><h5>Informacje podstawowe</h5></div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr><th>Nazwa</th><td><?= h($item['name']) ?></td></tr>
                    <tr><th>Ilość</th><td><div class="btn-group"><button class="btn btn-sm btn-outline-secondary decrement-quantity">-</button><span id="quantityValue" class="mx-2"><?= $item['quantity'] ?></span><button class="btn btn-sm btn-outline-secondary increment-quantity">+</button></div></td></tr>
                    <tr><th>Kod kreskowy</th><td><?= h($item['barcode'] ?: '—') ?></td></tr>
                    <tr><th>Kategoria</th><td><?= h($item['category_name'] ?: '—') ?></td></tr>
                    <tr><th>Kontener</th><td><?= h($item['container_name'] ?: '—') ?> (<?= h($item['location_name'] ?: 'brak lok.') ?>)</td></tr>
                    <tr><th>Data ważności</th><td><?= $item['expiry_date'] ? date('Y-m-d', strtotime($item['expiry_date'])) : '—' ?></td></tr>
                    <tr><th>Data utworzenia</th><td><?= date('Y-m-d H:i', strtotime($item['created_at'])) ?></td></tr>
                    <tr><th>Ostatnia modyfikacja</th><td><?= date('Y-m-d H:i', strtotime($item['updated_at'])) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-info text-white"><h5>Kontener</h5></div>
            <div class="card-body">
                <p><strong>Łączna ilość przedmiotów w tym kontenerze:</strong> <?= $totalInLocation ?></p>
            </div>
        </div>
        <?php if ($item['photo_path']): ?>
        <div class="card mb-4"><div class="card-header bg-secondary text-white"><h5>Zdjęcie</h5></div><div class="card-body text-center"><img src="<?= h($item['photo_path']) ?>" style="max-width:100%;max-height:300px;"></div></div>
        <?php endif; ?>
    </div>
</div>

<div class="card"><div class="card-header bg-dark text-white"><h5>Historia zmian</h5></div><div class="card-body p-0">
    <?php if (empty($transactions)): ?><div class="p-3">Brak zapisanych zmian.</div>
    <?php else: ?>
    <div class="table-responsive"><table class="table table-striped mb-0"><thead><tr><th>Data</th><th>Użytkownik</th><th>Akcja</th><th>Szczegóły</th></tr></thead><tbody>
    <?php foreach ($transactions as $t): ?>
    <tr><td><?= date('Y-m-d H:i:s', strtotime($t['created_at'])) ?></td><td><?= h($t['username']) ?></td>
    <td><?= match($t['action']) { 'create' => 'Utworzenie', 'update' => 'Edycja', 'quantity_change' => 'Zmiana ilości', default => $t['action'] } ?></td>
    <td><?php if ($t['action'] === 'update' && $t['field_name']): ?><?= h($t['field_name']) ?>: <span class="text-danger"><?= h($t['old_value'] ?? 'puste') ?></span> → <span class="text-success"><?= h($t['new_value'] ?? 'puste') ?></span><?php elseif ($t['action'] === 'quantity_change'): ?>Ilość: <span class="text-danger"><?= h($t['old_value']) ?></span> → <span class="text-success"><?= h($t['new_value']) ?></span><?php elseif ($t['action'] === 'create'): ?>Utworzono<?php else: ?><?= h($t['field_name'] ?? '') ?>: <?= h($t['old_value'] ?? '') ?> → <?= h($t['new_value'] ?? '') ?><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</div></div>

<script>
let originalQuantity = <?= $item['quantity'] ?>;
let newQuantity = originalQuantity;
let hasUnsavedChanges = false;
const quantitySpan = document.getElementById('quantityValue');
const saveBtn = document.getElementById('saveQuantityBtn');
function updateUI() { saveBtn.style.display = (newQuantity !== originalQuantity) ? 'inline-block' : 'none'; hasUnsavedChanges = (newQuantity !== originalQuantity); }
function updateQuantity(delta) { let v = newQuantity + delta; if (v < 0) v = 0; newQuantity = v; quantitySpan.innerText = v; updateUI(); }
document.querySelectorAll('.increment-quantity, .decrement-quantity').forEach(btn => {
    btn.addEventListener('click', e => { e.preventDefault(); updateQuantity(btn.classList.contains('increment-quantity') ? 1 : -1); });
});
saveBtn.addEventListener('click', () => {
    if (newQuantity === originalQuantity) return;
    fetch('save_quantities.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ [<?= $itemId ?>]: newQuantity })
    })
    .then(r => r.json())
    .then(data => {
        const msg = document.getElementById('messageArea');
        if (data.success) {
            msg.innerHTML = '<div class="alert alert-success">Zmieniono ilość: ' + data.changes[<?= $itemId ?>].old + ' → ' + data.changes[<?= $itemId ?>].new + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            originalQuantity = newQuantity;
            updateUI();
        } else {
            msg.innerHTML = '<div class="alert alert-danger">Błąd: ' + (data.error || 'nieznany') + '</div>';
        }
    });
});
window.addEventListener('beforeunload', e => { if (hasUnsavedChanges) { e.preventDefault(); e.returnValue = 'Masz niezapisane zmiany.'; } });
</script>
<?php include 'footer.php'; ?>