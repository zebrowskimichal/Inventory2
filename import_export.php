<?php
require_once 'config.php';
require_once 'functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    $handle = fopen($file, 'r');
    $headers = fgetcsv($handle);
    $required = ['name', 'quantity', 'barcode', 'expiry_date', 'category', 'container'];
    // ... walidacja i wstawianie do bazy
    redirectWithMessage('items.php', 'Import zakończony.');
}
include 'header.php';
?>
<div class="card">
    <div class="card-header">Import przedmiotów z CSV</div>
    <div class="card-body">
        <p><a href="sample.csv" class="btn btn-secondary">Pobierz wzór CSV</a></p>
        <form method="post" enctype="multipart/form-data">
            <input type="file" name="csv_file" class="form-control mb-2" accept=".csv" required>
            <button type="submit" class="btn btn-primary">Importuj</button>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>