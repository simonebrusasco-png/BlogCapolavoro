<?php
// API/UserHandler.php - Gestione utenti via API
// Questo file risponde a chiamate AJAX e restituisce JSON

// Avvio la sessione e includo la connessione
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../CONFIG/Database.php';

// Imposto l'header per dire al browser che rispondo in JSON
header('Content-Type: application/json');

$connessione = ottieni_connessione();

// Leggo l'azione richiesta: può arrivare sia da GET che da POST
$azione = $_GET['azione'] ?? $_POST['azione'] ?? '';

// Uso switch per gestire le diverse azioni
switch ($azione) {

    // Controlla se uno username è disponibile (usato in tempo reale nel form registrazione)
    case 'controlla_username':
        $username = $_GET['username'] ?? '';
        $stmt = $connessione->prepare("SELECT id FROM utenti WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $risultato = $stmt->get_result();
        echo json_encode(['disponibile' => $risultato->num_rows === 0]);
        break;

    // Controlla se una email è disponibile
    case 'controlla_email':
        $email = $_GET['email'] ?? '';
        $stmt = $connessione->prepare("SELECT id FROM utenti WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $risultato = $stmt->get_result();
        echo json_encode(['disponibile' => $risultato->num_rows === 0]);
        break;

    // Aggiorna i dati del profilo dell'utente loggato
    case 'aggiorna_profilo':
        // Solo gli utenti loggati possono aggiornare il profilo
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autenticato']);
            exit();
        }

        $id_utente = $_SESSION['user_id'];
        $nome      = trim($_POST['nome']     ?? '');
        $cognome   = trim($_POST['cognome']  ?? '');
        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email']    ?? '');

        // Valido i campi lato server
        if (empty($nome) || empty($cognome) || empty($username) || empty($email)) {
            echo json_encode(['successo' => false, 'messaggio' => 'Tutti i campi sono obbligatori']);
            exit();
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['successo' => false, 'messaggio' => 'Formato email non valido']);
            exit();
        }

        // Verifico che username non sia già usato da un altro utente
        $ck_us = $connessione->prepare("SELECT id FROM utenti WHERE username = ? AND id != ?");
        $ck_us->bind_param("si", $username, $id_utente);
        $ck_us->execute();
        if ($ck_us->get_result()->num_rows > 0) {
            echo json_encode(['successo' => false, 'messaggio' => 'Username già in uso']);
            exit();
        }

        // Verifico che email non sia già usata
        $ck_em = $connessione->prepare("SELECT id FROM utenti WHERE email = ? AND id != ?");
        $ck_em->bind_param("si", $email, $id_utente);
        $ck_em->execute();
        if ($ck_em->get_result()->num_rows > 0) {
            echo json_encode(['successo' => false, 'messaggio' => 'Email già in uso']);
            exit();
        }

        // Aggiorno i dati nel database
        $stmt = $connessione->prepare("UPDATE utenti SET nome = ?, cognome = ?, username = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $nome, $cognome, $username, $email, $id_utente);

        if ($stmt->execute()) {
            // Aggiorno anche i dati in sessione
            $_SESSION['username'] = $username;
            $_SESSION['email']    = $email;
            $_SESSION['nome']     = $nome;
            $_SESSION['cognome']  = $cognome;
            echo json_encode(['successo' => true, 'messaggio' => 'Profilo aggiornato']);
        } else {
            echo json_encode(['successo' => false, 'messaggio' => 'Errore durante l\'aggiornamento']);
        }
        break;

    // Cambia la password dell'utente loggato
    case 'cambia_password':
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autenticato']);
            exit();
        }

        $id_utente      = $_SESSION['user_id'];
        $pass_corrente  = $_POST['password_corrente']  ?? '';
        $nuova_pass     = $_POST['nuova_password']      ?? '';
        $conferma_pass  = $_POST['conferma_password']   ?? '';

        if (empty($pass_corrente) || empty($nuova_pass) || empty($conferma_pass)) {
            echo json_encode(['successo' => false, 'messaggio' => 'Tutti i campi sono obbligatori']);
            exit();
        }
        if ($nuova_pass !== $conferma_pass) {
            echo json_encode(['successo' => false, 'messaggio' => 'Le password non coincidono']);
            exit();
        }
        if (strlen($nuova_pass) < 8) {
            echo json_encode(['successo' => false, 'messaggio' => 'La password deve essere di almeno 8 caratteri']);
            exit();
        }

        // Leggo l'hash della password attuale dal database
        $stmt = $connessione->prepare("SELECT password_hash FROM utenti WHERE id = ?");
        $stmt->bind_param("i", $id_utente);
        $stmt->execute();
        $risultato = $stmt->get_result();

        if ($risultato->num_rows === 0) {
            echo json_encode(['successo' => false, 'messaggio' => 'Utente non trovato']);
            exit();
        }

        $utente = $risultato->fetch_assoc();

        // Verifico che la password corrente sia giusta
        if (!password_verify($pass_corrente, $utente['password_hash'])) {
            echo json_encode(['successo' => false, 'messaggio' => 'Password corrente errata']);
            exit();
        }

        // Creo il nuovo hash e lo salvo
        $nuovo_hash = password_hash($nuova_pass, PASSWORD_DEFAULT);
        $upd = $connessione->prepare("UPDATE utenti SET password_hash = ? WHERE id = ?");
        $upd->bind_param("si", $nuovo_hash, $id_utente);

        if ($upd->execute()) {
            echo json_encode(['successo' => true, 'messaggio' => 'Password cambiata con successo']);
        } else {
            echo json_encode(['successo' => false, 'messaggio' => 'Errore durante l\'aggiornamento']);
        }
        break;

    // Aggiorna l'avatar (foto profilo) dell'utente
    case 'aggiorna_avatar':
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autenticato']);
            exit();
        }

        $id_utente = $_SESSION['user_id'];

        // Controllo che il file sia stato caricato senza errori
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] != 0) {
            echo json_encode(['successo' => false, 'messaggio' => 'Nessun file caricato']);
            exit();
        }

        // Valido la dimensione massima (5MB) lato server
        if ($_FILES['avatar']['size'] > 5 * 1024 * 1024) {
            echo json_encode(['successo' => false, 'messaggio' => 'Il file non deve superare 5MB']);
            exit();
        }

        // Valido l'estensione del file
        $estensioni_ok = ['jpg', 'jpeg', 'png', 'gif'];
        $nome_file     = $_FILES['avatar']['name'];
        $estensione    = strtolower(pathinfo($nome_file, PATHINFO_EXTENSION));

        if (!in_array($estensione, $estensioni_ok)) {
            echo json_encode(['successo' => false, 'messaggio' => 'Formato non supportato. Usa JPG, PNG o GIF']);
            exit();
        }

        // Valido il tipo MIME reale del file (non mi fido solo dell'estensione)
        $finfo     = finfo_open(FILEINFO_MIME_TYPE);
        $tipo_mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
        finfo_close($finfo);
        $mime_ok = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($tipo_mime, $mime_ok)) {
            echo json_encode(['successo' => false, 'messaggio' => 'Tipo di file non valido']);
            exit();
        }

        // Creo un nome univoco per il file usando l'ID utente e il timestamp
        $nuovo_nome = 'avatar_' . $id_utente . '_' . time() . '.' . $estensione;
        $percorso   = __DIR__ . '/../IMG/' . $nuovo_nome;

        // Sposto il file dalla cartella temporanea alla cartella IMG
        // move_uploaded_file è più sicuro di rename per i file caricati
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $percorso)) {
            $stmt = $connessione->prepare("UPDATE utenti SET foto_profilo = ? WHERE id = ?");
            $stmt->bind_param("si", $nuovo_nome, $id_utente);

            if ($stmt->execute()) {
                $_SESSION['foto_profilo'] = $nuovo_nome;

                // Cancello il vecchio avatar se non è quello di default
                // basename() rimuove eventuali path traversal (../../../etc/passwd)
                $vecchio_avatar = basename($_POST['vecchio_avatar'] ?? '');
                if ($vecchio_avatar && $vecchio_avatar != 'default-avatar.jpg') {
                    $vecchio_percorso = __DIR__ . '/../IMG/' . $vecchio_avatar;
                    if (file_exists($vecchio_percorso)) unlink($vecchio_percorso);
                }

                echo json_encode(['successo' => true, 'messaggio' => 'Avatar aggiornato', 'avatar' => $nuovo_nome]);
            } else {
                echo json_encode(['successo' => false, 'messaggio' => 'Errore database']);
            }
        } else {
            echo json_encode(['successo' => false, 'messaggio' => 'Errore durante l\'upload']);
        }
        break;

    // Banna un utente (solo admin)
    case 'banna_utente':
    case 'ban_user':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
            exit();
        }

        $id_target = intval($_POST['id_utente'] ?? $_POST['user_id'] ?? 0);

        // Non posso bannare me stesso
        if ($id_target === $_SESSION['user_id']) {
            echo json_encode(['successo' => false, 'messaggio' => 'Non puoi bannare te stesso']);
            exit();
        }

        // Rilevo il nome reale della colonna ban prima di aggiornare
        $_d = $connessione->query("SHOW COLUMNS FROM utenti LIKE 'is_banned'");
        $_colB = ($_d && $_d->num_rows > 0) ? 'is_banned' : 'is_bannato';
        $stmt = $connessione->prepare("UPDATE utenti SET " . $_colB . " = TRUE WHERE id = ?");
        $stmt->bind_param("i", $id_target);
        $ok = $stmt->execute();
        echo json_encode(['successo' => $ok, 'success' => $ok, 'messaggio' => $ok ? 'Utente bannato' : 'Errore']);
        break;

    // Sbanna un utente (solo admin)
    case 'unban_user':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
            exit();
        }
        $id_target = intval($_POST['user_id'] ?? 0);
        $_d = $connessione->query("SHOW COLUMNS FROM utenti LIKE 'is_banned'");
        $_colB = ($_d && $_d->num_rows > 0) ? 'is_banned' : 'is_bannato';
        $stmt = $connessione->prepare("UPDATE utenti SET " . $_colB . " = FALSE WHERE id = ?");
        $stmt->bind_param("i", $id_target);
        $ok = $stmt->execute();
        echo json_encode(['successo' => $ok, 'success' => $ok, 'messaggio' => $ok ? 'Utente sbannato' : 'Errore']);
        break;

    // Elimina un utente (solo admin)
    case 'delete_user':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
            exit();
        }
        $id_target = intval($_POST['user_id'] ?? 0);
        if ($id_target === $_SESSION['user_id']) {
            echo json_encode(['successo' => false, 'messaggio' => 'Non puoi eliminare il tuo account']);
            exit();
        }
        $connessione->begin_transaction();
        try {
            $admin_id = $_SESSION['user_id'];
            $s1 = $connessione->prepare("DELETE FROM likes_articoli WHERE utente_id = ?");
            $s1->bind_param("i", $id_target); $s1->execute();
            $s2 = $connessione->prepare("DELETE FROM commenti WHERE autore_id = ?");
            $s2->bind_param("i", $id_target); $s2->execute();
            $s3 = $connessione->prepare("UPDATE articoli SET autore_id = ? WHERE autore_id = ?");
            $s3->bind_param("ii", $admin_id, $id_target); $s3->execute();
            $s4 = $connessione->prepare("DELETE FROM utenti WHERE id = ?");
            $s4->bind_param("i", $id_target); $s4->execute();
            $connessione->commit();
            echo json_encode(['successo' => true, 'success' => true, 'messaggio' => 'Utente eliminato']);
        } catch (Exception $e) {
            $connessione->rollback();
            echo json_encode(['successo' => false, 'success' => false, 'messaggio' => 'Errore durante l\'eliminazione']);
        }
        break;

    // Ottieni dettagli utente (solo admin)
    case 'get_user':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
            exit();
        }
        $id_target = intval($_GET['id'] ?? 0);
        $_d = $connessione->query("SHOW COLUMNS FROM utenti LIKE 'is_banned'");
        $_colB = ($_d && $_d->num_rows > 0) ? 'is_banned' : 'is_bannato';
        $stmt = $connessione->prepare("SELECT id, username, email, nome, cognome, ruolo, foto_profilo, data_registrazione, ultimo_login, " . $_colB . " as is_banned FROM utenti WHERE id = ?");
        $stmt->bind_param("i", $id_target);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        if ($u) {
            echo json_encode(['successo' => true, 'success' => true, 'user' => $u]);
        } else {
            echo json_encode(['successo' => false, 'success' => false, 'messaggio' => 'Utente non trovato']);
        }
        break;

    // Azioni di gruppo (solo admin)
    case 'bulk_action':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
            echo json_encode(['successo' => false, 'messaggio' => 'Non autorizzato']);
            exit();
        }
        $bulk = $_POST['bulk_action'] ?? '';
        $ids  = array_map('intval', $_POST['user_ids'] ?? []);
        $ids  = array_filter($ids, fn($id) => $id !== $_SESSION['user_id']);
        if (empty($ids)) {
            echo json_encode(['successo' => false, 'messaggio' => 'Nessun utente selezionato']);
            break;
        }
        $_d = $connessione->query("SHOW COLUMNS FROM utenti LIKE 'is_banned'");
        $_colB = ($_d && $_d->num_rows > 0) ? 'is_banned' : 'is_bannato';
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $ok = true;
        switch ($bulk) {
            case 'ban':
                $stmt = $connessione->prepare("UPDATE utenti SET " . $_colB . " = TRUE WHERE id IN ($placeholders)");
                $stmt->bind_param($types, ...$ids); $ok = $stmt->execute(); break;
            case 'unban':
                $stmt = $connessione->prepare("UPDATE utenti SET " . $_colB . " = FALSE WHERE id IN ($placeholders)");
                $stmt->bind_param($types, ...$ids); $ok = $stmt->execute(); break;
            case 'make_admin':
                $stmt = $connessione->prepare("UPDATE utenti SET ruolo = 'admin' WHERE id IN ($placeholders)");
                $stmt->bind_param($types, ...$ids); $ok = $stmt->execute(); break;
            case 'make_user':
                $stmt = $connessione->prepare("UPDATE utenti SET ruolo = 'user' WHERE id IN ($placeholders)");
                $stmt->bind_param($types, ...$ids); $ok = $stmt->execute(); break;
            case 'delete':
                foreach ($ids as $del_id) {
                    $connessione->query("DELETE FROM likes_articoli WHERE utente_id = $del_id");
                    $connessione->query("DELETE FROM commenti WHERE autore_id = $del_id");
                    $connessione->query("UPDATE articoli SET autore_id = {$_SESSION['user_id']} WHERE autore_id = $del_id");
                    $connessione->query("DELETE FROM utenti WHERE id = $del_id");
                }
                break;
        }
        echo json_encode(['successo' => $ok, 'success' => $ok]);
        break;

    // Azione non riconosciuta
    default:
        echo json_encode(['successo' => false, 'messaggio' => 'Azione non valida']);
        break;
}

$connessione->close();
?>
