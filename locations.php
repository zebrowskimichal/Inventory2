<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name']);
    if ($name) {
        $check = $pdo->prepare("SELECT id FROM locations WHERE name = ?");
        $check->execute([$name]);
        if ($check->fetch()) {
            $error = $lang['location_exists'] ?? 'Lokalizacja o tej nazwie już istnieje.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO locations (name, created_by) VALUES (?, ?)");
            $stmt->execute([$name, getUserId()]);
            $message = $lang['location_added'] ?? 'Dodano lokalizację.';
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
            $check = $pdo->prepare("SELECT id FROM locations WHERE name = ? AND id != ?");
            $check->execute([$newName, $id]);
            if ($check->fetch()) {
                $error = $lang['location_exists'] ?? 'Lokalizacja o tej nazwie już istnieje.';
            } else {
                $stmt = $pdo->prepare("UPDATE locations SET name = ? WHERE id = ?");
                $stmt->execute([$newName, $id]);
                $message = $lang['location_updated'] ?? 'Lokalizacja zmieniona.';
            }
        }
    }
}

if (isset($_GET['delete']) && isAdmin()) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM locations WHERE id = ?");
    $stmt->execute([$id]);
    $message = $lang['location_deleted'] ?? 'Lokalizacja usunięta.';
}

$locations = $pdo->query("SELECT * FROM locations ORDER BY name")->fetchAll();
include 'header.php';
?>
<h1><?= $lang['locations'] ?? 'Lokalizacje' ?></h1>
<?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<div class="row">
    <div class="col-md-4">
        <div class="card"><div class="card-body"><h5><?= $lang['add_location'] ?? 'Dodaj lokalizację' ?></h5><form method="post"><input type="text" name="name" class="form-control mb-2" placeholder="<?= $lang['location_name'] ?? 'Nazwa' ?>" required><button type="submit" name="add" class="btn btn-primary"><?= $lang['add'] ?? 'Dodaj' ?></button></form></div></div>
    </div>
    <div class="col-md-8">
        <?php if (empty($locations)): ?><div class="alert alert-info"><?= $lang['no_locations'] ?? 'Brak lokalizacji.' ?></div>
        <?php else: ?>
            <ul class="list-group">
                <?php foreach ($locations as $loc): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <a href="items.php?location_id=<?= $loc['id'] ?>"><?= h($loc['name']) ?></a>
                    <?php if (isAdmin()): ?>
                    <div>
                        <button class="btn btn-sm btn-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal" data-id="<?= $loc['id'] ?>" data-name="<?= h($loc['name']) ?>"><?= $lang['edit'] ?? 'Edytuj' ?></button>
                        <a href="?delete=<?= $loc['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('<?= $lang['confirm_delete'] ?? 'Usunąć?' ?>')"><?= $lang['delete'] ?? 'Usuń' ?></a>
                    </div>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="post"><div class="modal-header"><h5><?= $lang['edit_location'] ?? 'Edytuj lokalizację' ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="id" id="edit_id"><input type="text" name="new_name" id="edit_name" class="form-control" required></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= $lang['cancel'] ?? 'Anuluj' ?></button><button type="submit" name="edit" class="btn btn-primary"><?= $lang['save'] ?? 'Zapisz' ?></button></div></form></div></div></div>
<script>
const editModal = document.getElementById('editModal');
editModal.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    document.getElementById('edit_id').value = button.getAttribute('data-id');
    document.getElementById('edit_name').value = button.getAttribute('data-name');
});
</script>
<?php include 'footer.php'; ?>