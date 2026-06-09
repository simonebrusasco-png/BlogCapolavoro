<?php
// API/LikeHandler.php - Gestisce i like agli articoli
// Risponde alle chiamate AJAX del browser con JSON

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../CONFIG/Database.php';

header('Content-Type: application/json');

// Solo gli utenti loggati possono mettere like
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['successo' => false, 'messaggio' => 'Devi essere loggato per mettere like']);
    exit();
}

$id_utente  = $_SESSION['user_id'];
$id_articolo = intval($_POST['id_articolo'] ?? 0);
$azione      = $_POST['azione'] ?? '';

// Controllo che l'ID articolo sia valido
if ($id_articolo <= 0) {
    echo json_encode(['successo' => false, 'messaggio' => 'ID articolo non valido']);
    exit();
}

$connessione = ottieni_connessione();

if ($azione === 'aggiungi_like') {
    // Inserisco il like: se già esiste, IGNORE evita l'errore (grazie a UNIQUE KEY)
    $stmt = $connessione->prepare("INSERT IGNORE INTO likes_articoli (utente_id, articolo_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $id_utente, $id_articolo);
    $stmt->execute();

    // Ricalcolo il contatore likes contando le righe reali nella tabella
    $connessione->query("UPDATE articoli SET likes = (SELECT COUNT(*) FROM likes_articoli WHERE articolo_id = $id_articolo) WHERE id = $id_articolo");

} elseif ($azione === 'rimuovi_like') {
    // Cancello il like
    $stmt = $connessione->prepare("DELETE FROM likes_articoli WHERE utente_id = ? AND articolo_id = ?");
    $stmt->bind_param("ii", $id_utente, $id_articolo);
    $stmt->execute();

    // Ricalcolo il contatore
    $connessione->query("UPDATE articoli SET likes = (SELECT COUNT(*) FROM likes_articoli WHERE articolo_id = $id_articolo) WHERE id = $id_articolo");
} else {
    echo json_encode(['successo' => false, 'messaggio' => 'Azione non valida']);
    $connessione->close();
    exit();
}

// Leggo il numero aggiornato di likes
$risultato = $connessione->query("SELECT likes FROM articoli WHERE id = $id_articolo");
$likes     = $risultato->fetch_assoc()['likes'] ?? 0;

echo json_encode(['successo' => true, 'likes' => $likes]);
$connessione->close();
?>
