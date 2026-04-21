<?php
require_once 'config.php';
require_once 'functions.php';
include 'header.php';
?>

<h1>Pomoc</h1>
<p>Instrukcja obsługi aplikacji do inwentaryzacji domowej.</p>
<h3>Podstawowe funkcje</h3>
<ul>
    <li>Wybór lokalizacji (domu) z rozwijanego menu w nagłówku – dane są filtrowane względem wybranej lokalizacji.</li>
    <li>Dodawanie, edycja i usuwanie przedmiotów, kategorii, kontenerów.</li>
    <li>Eksport i import danych przez pliki CSV.</li>
    <li>Powiadomienia o zbliżającej się dacie ważności (liczba dni konfigurowalna w ustawieniach).</li>
    <li>Zmiana języka i motywu kolorystycznego w ustawieniach.</li>
</ul>

<?php include 'footer.php'; ?>