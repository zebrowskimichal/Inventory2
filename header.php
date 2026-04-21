<?php
if (!function_exists('displayFlashMessage')) {
    require_once __DIR__ . '/functions.php';
}

if (isset($_GET['set_location'])) {
    $val = $_GET['set_location'];
    if ($val === 'all') {
        setCurrentLocationId(null);
    } else {
        setCurrentLocationId((int)$val);
    }
    $redirect = strtok($_SERVER['REQUEST_URI'], '?');
    header("Location: $redirect");
    exit;
}

$currentLocId = getCurrentLocationId();
$currentLocName = getCurrentLocationName($pdo);

$langCode = 'pl';
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT language FROM users WHERE id = ?");
    $stmt->execute([getUserId()]);
    $langCode = $stmt->fetchColumn() ?: 'pl';
}
$langFile = __DIR__ . "/lang/$langCode.php";
$lang = file_exists($langFile) ? include $langFile : include __DIR__ . "/lang/pl.php";
$_SESSION['language'] = $langCode;

$theme = 'light';
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT theme FROM users WHERE id = ?");
    $stmt->execute([getUserId()]);
    $theme = $stmt->fetchColumn() ?: 'light';
}
?>
<!DOCTYPE html>
<html lang="<?= $langCode ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= $lang['app_name'] ?? 'Domowa Inwentaryzacja' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar-brand { font-weight: bold; }
        .clickable-row { cursor: pointer; }
        @media (max-width: 768px) {
            .table thead { display: none; }
            .table, .table tbody, .table tr, .table td { display: block; width: 100%; }
            .table tr { 
                margin-bottom: 0.75rem; 
                border: 1px solid #dee2e6; 
                border-radius: 0.5rem; 
                padding: 0.5rem; 
                background-color: #fff;
            }
            .table td { 
                display: flex; 
                justify-content: space-between; 
                align-items: center; 
                padding: 0.25rem 0.5rem; 
                border-bottom: none;
                font-size: 0.85rem;
            }
            .table td:last-child { border-bottom: none; }
            .table td::before { 
                content: attr(data-label); 
                font-weight: bold; 
                width: 40%; 
                font-size: 0.8rem;
            }
            .btn-group .btn { padding: 0.1rem 0.4rem; font-size: 0.75rem; margin: 0 2px; }
            .quantity-value { font-size: 0.9rem; margin: 0 4px; }
            img { max-width: 40px; max-height: 40px; }
            .container { padding-left: 12px; padding-right: 12px; }
            .d-flex .btn-group { flex-wrap: wrap; gap: 0.5rem; }
            .d-flex .btn-group .btn { margin: 0; }
            .item-card .btn-group .btn { margin: 0 2px; }
            .item-card .row { margin-top: 0.25rem; margin-bottom: 0.25rem; }
        }
        <?php if ($theme === 'dark'): ?>
        body { background-color: #1a1a2e; color: #e0e0e0; }
        .card, .navbar-dark, .table, .list-group-item { background-color: #16213e; color: #e0e0e0; border-color: #0f3460; }
        .card-header, .list-group-item { background-color: #0f3460; }
        @media (max-width: 768px) { .table tr { background-color: #16213e; } }
        <?php elseif ($theme === 'blue'): ?>
        body { background-color: #e8f0fe; }
        .navbar-dark { background-color: #0a2b4e !important; }
        .btn-primary { background-color: #1a5f7a; border-color: #1a5f7a; }
        .card-header { background-color: #2c7da0; color: white; }
        <?php endif; ?>
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">🏠 <?= $lang['app_name'] ?? 'Moja Inwentaryzacja' ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item"><a class="nav-link" href="index.php"><?= $lang['dashboard'] ?? 'Dashboard' ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="items.php"><?= $lang['items'] ?? 'Przedmioty' ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="categories.php"><?= $lang['categories'] ?? 'Kategorie' ?></a></li>
                    <?php if ($currentLocId): ?>
                        <li class="nav-item"><a class="nav-link" href="containers.php"><?= $lang['containers'] ?? 'Kontenery' ?></a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link disabled" href="#"><?= $lang['containers'] ?? 'Kontenery' ?></a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link" href="locations.php"><?= $lang['locations'] ?? 'Lokalizacje' ?></a></li>
                    <?php if (isAdmin()): ?>
                        <li class="nav-item"><a class="nav-link" href="users.php"><?= $lang['users'] ?? 'Użytkownicy' ?></a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link" href="settings.php"><?= $lang['settings'] ?? 'Ustawienia' ?></a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php"><?= $lang['login'] ?? 'Zaloguj' ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="help.php"><?= $lang['help'] ?? 'Pomoc' ?></a></li>
                <?php endif; ?>
            </ul>
            <?php if (isLoggedIn()): ?>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="locationDropdown" role="button" data-bs-toggle="dropdown">
                        📍 <?= h($currentLocName) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="?set_location=all">🌍 <?= $lang['all_locations'] ?? 'Wszystkie lokalizacje' ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php
                        $allLocs = $pdo->query("SELECT id, name FROM locations ORDER BY name")->fetchAll();
                        foreach ($allLocs as $loc):
                        ?>
                        <li><a class="dropdown-item" href="?set_location=<?= $loc['id'] ?>">🏠 <?= h($loc['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link" href="logout.php"><?= $lang['logout'] ?? 'Wyloguj' ?> (<?= h($_SESSION['username']) ?>)</a></li>
            </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>
<div class="container mt-3">
    <?php displayFlashMessage(); ?>