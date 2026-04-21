<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$currentLocId = getCurrentLocationId();
$notificationDays = $_SESSION['notification_days'] ?? 7;

if ($currentLocId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM items i JOIN containers c ON i.container_id = c.id WHERE c.location_id = ?");
    $stmt->execute([$currentLocId]);
    $totalItems = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM items i JOIN containers c ON i.container_id = c.id WHERE c.location_id = ? AND i.expiry_date < CURDATE()");
    $stmt->execute([$currentLocId]);
    $expiredCount = $stmt->fetchColumn();
    
    $expiringStmt = $pdo->prepare("
        SELECT i.*, c.name as container_name, l.name as location_name
        FROM items i
        JOIN containers c ON i.container_id = c.id
        JOIN locations l ON c.location_id = l.id
        WHERE l.id = ? AND i.expiry_date IS NOT NULL 
          AND i.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ORDER BY i.expiry_date ASC
    ");
    $expiringStmt->execute([$currentLocId, $notificationDays]);
    $expiringItems = $expiringStmt->fetchAll();
} else {
    $totalItems = $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
    $expiredCount = $pdo->query("SELECT COUNT(*) FROM items WHERE expiry_date < CURDATE()")->fetchColumn();
    $expiringStmt = $pdo->prepare("
        SELECT i.*, c.name as container_name, l.name as location_name
        FROM items i
        LEFT JOIN containers c ON i.container_id = c.id
        LEFT JOIN locations l ON c.location_id = l.id
        WHERE i.expiry_date IS NOT NULL 
          AND i.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ORDER BY i.expiry_date ASC
    ");
    $expiringStmt->execute([$notificationDays]);
    $expiringItems = $expiringStmt->fetchAll();
}

include 'header.php';
?>

<div class="row">
    <div class="col-md-6 mb-3">
        <a href="items.php" class="text-decoration-none">
            <div class="card text-white bg-primary h-100"><div class="card-body"><h5 class="card-title"><?= $lang['total_items'] ?? 'Liczba przedmiotów' ?></h5><p class="card-text display-4"><?= $totalItems ?></p></div></div>
        </a>
    </div>
    <div class="col-md-6 mb-3">
        <a href="items.php?filter=expired" class="text-decoration-none">
            <div class="card text-white bg-warning h-100"><div class="card-body"><h5 class="card-title"><?= $lang['expired_items'] ?? 'Przedmioty po terminie' ?></h5><p class="card-text display-4"><?= $expiredCount ?></p></div></div>
        </a>
    </div>
</div>

<?php if (!empty($expiringItems)): ?>
<div class="card border-danger mb-4">
    <div class="card-header bg-danger text-white"><i class="bi bi-bell-fill"></i> <?= sprintf($lang['expiring_soon'] ?? 'Przedmioty z bliską datą ważności (≤%d dni)', $notificationDays) ?></div>
    <div class="card-body p-0">
        <div class="table-responsive"><table class="table table-striped mb-0">
            <thead><tr><th><?= $lang['name'] ?? 'Nazwa' ?></th><th><?= $lang['expiry_date'] ?? 'Data ważności' ?></th><th><?= $lang['location'] ?? 'Lokalizacja' ?></th><th><?= $lang['container'] ?? 'Kontener' ?></th><th><?= $lang['actions'] ?? 'Akcje' ?></th></tr></thead>
            <tbody>
            <?php foreach ($expiringItems as $item): ?>
            <tr class="clickable-row" data-href="item_detail.php?id=<?= $item['id'] ?>">
                <td><?= h($item['name']) ?></td>
                <td><?= date('Y-m-d', strtotime($item['expiry_date'])) ?></td>
                <td><?= h($item['location_name'] ?? 'brak') ?></td>
                <td><?= h($item['container_name'] ?? 'brak') ?></td>
                <td><a href="item_form.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary"><?= $lang['edit'] ?? 'Edytuj' ?></a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
<?php else: ?>
<div class="alert alert-success"><?= $lang['no_expiring'] ?? '✅ Brak przedmiotów z bliską datą ważności.' ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-secondary text-white"><?= $lang['quick_links'] ?? 'Szybkie linki' ?></div>
    <div class="card-body">
        <a href="items.php" class="btn btn-primary m-1">📦 <?= $lang['items'] ?? 'Przedmioty' ?></a>
        <a href="item_form.php" class="btn btn-success m-1">➕ <?= $lang['add_item'] ?? 'Dodaj przedmiot' ?></a>
        <a href="categories.php" class="btn btn-info m-1">🏷️ <?= $lang['manage_categories'] ?? 'Zarządzaj kategoriami' ?></a>
        <a href="containers.php" class="btn btn-info m-1">📦 <?= $lang['manage_containers'] ?? 'Zarządzaj kontenerami' ?></a>
        <a href="locations.php" class="btn btn-info m-1">📍 <?= $lang['manage_locations'] ?? 'Zarządzaj lokalizacjami' ?></a>
    </div>
</div>

<script>
document.querySelectorAll('.clickable-row').forEach(row => {
    row.addEventListener('click', () => window.location.href = row.dataset.href);
});
</script>

<?php include 'footer.php'; ?>