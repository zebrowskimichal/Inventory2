<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();
if (!isAdmin()) redirectWithMessage('index.php', $lang['no_permission'] ?? 'Brak dostępu.', 'error');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $userId = (int)$_POST['user_id'];
    $newPassword = $_POST['new_password'] ?? '';
    if (strlen($newPassword) < 6) {
        $error = $lang['password_too_short'] ?? 'Hasło musi mieć min. 6 znaków.';
    } else {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed, $userId]);
        $message = $lang['password_changed'] ?? 'Hasło zmienione.';
    }
}

if (isset($_GET['delete'])) {
    $userId = (int)$_GET['delete'];
    if ($userId == getUserId()) {
        $error = $lang['cant_delete_self'] ?? 'Nie możesz usunąć samego siebie.';
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $message = $lang['user_deleted'] ?? 'Użytkownik usunięty.';
    }
}

$users = $pdo->query("SELECT id, username, email, role FROM users ORDER BY id")->fetchAll();
include 'header.php';
?>
<h1><?= $lang['user_management'] ?? 'Zarządzanie użytkownikami' ?></h1>
<?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<div class="table-responsive">
    <table class="table table-striped">
        <thead><tr><th><?= $lang['id'] ?? 'ID' ?></th><th><?= $lang['username'] ?? 'Nazwa' ?></th><th><?= $lang['email'] ?? 'Email' ?></th><th><?= $lang['role'] ?? 'Rola' ?></th><th><?= $lang['change_password'] ?? 'Zmień hasło' ?></th><th><?= $lang['delete'] ?? 'Usuń' ?></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><?= h($u['username']) ?></td>
            <td><?= h($u['email']) ?></td>
            <td><?= $u['role'] ?></td>
            <td>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <input type="password" name="new_password" placeholder="<?= $lang['new_password'] ?? 'Nowe hasło' ?>" required>
                    <button type="submit" name="change_password" class="btn btn-sm btn-warning"><?= $lang['change'] ?? 'Zmień' ?></button>
                </form>
            </td>
            <td>
                <?php if ($u['id'] != getUserId()): ?>
                <a href="?delete=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('<?= $lang['confirm_delete'] ?? 'Usunąć?' ?>')"><?= $lang['delete'] ?? 'Usuń' ?></a>
                <?php else: ?>—<?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include 'footer.php'; ?>