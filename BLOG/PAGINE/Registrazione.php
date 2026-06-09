<?php
// PAGINE/Registrazione.php - Pagina di registrazione nuovo utente
// Implementa: CSRF, rate limiting, validazione completa

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errore  = '';
$successo = '';

// Se l'utente è già loggato, lo mando alla home
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Genero il token CSRF
if (empty($_SESSION['token_csrf'])) {
    $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../CONFIG/Database.php';

    // Verifico il token CSRF
    if (!isset($_POST['token_csrf']) || !hash_equals($_SESSION['token_csrf'], $_POST['token_csrf'])) {
        $errore = "Richiesta non valida.";
    } else {
        // Rate limiting: 3 tentativi in 10 minuti 
        $chiave_tentativi = 'tentativi_reg_' . $_SERVER['REMOTE_ADDR'];
        $chiave_tempo     = 'tempo_reg_'     . $_SERVER['REMOTE_ADDR'];

        $tentativi   = $_SESSION[$chiave_tentativi] ?? 0;
        $primo_tempo = $_SESSION[$chiave_tempo]     ?? time();

        if ((time() - $primo_tempo) > 600) {
            $tentativi   = 0;
            $primo_tempo = time();
        }

        if ($tentativi >= 3) {
            $secondi_rimanenti = 600 - (time() - $primo_tempo);
            $errore = "Troppi tentativi di registrazione. Riprova tra " . ceil($secondi_rimanenti / 60) . " minuti.";
        } else {
            // Leggo i dati dal form e li pulisco con trim() 
            $nome             = trim($_POST['nome']             ?? '');
            $cognome          = trim($_POST['cognome']          ?? '');
            $username         = trim($_POST['username']         ?? '');
            $email            = trim($_POST['email']            ?? '');
            $password         = $_POST['password']              ?? '';
            $conferma_pass    = $_POST['confirm_password']      ?? '';

            // Validazione server-side di tutti i campi 
            // La validazione client-side in HTML5 non basta: va ripetuta qui
            if (strlen($nome) < 2) {
                $errore = "Il nome deve avere almeno 2 caratteri";
            } elseif (strlen($cognome) < 2) {
                $errore = "Il cognome deve avere almeno 2 caratteri";
            } elseif (strlen($username) < 3) {
                $errore = "L'username deve essere almeno 3 caratteri";
            } elseif (strlen($username) > 50) {
                $errore = "L'username non può superare 50 caratteri";
            } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                // Uso una regex whitelist: accetto solo lettere, numeri e underscore
                $errore = "L'username può contenere solo lettere, numeri e trattino basso";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                // filter_var con FILTER_VALIDATE_EMAIL valida il formato email
                $errore = "Email non valida";
            } elseif (strlen($password) < 8) {
                $errore = "La password deve essere di almeno 8 caratteri";
            } elseif (!preg_match('/[A-Z]/', $password)) {
                $errore = "La password deve contenere almeno una lettera maiuscola";
            } elseif (!preg_match('/[0-9]/', $password)) {
                $errore = "La password deve contenere almeno un numero";
            } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $errore = "La password deve contenere almeno un carattere speciale";
            } elseif ($password !== $conferma_pass) {
                $errore = "Le password non coincidono";
            } elseif (!isset($_POST['termini'])) {
                $errore = "Devi accettare i termini e condizioni";
            } else {
                $connessione = ottieni_connessione();

                // Controllo se username o email esistono già
                $controlla = $connessione->prepare("SELECT id FROM utenti WHERE username = ? OR email = ?");
                $controlla->bind_param("ss", $username, $email);
                $controlla->execute();

                if ($controlla->get_result()->num_rows > 0) {
                    $errore = "Username o email già registrati";
                } else {
                    // Creo l'hash della password: non salvo mai la password in chiaro 
                    // PASSWORD_DEFAULT usa bcrypt
                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    // Inserisco il nuovo utente con prepared statement 
                    $ins = $connessione->prepare("INSERT INTO utenti (nome, cognome, username, email, password_hash, ruolo) VALUES (?, ?, ?, ?, ?, 'user')");
                    $ins->bind_param("sssss", $nome, $cognome, $username, $email, $hash);

                    if ($ins->execute()) {
                        $nuovo_id = $connessione->insert_id;
                        $leggi    = $connessione->prepare("SELECT * FROM utenti WHERE id = ?");
                        $leggi->bind_param("i", $nuovo_id);
                        $leggi->execute();
                        $nuovo_utente = $leggi->get_result()->fetch_assoc();

                        // Azzero i tentativi e rigenero l'ID sessione
                        unset($_SESSION[$chiave_tentativi], $_SESSION[$chiave_tempo]);
                        session_regenerate_id(true);

                        // Salvo i dati in sessione: l'utente è ora loggato
                        $_SESSION['user_id']      = $nuovo_utente['id'];
                        $_SESSION['username']     = $nuovo_utente['username'];
                        $_SESSION['email']        = $nuovo_utente['email'];
                        $_SESSION['nome']         = $nuovo_utente['nome'];
                        $_SESSION['cognome']      = $nuovo_utente['cognome'];
                        $_SESSION['user_role']    = $nuovo_utente['ruolo'];
                        $_SESSION['foto_profilo'] = $nuovo_utente['foto_profilo'];

                        $connessione->close();
                        // Mando alla home con parametro per mostrare il banner cookie
                        header('Location: ../index.php?preferenze_cookie=1');
                        exit();
                    } else {
                        $errore = "Errore durante la registrazione.";
                    }
                }
                $connessione->close();
            }

            // Incremento i tentativi solo se c'è stato un errore
            if ($errore) {
                $_SESSION[$chiave_tentativi] = $tentativi + 1;
                if ($tentativi === 0) $_SESSION[$chiave_tempo] = time();
            }
        }
    }

    $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
}

require_once 'Header.php';
?>
<div class="container">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Crea il tuo account</h2>
                <p>Unisciti alla nostra community di appassionati di calcio</p>
            </div>

            <?php if ($errore): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($errore); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form" id="formRegistrazione">
                <input type="hidden" name="token_csrf" value="<?php echo htmlspecialchars($_SESSION['token_csrf']); ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="nome"><i class="fas fa-user"></i> Nome</label>
                        <input type="text" id="nome" name="nome" required minlength="2"
                               placeholder="Il tuo nome"
                               value="<?php echo isset($_POST['nome']) ? htmlspecialchars($_POST['nome']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="cognome"><i class="fas fa-user"></i> Cognome</label>
                        <input type="text" id="cognome" name="cognome" required minlength="2"
                               placeholder="Il tuo cognome"
                               value="<?php echo isset($_POST['cognome']) ? htmlspecialchars($_POST['cognome']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="username"><i class="fas fa-user-circle"></i> Username</label>
                    <input type="text" id="username" name="username" required
                           placeholder="Scegli un username (min 3 caratteri)"
                           minlength="3" maxlength="50"
                           pattern="^[a-zA-Z0-9_]+"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    <small class="form-text">Almeno 3 caratteri, solo lettere, numeri e trattino basso</small>
                </div>

                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="email" name="email" required
                           placeholder="La tua email"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" id="password" name="password" required minlength="8"
                           placeholder="Almeno 8 caratteri">
                    <small class="form-text">Min. 8 caratteri, con almeno una maiuscola, un numero e un carattere speciale</small>
                    <!-- Barra visuale della forza password -->
                    <div class="password-strength" id="indicatoreForza">
                        <div class="strength-bar barra-forza"></div>
                        <div class="strength-text">Sicurezza: <span id="testoForza">Nessuna</span></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-lock"></i> Conferma Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           placeholder="Ripeti la password">
                </div>

                <div class="form-options">
                    <label class="checkbox-container">
                        <input type="checkbox" name="termini" id="checkTermini" required>
                        <span class="checkmark"></span>
                        Accetto i <a href="termini.php" target="_blank">Termini d'uso</a> e la
                        <a href="privacy.php" target="_blank">Privacy Policy</a>
                    </label>
                    <label class="checkbox-container">
                        <input type="checkbox" name="newsletter" id="checkNewsletter">
                        <span class="checkmark"></span>
                        Desidero ricevere newsletter e aggiornamenti
                    </label>
                </div>

                <button type="submit" class="btn-register" id="btnRegistrati">
                    <i class="fas fa-user-plus"></i> Registrati
                </button>
            </form>

            <div class="auth-divider"><span>Hai già un account?</span></div>

            <div class="auth-footer">
                <p>Accedi al tuo account <a href="Login.php">cliccando qui</a></p>
                <a href="../index.php" class="btn-back-home">
                    <i class="fas fa-home"></i> Torna alla Home
                </a>
            </div>
        </div>

        <div class="auth-image">
            <img src="../IMG/register-stadium.jpg" alt="Stadio" onerror="this.src='../IMG/default-hero.jpg'">
            <div class="auth-quote">
                <h3>Benefici della registrazione</h3>
                <ul class="benefits-list">
                    <li><i class="fas fa-check"></i> Commenta gli articoli</li>
                    <li><i class="fas fa-check"></i> Metti like ai tuoi articoli preferiti</li>
                    <li><i class="fas fa-check"></i> Segui i tuoi autori preferiti</li>
                    <li><i class="fas fa-check"></i> Partecipa alle discussioni</li>
                    <li><i class="fas fa-check"></i> Scopri contenuti esclusivi</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once 'Footer.php'; ?>
