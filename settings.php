<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$userId = getUserId();
$message = '';
$error = '';

// Pobierz obecne ustawienia
$stmt = $pdo->prepare("SELECT language, theme, notification_days FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Zapisz preferencje
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $language = $_POST['language'] ?? 'pl';
    $theme = $_POST['theme'] ?? 'light';
    $notification_days = (int)($_POST['notification_days'] ?? 7);
    if ($notification_days < 1) $notification_days = 1;
    if ($notification_days > 30) $notification_days = 30;
    
    $update = $pdo->prepare("UPDATE users SET language = ?, theme = ?, notification_days = ? WHERE id = ?");
    $update->execute([$language, $theme, $notification_days, $userId]);
    $_SESSION['language'] = $language;
    $_SESSION['theme'] = $theme;
    $_SESSION['notification_days'] = $notification_days;
    $message = $lang['settings_saved'] ?? 'Ustawienia zapisane.';
}

// Zmiana hasła
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!password_verify($current, $row['password'])) {
        $error = $lang['wrong_current_password'] ?? 'Obecne hasło jest nieprawidłowe.';
    } elseif (strlen($new) < 6) {
        $error = $lang['password_too_short'] ?? 'Nowe hasło musi mieć co najmniej 6 znaków.';
    } elseif ($new !== $confirm) {
        $error = $lang['passwords_not_match'] ?? 'Nowe hasła nie są zgodne.';
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$hashed, $userId]);
        $message = $lang['password_changed'] ?? 'Hasło zostało zmienione.';
    }
}

// Import CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
    $errors = importCSV($pdo, $_FILES['csv_file']['tmp_name'], $userId);
    if (empty($errors)) {
        $message = $lang['import_success'] ?? 'Import zakończony sukcesem.';
    } else {
        $error = $lang['import_errors'] ?? 'Błędy importu:<br>' . implode('<br>', $errors);
    }
}

include 'header.php';
?>
<h1><?= $lang['settings'] ?? 'Ustawienia' ?></h1>
<?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header"><?= $lang['preferences'] ?? 'Preferencje' ?></div>
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label"><?= $lang['language'] ?? 'Język' ?></label>
                        <select name="language" class="form-select">
                            <option value="pl" <?= ($user['language'] ?? 'pl') == 'pl' ? 'selected' : '' ?>>Polski</option>
                            <option value="en" <?= ($user['language'] ?? 'pl') == 'en' ? 'selected' : '' ?>>English</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= $lang['theme'] ?? 'Motyw' ?></label>
                        <select name="theme" class="form-select">
                            <option value="light" <?= ($user['theme'] ?? 'light') == 'light' ? 'selected' : '' ?>>Jasny</option>
                            <option value="dark" <?= ($user['theme'] ?? 'light') == 'dark' ? 'selected' : '' ?>>Ciemny</option>
                            <option value="blue" <?= ($user['theme'] ?? 'light') == 'blue' ? 'selected' : '' ?>>Niebieski</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= $lang['notification_days'] ?? 'Dni ostrzeżenia o ważności' ?></label>
                        <input type="number" name="notification_days" class="form-control" value="<?= $user['notification_days'] ?? 7 ?>" min="1" max="30">
                    </div>
                    <button type="submit" name="update_settings" class="btn btn-primary"><?= $lang['save'] ?? 'Zapisz' ?></button>
                </form>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header"><?= $lang['import_csv'] ?? 'Importuj przedmioty z CSV' ?></div>
            <div class="card-body">
                <p><a href="#" id="downloadSampleBtn" class="btn btn-secondary"><?= $lang['download_sample'] ?? 'Pobierz wzór CSV' ?></a></p>
                <form method="post" enctype="multipart/form-data">
                    <input type="file" name="csv_file" class="form-control mb-2" accept=".csv" required>
                    <button type="submit" class="btn btn-info"><?= $lang['import'] ?? 'Importuj' ?></button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><?= $lang['password_change'] ?? 'Zmiana hasła' ?></div>
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label"><?= $lang['current_password'] ?? 'Obecne hasło' ?></label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= $lang['new_password'] ?? 'Nowe hasło (min. 6 znaków)' ?></label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= $lang['confirm_password'] ?? 'Potwierdź nowe hasło' ?></label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-warning"><?= $lang['change_password'] ?? 'Zmień hasło' ?></button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('downloadSampleBtn')?.addEventListener('click', function(e) {
    e.preventDefault();
    const headers = ['name', 'quantity', 'barcode', 'expiry_date', 'category_id', 'container_id', 'photo_path'];
    let csvContent = headers.join(',');
    const blob = new Blob(["\uFEFF" + csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'wzor_importu.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
});
</script>
<?php include 'footer.php'; ?>