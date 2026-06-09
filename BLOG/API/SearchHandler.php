<?php
// API/SearchHandler.php - Gestione ricerche con suggerimenti automatici

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../CONFIG/Database.php';

$azione = $_GET['azione'] ?? $_POST['azione'] ?? '';

switch ($azione) {

    // Suggerimenti in tempo reale (autocomplete) mentre l'utente digita
    case 'suggerimenti':
    case 'autocomplete':
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) {
            echo json_encode(['successo' => true, 'suggerimenti' => [], 'results' => []]);
            exit();
        }

        $connessione = ottieni_connessione();
        // Uso LIKE con % per cercare la sottostringa all'interno del titolo
        $like = '%' . $connessione->real_escape_string($q) . '%';
        $suggerimenti = [];

        // Suggerimenti da titoli degli articoli
        $stmt = $connessione->prepare(
            "SELECT titolo as testo, 'articolo' as tipo, id
             FROM articoli
             WHERE titolo LIKE ? AND is_approvato = TRUE
             ORDER BY likes DESC
             LIMIT 5"
        );
        $stmt->bind_param("s", $like);
        $stmt->execute();
        $righe = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($righe as $r) {
            $suggerimenti[] = ['text' => $r['testo'], 'type' => 'articolo', 'id' => $r['id']];
        }

        // Suggerimenti da categorie
        $stmt2 = $connessione->prepare(
            "SELECT DISTINCT categoria as testo, 'categoria' as tipo
             FROM articoli
             WHERE categoria LIKE ? AND is_approvato = TRUE
             LIMIT 3"
        );
        $stmt2->bind_param("s", $like);
        $stmt2->execute();
        $righe2 = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($righe2 as $r) {
            $suggerimenti[] = ['text' => $r['testo'], 'type' => 'categoria'];
        }

        $connessione->close();
        // Restituisco sia 'suggerimenti' che 'results' per compatibilità col JS
        echo json_encode(['successo' => true, 'suggerimenti' => $suggerimenti, 'results' => $suggerimenti, 'success' => true]);
        break;

    // Restituisce le ricerche più popolari degli ultimi 7 giorni
    case 'popolari':
        $connessione = ottieni_connessione();
        $risultato = $connessione->query(
            "SELECT query, COUNT(*) as conteggio
             FROM log_ricerche
             WHERE data_ricerca > DATE_SUB(NOW(), INTERVAL 7 DAY)
             GROUP BY query
             ORDER BY conteggio DESC
             LIMIT 8"
        );
        $popolari = $risultato ? $risultato->fetch_all(MYSQLI_ASSOC) : [];
        $connessione->close();
        echo json_encode(['successo' => true, 'popolari' => $popolari]);
        break;

    // Salva una ricerca nel log (per statistiche)
    case 'registra':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['successo' => false, 'messaggio' => 'Metodo non consentito']);
            exit();
        }
        $q = trim($_POST['q'] ?? '');
        if (empty($q) || strlen($q) > 200) {
            echo json_encode(['successo' => false]);
            exit();
        }

        $connessione = ottieni_connessione();
        $id_utente   = $_SESSION['user_id'] ?? null;
        $ip          = $_SERVER['REMOTE_ADDR'];

        // Inserisco il log della ricerca per le statistiche future
        $stmt = $connessione->prepare("INSERT INTO log_ricerche (query, utente_id, indirizzo_ip) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $q, $id_utente, $ip);
        $stmt->execute();
        $connessione->close();
        echo json_encode(['successo' => true]);
        break;

    // Compatibilità col vecchio nome 'get_suggestions'
    case 'get_suggestions':
        $connessione = ottieni_connessione();
        $suggerimenti = [];
        $risultato = $connessione->query(
            "SELECT DISTINCT titolo as text, 'titolo' as type FROM articoli WHERE is_approvato = TRUE ORDER BY likes DESC LIMIT 20"
        );
        while ($riga = $risultato->fetch_assoc()) {
            $suggerimenti[] = $riga;
        }
        $cat = $connessione->query("SELECT DISTINCT categoria as text, 'categoria' as type FROM articoli WHERE is_approvato = TRUE");
        while ($riga = $cat->fetch_assoc()) {
            $suggerimenti[] = $riga;
        }
        $connessione->close();
        echo json_encode(['success' => true, 'suggestions' => $suggerimenti]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['successo' => false, 'messaggio' => 'Azione non riconosciuta']);
        break;
}
?>
