<?php
require_once 'config.php';
if (isLoggedIn()) header('Location: index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        // Automatyczny wybór pierwszej lokalizacji
        $locStmt = $pdo->query("SELECT id FROM locations ORDER BY id LIMIT 1");
        $firstLoc = $locStmt->fetchColumn();
        $_SESSION['current_location_id'] = $firstLoc ? (int)$firstLoc : null;
        header('Location: index.php');
        exit;
    } else {
        $error = "Nieprawidłowa nazwa użytkownika lub hasło.";
    }
}
?>
<?php include 'header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow">
            <div class="card-header bg-primary text-white"><h3 class="mb-0">Logowanie</h3></div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= h($error) ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['logout_message'])): ?>
                    <div class="alert alert-success"><?= h($_SESSION['logout_message']); unset($_SESSION['logout_message']); ?></div>
                <?php endif; ?>
                <form method="post">
                    <div class="mb-3"><label class="form-label">Nazwa użytkownika</label><input type="text" name="username" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Hasło</label><input type="password" name="password" class="form-control" required></div>
                    <button type="submit" class="btn btn-primary w-100">Zaloguj</button>
                </form>
                <p class="mt-3 text-center">Nie masz konta? <a href="register.php">Zarejestruj się</a></p>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>