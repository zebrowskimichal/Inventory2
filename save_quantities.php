<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input) || empty($input)) {
    echo json_encode(['success' => false, 'error' => 'Brak danych']);
    exit;
}

$userId = getUserId();
$success = true;
$errors = [];
$changes = [];

foreach ($input as $itemId => $newQuantity) {
    $itemId = (int)$itemId;
    $newQuantity = (int)$newQuantity;
    $stmt = $pdo->prepare("SELECT quantity FROM items WHERE id = ?");
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();
    if (!$item) {
        $errors[] = "Przedmiot ID $itemId nie istnieje.";
        $success = false;
        continue;
    }
    $old = $item['quantity'];
    if ($old == $newQuantity) continue;
    $update = $pdo->prepare("UPDATE items SET quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $update->execute([$newQuantity, $itemId]);
    if ($update->rowCount() === 0) {
        $errors[] = "Nie udało się zaktualizować przedmiotu ID $itemId.";
        $success = false;
    } else {
        logTransaction($pdo, $userId, $itemId, 'quantity_change', 'quantity', $old, $newQuantity);
        $changes[$itemId] = ['old' => $old, 'new' => $newQuantity];
    }
}
if ($success) echo json_encode(['success' => true, 'changes' => $changes]);
else echo json_encode(['success' => false, 'errors' => $errors]);