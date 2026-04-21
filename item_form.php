<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$currentLocId = getCurrentLocationId();
if (!$currentLocId) {
    redirectWithMessage('items.php', 'Aby dodać lub edytować przedmiot, najpierw wybierz konkretną lokalizację z menu.', 'error');
}

$id = $_GET['id'] ?? null;
$item = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) redirectWithMessage('items.php', 'Przedmiot nie istnieje.', 'error');
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$containers = $pdo->prepare("SELECT * FROM containers WHERE location_id = ? ORDER BY name");
$containers->execute([$currentLocId]);
$containersList = $containers->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $quantity = (int)($_POST['quantity'] ?? 1);
    $barcode = trim($_POST['barcode'] ?? '');
    $expiry_date = empty($_POST['expiry_date']) ? null : $_POST['expiry_date'];
    $category_id = $_POST['category_id'] ?: null;
    $container_id = $_POST['container_id'] ?: null;
    // Automatyczne przypisanie lokalizacji (z sesji, jeśli nie ma kontenera)
    $location_id = $container_id ? null : $currentLocId;
    
    $errors = [];
    if (empty($name)) $errors[] = "Nazwa jest wymagana.";
    if ($quantity < 0) $errors[] = "Ilość nie może być ujemna.";
    
    $photo_path = $item['photo_path'] ?? null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploaded = uploadPhoto($_FILES['photo']);
        if ($uploaded) {
            if ($photo_path) deletePhoto($photo_path);
            $photo_path = $uploaded;
        } else {
            $errors[] = "Nieprawidłowy plik zdjęcia (max 5MB, JPG/PNG/WEBP).";
        }
    }
    
    if (empty($errors)) {
        if ($id) {
            $oldStmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
            $oldStmt->execute([$id]);
            $oldItem = $oldStmt->fetch();

            $sql = "UPDATE items SET name=?, quantity=?, barcode=?, expiry_date=?, category_id=?, container_id=?, location_id=?, photo_path=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $quantity, $barcode, $expiry_date, $category_id, $container_id, $location_id, $photo_path, $id]);

            $fieldsToCompare = ['name','quantity','barcode','expiry_date','category_id','container_id','location_id','photo_path'];
            foreach ($fieldsToCompare as $field) {
                $oldVal = $oldItem[$field];
                $newVal = $$field;
                if ((string)$oldVal !== (string)$newVal) {
                    logTransaction($pdo, getUserId(), $id, 'update', $field, $oldVal, $newVal);
                }
            }
            redirectWithMessage('items.php', 'Przedmiot zaktualizowany.');
        } else {
            $sql = "INSERT INTO items (name, quantity, barcode, expiry_date, category_id, container_id, location_id, photo_path, created_by) VALUES (?,?,?,?,?,?,?,?,?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $quantity, $barcode, $expiry_date, $category_id, $container_id, $location_id, $photo_path, getUserId()]);
            $newId = $pdo->lastInsertId();
            logTransaction($pdo, getUserId(), $newId, 'create');
            redirectWithMessage('items.php', 'Przedmiot dodany.');
        }
    }
}
include 'header.php';
?>

<h1><?= $id ? 'Edytuj przedmiot' : 'Dodaj przedmiot' ?></h1>
<?php if (!empty($errors)): ?><div class="alert alert-danger"><?= implode('<br>', array_map('h', $errors)) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
    <div class="mb-3"><label class="form-label">Nazwa *</label><input type="text" name="name" class="form-control" value="<?= h($item['name'] ?? '') ?>" required></div>
    <div class="mb-3"><label class="form-label">Ilość</label><input type="number" name="quantity" class="form-control" value="<?= $item['quantity'] ?? 1 ?>" min="0"></div>
    <div class="mb-3"><label class="form-label">Kod kreskowy</label>
        <div class="input-group">
            <input type="text" name="barcode" id="barcode" class="form-control" value="<?= h($item['barcode'] ?? '') ?>">
            <button type="button" class="btn btn-secondary" id="scanBarcodeBtn">📷 Skanuj</button>
        </div>
    </div>
    <div class="mb-3"><label class="form-label">Data ważności</label><input type="date" name="expiry_date" class="form-control" value="<?= $item['expiry_date'] ?? '' ?>"></div>
    <div class="mb-3"><label class="form-label">Kategoria</label><select name="category_id" class="form-select"><option value="">Brak</option><?php foreach($categories as $c): ?><option value="<?= $c['id'] ?>" <?= ($item['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Kontener</label><select name="container_id" class="form-select"><option value="">Brak</option><?php foreach($containersList as $con): ?><option value="<?= $con['id'] ?>" <?= ($item['container_id'] ?? '') == $con['id'] ? 'selected' : '' ?>><?= h($con['name']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Zdjęcie</label><?php if ($item['photo_path'] ?? false): ?><div><img src="<?= h($item['photo_path']) ?>" style="max-width:150px;" class="mb-2"></div><?php endif; ?><input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp"></div>
    <button type="submit" class="btn btn-primary">Zapisz</button>
    <a href="items.php" class="btn btn-secondary">Anuluj</a>
</form>

<!-- Modal skanera -->
<div class="modal fade" id="scannerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Skanuj kod kreskowy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="reader" style="width:100%;"></div>
                <div class="mt-2 text-center">
                    <button type="button" id="stopScannerBtn" class="btn btn-danger btn-sm">Zatrzymaj</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zamknij</button>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let html5QrCode = null;
    const modalElement = document.getElementById('scannerModal');
    const barcodeInput = document.getElementById('barcode');

    function startScanner() {
        if (html5QrCode) {
            html5QrCode.stop().catch(console.warn);
        }
        html5QrCode = new Html5Qrcode("reader");
        const config = { fps: 10, qrbox: { width: 250, height: 250 } };
        html5QrCode.start({ facingMode: "environment" }, config, (decodedText) => {
            barcodeInput.value = decodedText;
            stopScanner();
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) modal.hide();
        }).catch(err => {
            console.error(err);
            alert('Nie można uruchomić kamery: ' + err);
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) modal.hide();
        });
    }

    function stopScanner() {
        if (html5QrCode) {
            html5QrCode.stop().catch(console.warn);
            html5QrCode = null;
        }
    }

    document.getElementById('scanBarcodeBtn').addEventListener('click', function() {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    });
    modalElement.addEventListener('shown.bs.modal', startScanner);
    modalElement.addEventListener('hidden.bs.modal', stopScanner);
    document.getElementById('stopScannerBtn').addEventListener('click', function() {
        stopScanner();
        const modal = bootstrap.Modal.getInstance(modalElement);
        if (modal) modal.hide();
    });
});
</script>

<?php include 'footer.php'; ?>