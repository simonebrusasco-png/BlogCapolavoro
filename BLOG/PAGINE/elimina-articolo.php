<?php
// elimina-articolo.php — handler che gestisce tutta la logica di eliminazione.

if (session_status() === PHP_SESSION_NONE) session_start();

// Solo l'admin può eliminare articoli
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: Articoli.php');
    exit();
}

$id_articolo = intval($_POST['id_articolo'] ?? 0);


$referer = $_SERVER['HTTP_REFERER'] ?? '';
if (strpos($referer, 'gestione-articoli') !== false) {
    $back = 'admin/gestione-articoli.php';
} else {
    $back = 'Articoli.php';
}

if ($id_articolo <= 0) {
    header('Location: ' . $back . '?deleted=invalid');
    exit();
}

require_once __DIR__ . '/../CONFIG/Database.php';
$connessione = ottieni_connessione();
if (!$connessione) {
    header('Location: ' . $back . '?deleted=dberror');
    exit();
}

$stmt = $connessione->prepare("SELECT autore_id FROM articoli WHERE id = ?");
$stmt->bind_param("i", $id_articolo);
$stmt->execute();
$risultato = $stmt->get_result();

if ($risultato->num_rows === 0) {
    $connessione->close();
    header('Location: ' . $back . '?deleted=notfound');
    exit();
}

// Solo l'admin arriva qui, procedo direttamente con l'eliminazione
$risultato->free();

// Delete — commenti and likes_articoli cascade automatically via FK
$del = $connessione->prepare("DELETE FROM articoli WHERE id = ?");
$del->bind_param("i", $id_articolo);
$del->execute();

$ok = $del->affected_rows > 0;
$connessione->close();

header('Location: ' . $back . '?deleted=' . ($ok ? 'ok' : 'failed'));
exit();
?>
