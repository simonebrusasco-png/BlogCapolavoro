<?php
// API/ArticleHandler.php - Gestione articoli tramite API
// Questo file risponde a chiamate AJAX e restituisce JSON

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../CONFIG/Database.php';

header('Content-Type: application/json');

$connessione = ottieni_connessione();

// Leggo l'azione richiesta
$azione = $_GET['azione'] ?? $_POST['azione'] ?? '';

// Valori ENUM ammessi: li uso per validare l'input dell'utente
$categorie_ammesse = ['Serie A', 'Serie B', 'Premier League', 'La Liga', 'Bundesliga', 'Ligue 1', 'Champions League', 'Europa League', 'Nazionale'];
$paesi_ammessi     = ['Italia', 'Inghilterra', 'Spagna', 'Germania', 'Francia', 'Europa', 'Mondiale'];

switch ($azione) {

    // Restituisce un singolo articolo tramite il suo ID
    case 'leggi_articolo':
        if (!isset($_GET['id'])) {
            echo json_encode(['successo' => false, 'messaggio' => 'ID articolo mancante']);
            exit();
        }

        $id_articolo = intval($_GET['id']);
        // Uso JOIN per prendere username e foto profilo dell'autore
        $stmt = $connessione->prepare(
            "SELECT a.*, u.username, u.foto_profilo
             FROM articoli a
             JOIN utenti u ON a.autore_id = u.id
             WHERE a.id = ? AND a.is_approvato = TRUE"
        );
        $stmt->bind_param("i", $id_articolo);
        $stmt->execute();
        $risultato = $stmt->get_result();

        if ($risultato->num_rows === 0) {
            echo json_encode(['successo' => false, 'messaggio' => 'Articolo non trovato']);
        } else {
            $articolo = $risultato->fetch_assoc();
            $articolo['data_pubblicazione'] = date('d/m/Y H:i', strtotime($articolo['data_pubblicazione']));
            // Uso htmlspecialchars per evitare XSS quando il dato viene inserito nel DOM
            $articolo['titolo']   = htmlspecialchars($articolo['titolo'],   ENT_QUOTES, 'UTF-8');
            $articolo['username'] = htmlspecialchars($articolo['username'], ENT_QUOTES, 'UTF-8');
            echo json_encode(['successo' => true, 'articolo' => $articolo]);
        }
        break;

    // Restituisce gli ultimi N articoli approvati
    case 'ultimi_articoli':
        $limite = intval($_GET['limite'] ?? 6);
        if ($limite < 1 || $limite > 50) $limite = 6;

        $stmt = $connessione->prepare(
            "SELECT a.*, u.username, u.foto_profilo
             FROM articoli a
             JOIN utenti u ON a.autore_id = u.id
             WHERE a.is_approvato = TRUE
             ORDER BY a.data_pubblicazione DESC
             LIMIT ?"
        );
        $stmt->bind_param("i", $limite);
        $stmt->execute();
        $risultato = $stmt->get_result();

        $articoli = [];
        // Leggo riga per riga con fetch_assoc() in un ciclo while
        while ($riga = $risultato->fetch_assoc()) {
            $riga['data_pubblicazione'] = date('d/m/Y', strtotime($riga['data_pubblicazione']));
            $articoli[] = $riga;
        }

        echo json_encode(['successo' => true, 'articoli' => $articoli]);
        break;

    // Elimina un articolo (solo il proprietario o un admin)
    case 'elimina_articolo':
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autenticato']);
            exit();
        }

        $id_articolo = intval($_POST['id_articolo'] ?? 0);
        if ($id_articolo <= 0) {
            echo json_encode(['successo' => false, 'messaggio' => 'ID articolo non valido']);
            exit();
        }

        // Verifico la proprietà dell'articolo prima di eliminarlo
        $controlla = $connessione->prepare("SELECT autore_id FROM articoli WHERE id = ?");
        $controlla->bind_param("i", $id_articolo);
        $controlla->execute();
        $riga_articolo = $controlla->get_result()->fetch_assoc();

        if (!$riga_articolo) {
            echo json_encode(['successo' => false, 'messaggio' => 'Articolo non trovato']);
            exit();
        }

        $e_admin        = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
        $e_proprietario = (intval($riga_articolo['autore_id']) === intval($_SESSION['user_id']));

        if (!$e_admin && !$e_proprietario) {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
            exit();
        }

        // Uso begin_transaction per eliminare tutto in modo sicuro
        // Se una query fallisce, rollback() annulla tutte le modifiche
        $connessione->begin_transaction();
        try {
            $s1 = $connessione->prepare("DELETE FROM likes_articoli WHERE articolo_id = ?");
            $s1->bind_param("i", $id_articolo); $s1->execute();

            $s2 = $connessione->prepare("DELETE FROM commenti WHERE articolo_id = ?");
            $s2->bind_param("i", $id_articolo); $s2->execute();

            $s3 = $connessione->prepare("DELETE FROM articoli WHERE id = ?");
            $s3->bind_param("i", $id_articolo); $s3->execute();

            $connessione->commit();
            echo json_encode(['successo' => true, 'messaggio' => 'Articolo eliminato']);
        } catch (Exception $e) {
            $connessione->rollback();
            echo json_encode(['successo' => false, 'messaggio' => 'Errore durante l\'eliminazione']);
        }
        break;

    // Aggiorna i dati di un articolo (solo admin)
    case 'aggiorna_articolo':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
            exit();
        }

        $id_articolo = intval($_POST['id_articolo'] ?? 0);
        $titolo      = trim($_POST['titolo']      ?? '');
        $contenuto   = trim($_POST['contenuto']   ?? '');
        $anteprima   = trim($_POST['anteprima']   ?? '');
        $categoria   = $_POST['categoria']         ?? '';
        $paese       = $_POST['paese']             ?? '';

        if (empty($titolo) || empty($contenuto) || empty($anteprima)) {
            echo json_encode(['successo' => false, 'messaggio' => 'Tutti i campi sono obbligatori']);
            exit();
        }

        // Valido che categoria e paese siano valori ammessi
        if (!in_array($categoria, $categorie_ammesse)) {
            echo json_encode(['successo' => false, 'messaggio' => 'Categoria non valida']);
            exit();
        }
        if (!in_array($paese, $paesi_ammessi)) {
            echo json_encode(['successo' => false, 'messaggio' => 'Paese non valido']);
            exit();
        }

        $stmt = $connessione->prepare("UPDATE articoli SET titolo = ?, contenuto = ?, anteprima = ?, categoria = ?, paese = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $titolo, $contenuto, $anteprima, $categoria, $paese, $id_articolo);

        if ($stmt->execute()) {
            echo json_encode(['successo' => true, 'messaggio' => 'Articolo aggiornato']);
        } else {
            echo json_encode(['successo' => false, 'messaggio' => 'Errore durante l\'aggiornamento']);
        }
        break;

    // Approva o disapprova un articolo (solo admin)
    case 'cambia_approvazione':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
            exit();
        }

        $id_articolo  = intval($_POST['id_articolo']  ?? 0);
        $is_approvato = intval($_POST['is_approvato'] ?? 0);

        $stmt = $connessione->prepare("UPDATE articoli SET is_approvato = ? WHERE id = ?");
        $stmt->bind_param("ii", $is_approvato, $id_articolo);

        if ($stmt->execute()) {
            $stato = $is_approvato ? 'approvato' : 'disapprovato';
            echo json_encode(['successo' => true, 'messaggio' => "Articolo $stato"]);
        } else {
            echo json_encode(['successo' => false, 'messaggio' => 'Errore durante l\'operazione']);
        }
        break;

    default:
        echo json_encode(['successo' => false, 'messaggio' => 'Azione non valida']);
        break;
}

$connessione->close();
?>
