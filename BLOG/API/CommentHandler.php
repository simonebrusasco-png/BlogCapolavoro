<?php
// API/CommentHandler.php - Gestione commenti tramite API

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../CONFIG/Database.php';

header('Content-Type: application/json');

$connessione = ottieni_connessione();
$azione      = $_POST['azione'] ?? '';

// Approva commento (solo admin)
if ($azione === 'approva_commento') {
    if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
        echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
        exit();
    }
    $id_commento = intval($_POST['id_commento'] ?? 0);
    $stmt = $connessione->prepare("UPDATE commenti SET is_approvato = TRUE WHERE id = ?");
    $stmt->bind_param("i", $id_commento);
    if ($stmt->execute()) {
        echo json_encode(['successo' => true]);
    } else {
        echo json_encode(['successo' => false, 'messaggio' => 'Errore durante l\'approvazione']);
    }
    $connessione->close();
    exit();
}

if ($azione === 'aggiungi_commento') {
    // Solo gli utenti loggati possono commentare
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['successo' => false, 'messaggio' => 'Non autenticato']);
        exit();
    }

    $id_articolo = intval($_POST['id_articolo'] ?? 0);
    $testo       = trim($_POST['commento']       ?? '');
    $id_utente   = $_SESSION['user_id'];

    // Valido che il commento non sia vuoto
    if (empty($testo)) {
        echo json_encode(['successo' => false, 'messaggio' => 'Il commento non può essere vuoto']);
        exit();
    }

    // Inserisco il commento nel database con prepared statement
    $stmt = $connessione->prepare("INSERT INTO commenti (articolo_id, autore_id, commento) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $id_articolo, $id_utente, $testo);

    if ($stmt->execute()) {
        $id_commento = $connessione->insert_id;

        // Leggo i dati dell'utente per restituirli al browser (per aggiornare la UI senza ricaricare)
        $leggi_utente = $connessione->prepare("SELECT username, foto_profilo FROM utenti WHERE id = ?");
        $leggi_utente->bind_param("i", $id_utente);
        $leggi_utente->execute();
        $dati_utente = $leggi_utente->get_result()->fetch_assoc();

        echo json_encode([
            'successo' => true,
            'commento' => [
                'id'           => $id_commento,
                'commento'     => htmlspecialchars($testo), // Proteggo da XSS
                'username'     => $dati_utente['username'],
                'foto_profilo' => $dati_utente['foto_profilo']
            ]
        ]);
    } else {
        echo json_encode(['successo' => false, 'messaggio' => 'Errore durante l\'invio del commento']);
    }

} elseif ($azione === 'elimina_commento') {
    // Solo l'autore del commento o un admin può eliminarlo
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['successo' => false, 'messaggio' => 'Non autenticato']);
        exit();
    }

    $id_commento = intval($_POST['id_commento'] ?? 0);
    $id_utente   = $_SESSION['user_id'];
    $ruolo       = $_SESSION['user_role'] ?? '';

    // Verifico chi è l'autore del commento prima di eliminarlo
    $controlla = $connessione->prepare("SELECT autore_id FROM commenti WHERE id = ?");
    $controlla->bind_param("i", $id_commento);
    $controlla->execute();
    $riga = $controlla->get_result()->fetch_assoc();

    // Se il commento non esiste o l'utente non ha i permessi, blocco
    if (!$riga || ($ruolo != 'admin' && $riga['autore_id'] != $id_utente)) {
        echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
        exit();
    }

    $stmt = $connessione->prepare("DELETE FROM commenti WHERE id = ?");
    $stmt->bind_param("i", $id_commento);

    if ($stmt->execute()) {
        echo json_encode(['successo' => true]);
    } else {
        echo json_encode(['successo' => false, 'messaggio' => 'Errore durante l\'eliminazione']);
    }
}

$connessione->close();
?>
