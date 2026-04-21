<?php
require_once 'config.php';
if (isLoggedIn()) header('Location: index.php');

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (strlen($username) < 3) $errors[] = "Nazwa użytkownika musi mieć min. 3 znaki.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Nieprawidłowy adres email.";
    if (strlen($password) < 6) $errors[] = "Hasło musi mieć min. 6 znaków.";
    if ($password !== $confirm) $errors[] = "Hasła nie są zgodne.";
    
    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
            $stmt->execute([$username, $email, $hashed]);
            $success = true;
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $errors[] = "Nazwa użytkownika lub email już istnieje.";
            } else {
                $errors[] = "Błąd rejestracji. Spróbuj później.";
            }
        }
    }
}
?>
<?php include 'header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow">
            <div class="card-header bg-success text-white"><h3 class="mb-0">Rejestracja</h3></div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success">Rejestracja udana! Możesz się <a href="login.php">zalogować</a>.</div>
                <?php else: ?>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger"><?= implode('<br>', array_map('h', $errors)) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="mb-3"><label class="form-label">Nazwa użytkownika</label><input type="text" name="username" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Hasło (min. 6 znaków)</label><input type="password" name="password" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Potwierdź hasło</label><input type="password" name="confirm_password" class="form-control" required></div>
                        <button type="submit" class="btn btn-success w-100">Zarejestruj</button>
                    </form>
                    <p class="mt-3 text-center">Masz już konto? <a href="login.php">Zaloguj się</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>