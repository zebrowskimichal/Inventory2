<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$id = $_GET['id'] ?? null;
if (!$id) {
    redirectWithMessage('items.php', 'Nieprawidłowy identyfikator.', 'error');
}

// Pobierz ścieżkę zdjęcia przed usunięciem
$stmt = $pdo->prepare("SELECT photo_path FROM items WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

if ($item) {
    if ($item['photo_path']) {
        deletePhoto($item['photo_path']);
    }
    // Usuń przedmiot (transakcje są kaskadowo usuwane przez FOREIGN KEY)
    $del = $pdo->prepare("DELETE FROM items WHERE id = ?");
    $del->execute([$id]);
    redirectWithMessage('items.php', 'Przedmiot został usunięty.');
} else {
    redirectWithMessage('items.php', 'Przedmiot nie istnieje.', 'error');
}