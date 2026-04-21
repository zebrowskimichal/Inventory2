<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Nieprawidłowa metoda']);
    exit;
}

$itemId = $_POST['id'] ?? null;
$change = $_POST['change'] ?? null;

if (!$itemId || !$change) {
    echo json_encode(['success' => false, 'error' => 'Brak danych']);
    exit;
}

$userId = getUserId();

$stmt = $pdo->prepare("SELECT quantity FROM items WHERE id = ? AND user_id = ?");
$stmt->execute([$itemId, $userId]);
$item = $stmt->fetch();

if (!$item) {
    echo json_encode(['success' => false, 'error' => 'Przedmiot nie istnieje']);
    exit;
}

$newQuantity = $item['quantity'] + $change;
if ($newQuantity < 0) $newQuantity = 0;

$update = $pdo->prepare("UPDATE items SET quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?");
$update->execute([$newQuantity, $itemId, $userId]);

// Loguj zmianę ilości
logTransaction($pdo, $userId, $itemId, 'quantity_change', 'quantity', $item['quantity'], $newQuantity);

echo json_encode(['success' => true, 'newQuantity' => $newQuantity]);
?>