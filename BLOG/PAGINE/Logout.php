<?php
// Logout.php - Distrugge la sessione e reindirizza alla home

// Avvio la sessione per poterla distruggere
session_start();

// session_unset() elimina tutte le variabili di sessione
session_unset();

// session_destroy() distrugge il file di sessione sul server
session_destroy();

// Reindirizzo alla home
header('Location: index.php');
exit();
?>
