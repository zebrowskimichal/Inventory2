<?php
require_once 'config.php';

function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit;
}

function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        echo '<div class="alert alert-' . ($type === 'error' ? 'danger' : $type) . ' alert-dismissible fade show" role="alert">'
            . h($_SESSION['flash_message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    }
}

function uploadPhoto($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed)) return null;
    if ($file['size'] > 5 * 1024 * 1024) return null;
    
    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'item_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return 'uploads/' . $filename;
    }
    return null;
}

function deletePhoto($path) {
    $fullPath = __DIR__ . '/' . $path;
    if ($path && file_exists($fullPath)) {
        unlink($fullPath);
    }
}

function getExpiringItems($pdo, $notificationDays, $currentLocId = null) {
    $sql = "SELECT i.*, c.name as container_name, l.name as location_name
            FROM items i
            JOIN containers c ON i.container_id = c.id
            LEFT JOIN locations l ON c.location_id = l.id
            WHERE i.expiry_date IS NOT NULL 
              AND i.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)";
    $params = [$notificationDays];
    if ($currentLocId) {
        $sql .= " AND c.location_id = ?";
        $params[] = $currentLocId;
    }
    $sql .= " ORDER BY i.expiry_date ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function logTransaction($pdo, $userId, $itemId, $action, $fieldName = null, $oldValue = null, $newValue = null) {
    $stmt = $pdo->prepare("
        INSERT INTO transactions (user_id, item_id, action, field_name, old_value, new_value)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $itemId, $action, $fieldName, $oldValue, $newValue]);
}

function exportToCSV($data, $filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
    } else {
        fputcsv($output, ['Brak danych do eksportu']);
    }
    fclose($output);
    exit;
}

function importCSV($pdo, $filePath, $userId) {
    $content = file_get_contents($filePath);
    if (substr($content, 0, 3) == "\xEF\xBB\xBF") {
        $content = substr($content, 3);
    }
    $lines = explode("\n", $content);
    $headers = str_getcsv(array_shift($lines));
    $errors = [];
    $rowNum = 1;
    foreach ($lines as $line) {
        $rowNum++;
        if (trim($line) === '') continue;
        $data = array_combine($headers, str_getcsv($line));
        if (!$data) continue;
        
        if (empty($data['name'])) {
            $errors[] = "Wiersz $rowNum: Nazwa wymagana";
            continue;
        }
        $containerId = null;
        if (!empty($data['container_id'])) {
            $stmt = $pdo->prepare("SELECT id FROM containers WHERE id = ?");
            $stmt->execute([$data['container_id']]);
            $containerId = $stmt->fetchColumn();
            if (!$containerId) {
                $errors[] = "Wiersz $rowNum: Kontener o ID {$data['container_id']} nie istnieje";
                continue;
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO items (name, quantity, barcode, expiry_date, category_id, container_id, photo_path, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['name'],
            $data['quantity'] ?? 1,
            $data['barcode'] ?? null,
            $data['expiry_date'] ?? null,
            $data['category_id'] ?? null,
            $containerId,
            $data['photo_path'] ?? null,
            $userId
        ]);
    }
    return $errors;
}

function getCurrentLocationId() {
    return $_SESSION['current_location_id'] ?? null;
}
function setCurrentLocationId($id) {
    $_SESSION['current_location_id'] = $id;
}
function getCurrentLocationName($pdo) {
    $id = getCurrentLocationId();
    if (!$id) return 'Wszystkie lokalizacje';
    $stmt = $pdo->prepare("SELECT name FROM locations WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ?: 'Nieznana';
}

function isAdmin() {
    return ($_SESSION['role'] ?? 'user') === 'admin';
}
?>