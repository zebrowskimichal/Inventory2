<?php
session_start();
$_SESSION['logout_message'] = "Zostałeś pomyślnie wylogowany.";
session_destroy();
header('Location: login.php');
exit;