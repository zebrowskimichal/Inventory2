<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$currentLocId = getCurrentLocationId();
if (!$currentLocId) {
    redirectWithMessage('index.php', $lang['select_location_first'] ?? 'Wybierz lokalizację z menu.', 'error');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name']);
    if ($name) {
        $check = $pdo->prepare("SELECT id FROM containers WHERE name = ? AND location_id = ?");
        $check->execute([$name, $currentLocId]);
        if ($check->fetch()) {
            $error = $lang['container_exists'] ?? 'Kontener o tej nazwie już istnieje w tej lokalizacji.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO containers (name, location_id, created_by) VALUES (?, ?, ?)");
            $stmt->execute([$name, $currentLocId, getUserId()]);
            $message = $lang['container_added'] ?? 'Dodano kontener.';
        }
    } else {
        $error = $lang['name_required'] ?? 'Nazwa nie może być pusta.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    if (!isAdmin()) {
        $error = $lang['no_permission'] ?? 'Brak uprawnień.';
    } else {
        $id = (int)$_POST['id'];
        $newName = trim($_POST['new_name']);
        if ($newName === '') {
            $error = $lang['name_required'] ?? 'Nazwa nie może być pusta.';
        } else {
            $check = $pdo->prepare("SELECT id FROM containers WHERE name = ? AND location_id = ? AND id != ?");
            $check->execute([$newName, $currentLocId, $id]);
            if ($check->fetch()) {
                $error = $lang['container_exists'] ?? 'Kontener o tej nazwie już istnieje w tej lokalizacji.';
            } else {
                $stmt = $pdo->prepare("UPDATE containers SET name = ? WHERE id = ? AND location_id = ?");
                $stmt->execute([$newName, $id, $currentLocId]);
                $message = $lang['container_updated'] ?? 'Kontener zaktualizowany.';
            }
        }
    }
}

if (isset($_GET['delete']) && isAdmin()) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM containers WHERE id = ? AND location_id = ?");
    $stmt->execute([$id, $currentLocId]);
    $message = $lang['container_deleted'] ?? 'Kontener usunięty.';
}

$containersList = $pdo->prepare("SELECT c.*, l.name as location_name FROM containers c LEFT JOIN locations l ON c.location_id = l.id WHERE c.location_id = ? ORDER BY c.name");
$containersList->execute([$currentLocId]);
$containersList = $containersList->fetchAll();

include 'header.php';
?>
<h1><?= $lang['containers'] ?? 'Kontenery' ?> (<?= h(getCurrentLocationName($pdo)) ?>)</h1>
<?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<div class="row">
    <div class="col-md-4">
        <div class="card"><div class="card-body"><h5><?= $lang['add_container'] ?? 'Dodaj kontener' ?></h5><form method="post"><input type="text" name="name" class="form-control mb-2" placeholder="<?= $lang['container_name'] ?? 'Nazwa kontenera' ?>" required><button type="submit" name="add" class="btn btn-primary"><?= $lang['add'] ?? 'Dodaj' ?></button></form></div></div>
    </div>
    <div class="col-md-8">
        <?php if (empty($containersList)): ?><div class="alert alert-info"><?= $lang['no_containers'] ?? 'Brak kontenerów.' ?></div>
        <?php else: ?>
            <ul class="list-group">
                <?php foreach ($containersList as $c): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <a href="items.php?container_id=<?= $c['id'] ?>"><?= h($c['name']) ?></a>
                    <?php if (isAdmin()): ?>
                    <div>
                        <button class="btn btn-sm btn-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal" data-id="<?= $c['id'] ?>" data-name="<?= h($c['name']) ?>"><?= $lang['edit'] ?? 'Edytuj' ?></button>
                        <a href="?delete=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('<?= $lang['confirm_delete'] ?? 'Usunąć?' ?>')"><?= $lang['delete'] ?? 'Usuń' ?></a>
                    </div>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="post"><div class="modal-header"><h5><?= $lang['edit_container'] ?? 'Edytuj kontener' ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="id" id="edit_id"><input type="text" name="new_name" id="edit_name" class="form-control" required></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= $lang['cancel'] ?? 'Anuluj' ?></button><button type="submit" name="edit" class="btn btn-primary"><?= $lang['save'] ?? 'Zapisz' ?></button></div></form></div></div></div>
<script>
const editModal = document.getElementById('editModal');
editModal.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    document.getElementById('edit_id').value = button.getAttribute('data-id');
    document.getElementById('edit_name').value = button.getAttribute('data-name');
});
</script>
<?php include 'footer.php'; ?>