<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$userId = getUserId();
$currentLocId = getCurrentLocationId();

// ============================================================
// 1. Pobranie parametrów (filtry, sortowanie)
// ============================================================
$sort = $_GET['sort'] ?? 'name';
$sort_dir = $_GET['dir'] ?? 'asc';
$allowedSort = ['name', 'quantity', 'barcode', 'category_name', 'container_name', 'expiry_date', 'updated_at'];
if (!in_array($sort, $allowedSort)) $sort = 'name';
$sort_dir = ($sort_dir === 'desc') ? 'desc' : 'asc';

$filter = $_GET['filter'] ?? '';

// Filtry
$name = trim($_GET['name'] ?? '');
$quantity = isset($_GET['quantity']) && $_GET['quantity'] !== '' ? (int)$_GET['quantity'] : null;
$barcode = trim($_GET['barcode'] ?? '');
$category_id = $_GET['category_id'] ?? '';
$category_name_like = trim($_GET['category_name_like'] ?? '');
$container_id = $_GET['container_id'] ?? '';
$container_name_like = trim($_GET['container_name_like'] ?? '');
$expiry_date_operator = $_GET['expiry_date_operator'] ?? '>=';
$expiry_date = $_GET['expiry_date'] ?? '';
$expiry_date_to = $_GET['expiry_date_to'] ?? '';
$updated_date = $_GET['updated_date'] ?? '';

// ============================================================
// 2. Budowanie zapytania SQL
// ============================================================
$sql = "SELECT i.*, c.name as category_name, con.name as container_name, loc.name as location_name
        FROM items i
        LEFT JOIN categories c ON i.category_id = c.id
        LEFT JOIN containers con ON i.container_id = con.id
        LEFT JOIN locations loc ON i.location_id = loc.id
        WHERE 1=1";
$params = [];

if ($currentLocId) {
    $sql .= " AND (i.location_id = ? OR con.location_id = ?)";
    $params[] = $currentLocId;
    $params[] = $currentLocId;
}

if ($filter === 'expired') {
    $sql .= " AND i.expiry_date < CURDATE()";
} elseif ($filter === 'expiring') {
    $notificationDays = $_SESSION['notification_days'] ?? 7;
    $sql .= " AND i.expiry_date IS NOT NULL 
              AND i.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)";
    $params[] = $notificationDays;
}

if (!empty($name)) {
    $sql .= " AND i.name LIKE ?";
    $params[] = "%$name%";
}
if (!empty($barcode)) {
    $sql .= " AND i.barcode LIKE ?";
    $params[] = "%$barcode%";
}
if (!empty($category_name_like)) {
    $sql .= " AND c.name LIKE ?";
    $params[] = "%$category_name_like%";
}
if (!empty($container_name_like)) {
    $sql .= " AND con.name LIKE ?";
    $params[] = "%$container_name_like%";
}
if ($quantity !== null) {
    $sql .= " AND i.quantity = ?";
    $params[] = $quantity;
}
if (!empty($updated_date)) {
    $sql .= " AND DATE(i.updated_at) = ?";
    $params[] = $updated_date;
}
if (!empty($category_id)) {
    $sql .= " AND i.category_id = ?";
    $params[] = $category_id;
}
if (!empty($container_id)) {
    $sql .= " AND i.container_id = ?";
    $params[] = $container_id;
}
if (!empty($expiry_date)) {
    if ($expiry_date_operator === 'between' && !empty($expiry_date_to)) {
        $sql .= " AND i.expiry_date BETWEEN ? AND ?";
        $params[] = $expiry_date;
        $params[] = $expiry_date_to;
    } elseif ($expiry_date_operator === '<') {
        $sql .= " AND i.expiry_date < ?";
        $params[] = $expiry_date;
    } elseif ($expiry_date_operator === '>=') {
        $sql .= " AND i.expiry_date >= ?";
        $params[] = $expiry_date;
    }
}

$orderBy = match ($sort) {
    'name' => "i.name $sort_dir",
    'quantity' => "i.quantity $sort_dir",
    'barcode' => "i.barcode $sort_dir",
    'category_name' => "c.name $sort_dir",
    'container_name' => "con.name $sort_dir",
    'expiry_date' => "i.expiry_date $sort_dir",
    'updated_at' => "i.updated_at $sort_dir",
    default => "i.name ASC"
};
$sql .= " ORDER BY $orderBy";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Pobranie list do filtrów
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
$containers = $pdo->prepare("SELECT id, name FROM containers WHERE location_id = ? ORDER BY name");
$containers->execute([$currentLocId ?: 0]);
$containersList = $containers->fetchAll();

// Eksport CSV
if (isset($_GET['export'])) {
    $exportData = [];
    foreach ($items as $item) {
        $exportData[] = [
            'ID' => $item['id'],
            'Nazwa' => $item['name'],
            'Ilość' => $item['quantity'],
            'Kod kreskowy' => $item['barcode'],
            'Kategoria' => $item['category_name'],
            'Kontener' => $item['container_name'],
            'Lokalizacja' => $item['location_name'],
            'Data ważności' => $item['expiry_date'],
            'Data modyfikacji' => $item['updated_at']
        ];
    }
    exportToCSV($exportData, 'przedmioty_' . date('Y-m-d') . '.csv');
}

include 'header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1><?= $lang['items'] ?? 'Przedmioty' ?></h1>
    <div class="btn-group" role="group">
        <button id="saveQuantitiesBtn" class="btn btn-success" style="display: none;">💾 <?= $lang['save_changes'] ?? 'Zapisz zmiany ilości' ?></button>
        <a href="item_form.php" class="btn btn-success"><i class="bi bi-plus-lg"></i> <?= $lang['add_item'] ?? 'Dodaj przedmiot' ?></a>
        <a href="?<?= http_build_query(array_merge($_GET, ['export' => 1])) ?>" class="btn btn-secondary"><i class="bi bi-download"></i> <?= $lang['export_csv'] ?? 'Eksportuj CSV' ?></a>
    </div>
</div>

<div id="messageArea"></div>

<!-- Formularz filtrów -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3" id="filterForm">
            <div class="col-md-3">
                <label class="form-label"><?= $lang['name'] ?? 'Nazwa' ?></label>
                <input type="text" name="name" class="form-control" placeholder="zawiera..." value="<?= h($name) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= $lang['quantity'] ?? 'Ilość' ?></label>
                <input type="number" name="quantity" class="form-control" placeholder="dokładnie" value="<?= $quantity !== null ? $quantity : '' ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label"><?= $lang['barcode'] ?? 'Kod kreskowy' ?></label>
                <div class="input-group">
                    <input type="text" name="barcode" id="barcode_filter" class="form-control" placeholder="zawiera..." value="<?= h($barcode) ?>">
                    <button type="button" class="btn btn-secondary" id="scanBarcodeFilterBtn">📷 Skanuj</button>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label"><?= $lang['category'] ?? 'Kategoria' ?></label>
                <div class="input-group">
                    <select name="category_id" class="form-select">
                        <option value=""><?= $lang['all'] ?? 'Wszystkie' ?></option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $category_id == $cat['id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="category_name_like" class="form-control" placeholder="lub wpisz nazwę" value="<?= h($category_name_like) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label"><?= $lang['container'] ?? 'Kontener' ?></label>
                <div class="input-group">
                    <select name="container_id" class="form-select">
                        <option value=""><?= $lang['all'] ?? 'Wszystkie' ?></option>
                        <?php foreach ($containersList as $con): ?>
                            <option value="<?= $con['id'] ?>" <?= $container_id == $con['id'] ? 'selected' : '' ?>><?= h($con['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="container_name_like" class="form-control" placeholder="lub wpisz nazwę" value="<?= h($container_name_like) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label"><?= $lang['expiry_date'] ?? 'Data ważności' ?></label>
                <div class="input-group">
                    <select name="expiry_date_operator" class="form-select" style="max-width: 100px;">
                        <option value=">=" <?= $expiry_date_operator === '>=' ? 'selected' : '' ?>>≥</option>
                        <option value="<" <?= $expiry_date_operator === '<' ? 'selected' : '' ?>>&lt;</option>
                        <option value="between" <?= $expiry_date_operator === 'between' ? 'selected' : '' ?>>zakres</option>
                    </select>
                    <input type="date" name="expiry_date" class="form-control" value="<?= h($expiry_date) ?>">
                    <input type="date" name="expiry_date_to" class="form-control" placeholder="do" value="<?= h($expiry_date_to) ?>" style="<?= $expiry_date_operator === 'between' ? '' : 'display:none;' ?>">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label"><?= $lang['last_modified'] ?? 'Data modyfikacji' ?></label>
                <input type="date" name="updated_date" class="form-control" value="<?= h($updated_date) ?>">
            </div>
            <div class="col-md-12">
                <button type="submit" class="btn btn-primary"><?= $lang['filter'] ?? 'Filtruj' ?></button>
                <a href="items.php" class="btn btn-secondary ms-2"><?= $lang['clear_filters'] ?? 'Wyczyść filtry' ?></a>
            </div>
            <input type="hidden" name="sort" value="<?= h($sort) ?>">
            <input type="hidden" name="dir" value="<?= h($sort_dir) ?>">
            <?php if ($filter): ?>
                <input type="hidden" name="filter" value="<?= h($filter) ?>">
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tabela na komputer -->
<div class="table-responsive">
    <table class="table table-striped table-hover">
        <thead>
            <tr>
                <th><?= $lang['photo'] ?? 'Zdjęcie' ?></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'name', 'dir' => ($sort == 'name' && $sort_dir == 'asc') ? 'desc' : 'asc'])) ?>" class="text-dark text-decoration-none"><?= $lang['name'] ?? 'Nazwa' ?> <?= ($sort == 'name') ? ($sort_dir == 'asc' ? '↑' : '↓') : '' ?></a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'quantity', 'dir' => ($sort == 'quantity' && $sort_dir == 'asc') ? 'desc' : 'asc'])) ?>" class="text-dark text-decoration-none"><?= $lang['quantity'] ?? 'Ilość' ?> <?= ($sort == 'quantity') ? ($sort_dir == 'asc' ? '↑' : '↓') : '' ?></a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'barcode', 'dir' => ($sort == 'barcode' && $sort_dir == 'asc') ? 'desc' : 'asc'])) ?>" class="text-dark text-decoration-none"><?= $lang['barcode'] ?? 'Kod kreskowy' ?> <?= ($sort == 'barcode') ? ($sort_dir == 'asc' ? '↑' : '↓') : '' ?></a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'category_name', 'dir' => ($sort == 'category_name' && $sort_dir == 'asc') ? 'desc' : 'asc'])) ?>" class="text-dark text-decoration-none"><?= $lang['category'] ?? 'Kategoria' ?> <?= ($sort == 'category_name') ? ($sort_dir == 'asc' ? '↑' : '↓') : '' ?></a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'container_name', 'dir' => ($sort == 'container_name' && $sort_dir == 'asc') ? 'desc' : 'asc'])) ?>" class="text-dark text-decoration-none"><?= $lang['container'] ?? 'Kontener' ?> <?= ($sort == 'container_name') ? ($sort_dir == 'asc' ? '↑' : '↓') : '' ?></a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'expiry_date', 'dir' => ($sort == 'expiry_date' && $sort_dir == 'asc') ? 'desc' : 'asc'])) ?>" class="text-dark text-decoration-none"><?= $lang['expiry_date'] ?? 'Data ważności' ?> <?= ($sort == 'expiry_date') ? ($sort_dir == 'asc' ? '↑' : '↓') : '' ?></a></th>
                <th><a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'updated_at', 'dir' => ($sort == 'updated_at' && $sort_dir == 'asc') ? 'desc' : 'asc'])) ?>" class="text-dark text-decoration-none"><?= $lang['last_modified'] ?? 'Ostatnia modyfikacja' ?> <?= ($sort == 'updated_at') ? ($sort_dir == 'asc' ? '↑' : '↓') : '' ?></a></th>
                <th><?= $lang['actions'] ?? 'Akcje' ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="9" class="text-center"><?= $lang['no_items'] ?? 'Brak przedmiotów.' ?> <a href="item_form.php"><?= $lang['add_item'] ?? 'Dodaj pierwszy' ?></a></td></tr>
            <?php else: foreach ($items as $item): ?>
            <tr id="row-<?= $item['id'] ?>">
                <td><?php if ($item['photo_path']): ?><img src="<?= h($item['photo_path']) ?>" alt="zdjęcie" style="width:50px;height:50px;object-fit:cover;"><?php else: ?>—<?php endif; ?></td>
                <td><a href="item_detail.php?id=<?= $item['id'] ?>"><?= h($item['name']) ?></a></td>
                <td>
                    <div class="btn-group" role="group">
                        <button class="btn btn-sm btn-outline-secondary decrement-quantity" data-id="<?= $item['id'] ?>">-</button>
                        <span class="mx-2 quantity-value" data-id="<?= $item['id'] ?>"><?= $item['quantity'] ?></span>
                        <button class="btn btn-sm btn-outline-secondary increment-quantity" data-id="<?= $item['id'] ?>">+</button>
                    </div>
                </td>
                <td><?= h($item['barcode'] ?: '—') ?></td>
                <td><?= h($item['category_name'] ?: '—') ?></td>
                <td><?= h($item['container_name'] ?: '—') ?></td>
                <td><?= $item['expiry_date'] ? date('Y-m-d', strtotime($item['expiry_date'])) : '—' ?></td>
                <td><?= date('Y-m-d H:i', strtotime($item['updated_at'])) ?></td>
                <td>
                    <a href="item_form.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-primary"><?= $lang['edit'] ?? 'Edytuj' ?></a>
                    <a href="delete_item.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-danger ms-1" onclick="return confirm('<?= $lang['confirm_delete'] ?? 'Usunąć przedmiot?' ?>')"><?= $lang['delete'] ?? 'Usuń' ?></a>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal skanera dla filtra -->
<div class="modal fade" id="scannerModalFilter" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Skanuj kod kreskowy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="readerFilter" style="width:100%;"></div>
                <div class="mt-2 text-center">
                    <button type="button" id="stopScannerFilterBtn" class="btn btn-danger btn-sm">Zatrzymaj</button>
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
    // Zakres daty
    const operatorSelect = document.querySelector('select[name="expiry_date_operator"]');
    const expiryDateTo = document.querySelector('input[name="expiry_date_to"]');
    if (operatorSelect && expiryDateTo) {
        function toggleExpiryDateTo() {
            expiryDateTo.style.display = operatorSelect.value === 'between' ? 'inline-block' : 'none';
        }
        operatorSelect.addEventListener('change', toggleExpiryDateTo);
        toggleExpiryDateTo();
    }

    // Skaner w filtrze
    let html5QrCodeFilter = null;
    const modalFilter = document.getElementById('scannerModalFilter');
    const barcodeInput = document.getElementById('barcode_filter');

    function startScannerFilter() {
        if (html5QrCodeFilter) {
            html5QrCodeFilter.stop().catch(console.warn);
        }
        html5QrCodeFilter = new Html5Qrcode("readerFilter");
        const config = { fps: 10, qrbox: { width: 250, height: 250 } };
        html5QrCodeFilter.start({ facingMode: "environment" }, config, (decodedText) => {
            barcodeInput.value = decodedText;
            stopScannerFilter();
            const modal = bootstrap.Modal.getInstance(modalFilter);
            if (modal) modal.hide();
        }).catch(err => {
            console.error(err);
            alert('Nie można uruchomić kamery: ' + err);
            const modal = bootstrap.Modal.getInstance(modalFilter);
            if (modal) modal.hide();
        });
    }

    function stopScannerFilter() {
        if (html5QrCodeFilter) {
            html5QrCodeFilter.stop().catch(console.warn);
            html5QrCodeFilter = null;
        }
    }

    document.getElementById('scanBarcodeFilterBtn')?.addEventListener('click', function() {
        const modal = new bootstrap.Modal(modalFilter);
        modal.show();
    });
    modalFilter.addEventListener('shown.bs.modal', startScannerFilter);
    modalFilter.addEventListener('hidden.bs.modal', stopScannerFilter);
    document.getElementById('stopScannerFilterBtn')?.addEventListener('click', function() {
        stopScannerFilter();
        const modal = bootstrap.Modal.getInstance(modalFilter);
        if (modal) modal.hide();
    });

    // Zmiana ilości
    let pendingQuantities = {};
    let hasUnsavedChanges = false;

    function updateSaveButton() {
        const btn = document.getElementById('saveQuantitiesBtn');
        if (Object.keys(pendingQuantities).length > 0) {
            btn.style.display = 'inline-block';
            hasUnsavedChanges = true;
        } else {
            btn.style.display = 'none';
            hasUnsavedChanges = false;
        }
    }

    function updateQuantity(itemId, delta) {
        const spans = document.querySelectorAll(`.quantity-value[data-id="${itemId}"]`);
        let current = 0;
        spans.forEach(span => {
            let val = parseInt(span.innerText, 10);
            if (!isNaN(val)) current = val;
        });
        let newValue = current + delta;
        if (newValue < 0) newValue = 0;
        spans.forEach(span => { span.innerText = newValue; });
        pendingQuantities[itemId] = newValue;
        updateSaveButton();
    }

    document.querySelectorAll('.increment-quantity, .decrement-quantity').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const itemId = parseInt(this.getAttribute('data-id'));
            const delta = this.classList.contains('increment-quantity') ? 1 : -1;
            updateQuantity(itemId, delta);
        });
    });

    document.getElementById('saveQuantitiesBtn')?.addEventListener('click', function() {
        if (Object.keys(pendingQuantities).length === 0) return;
        fetch('save_quantities.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(pendingQuantities)
        })
        .then(response => response.json())
        .then(data => {
            const msgDiv = document.getElementById('messageArea');
            if (data.success) {
                let html = '<div class="alert alert-success alert-dismissible fade show">Zmieniono ilość:<br>';
                for (const [id, ch] of Object.entries(data.changes)) {
                    html += `- ID ${id}: ${ch.old} → ${ch.new}<br>`;
                }
                html += '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
                msgDiv.innerHTML = html;
                pendingQuantities = {};
                updateSaveButton();
            } else {
                let html = '<div class="alert alert-danger alert-dismissible fade show">Błąd:<br>';
                if (data.errors) data.errors.forEach(e => html += `- ${e}<br>`);
                else html += data.error || 'Nieznany błąd';
                html += '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
                msgDiv.innerHTML = html;
            }
        })
        .catch(err => {
            console.error(err);
            document.getElementById('messageArea').innerHTML = '<div class="alert alert-danger">Błąd sieciowy. Spróbuj ponownie.</div>';
        });
    });

    window.addEventListener('beforeunload', function(e) {
        if (hasUnsavedChanges) {
            e.preventDefault();
            e.returnValue = 'Masz niezapisane zmiany ilości. Opuścić stronę?';
            return e.returnValue;
        }
    });

    function interceptNavigation(event) {
        if (!hasUnsavedChanges) return true;
        const target = event.currentTarget;
        const href = target.getAttribute('href');
        if (href && href !== '#' && !target.classList.contains('no-confirm')) {
            if (!confirm('Masz niezapisane zmiany. Kontynuować?')) {
                event.preventDefault();
                return false;
            } else {
                hasUnsavedChanges = false;
            }
        }
        return true;
    }
    document.querySelectorAll('a:not(.no-confirm)').forEach(link => {
        link.addEventListener('click', interceptNavigation);
    });

    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            if (hasUnsavedChanges && !confirm('Masz niezapisane zmiany. Kontynuować?')) {
                e.preventDefault();
            } else {
                hasUnsavedChanges = false;
            }
        });
    }
});
</script>

<?php include 'footer.php'; ?>