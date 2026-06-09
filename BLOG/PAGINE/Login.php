<?php
// PAGINE/Login.php - Pagina di login
// Implementa: CSRF, rate limiting, session fixation protection

// Avvio la sessione prima di qualsiasi output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errore = '';

// Se l'utente è già loggato, lo mando alla home
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Genero il token CSRF se non esiste ancora
// Il token è una stringa casuale che protegge dai form inviati da altri siti
if (empty($_SESSION['token_csrf'])) {
    $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
}

// Elaboro il form solo se è stato inviato con il metodo POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../CONFIG/Database.php';

    // Controllo che il token CSRF corrisponda 
    // hash_equals è resistente ai timing attack
    if (!isset($_POST['token_csrf']) || !hash_equals($_SESSION['token_csrf'], $_POST['token_csrf'])) {
        $errore = "Richiesta non valida.";
    } else {
        // Rate limiting: blocco dopo 5 tentativi in 10 minuti
        // Uso l'IP come chiave per il contatore dei tentativi
        $chiave_tentativi = 'tentativi_login_' . $_SERVER['REMOTE_ADDR'];
        $chiave_tempo     = 'tempo_login_'     . $_SERVER['REMOTE_ADDR'];

        $tentativi   = $_SESSION[$chiave_tentativi] ?? 0;
        $primo_tempo = $_SESSION[$chiave_tempo]     ?? time();

        // Se sono passati più di 10 minuti, azzero il contatore
        if ((time() - $primo_tempo) > 600) {
            $tentativi   = 0;
            $primo_tempo = time();
            $_SESSION[$chiave_tempo] = $primo_tempo;
        }

        if ($tentativi >= 5) {
            $secondi_rimanenti = 600 - (time() - $primo_tempo);
            $errore = "Troppi tentativi. Riprova tra " . ceil($secondi_rimanenti / 60) . " minuti.";
        } else {
            $connessione = ottieni_connessione();
            $email       = trim($_POST['email'] ?? '');

            // Uso un messaggio generico per non rivelare se l'email esiste
            $errore_generico = "Email o password errati.";

            // Cerco l'utente per email.
            
            $stmt = $connessione->prepare("SELECT * FROM utenti WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $risultato = $stmt->get_result();

            if ($risultato->num_rows === 1) {
                $utente = $risultato->fetch_assoc();

                // Controllo ban: cerco la colonna giusta qualunque sia il suo nome
                $colonnaB = array_key_exists('is_banned', $utente) ? 'is_banned'
                          : (array_key_exists('is_bannato', $utente) ? 'is_bannato' : null);
                if ($colonnaB && $utente[$colonnaB]) {
                    $errore = "Il tuo account è stato sospeso.";
                    $connessione->close();
                    goto fine_login;
                }

                // Verifico la password usando password_verify 
                // Non confronto mai le password in chiaro
                if (password_verify($_POST['password'] ?? '', $utente['password_hash'])) {
                    // Login riuscito: azzero i tentativi
                    unset($_SESSION[$chiave_tentativi], $_SESSION[$chiave_tempo]);

                    // Rigenero l'ID sessione per prevenire session fixation attack
                    session_regenerate_id(true);

                    // Salvo i dati dell'utente in sessione
                    $_SESSION['user_id']      = $utente['id'];
                    $_SESSION['username']     = $utente['username'];
                    $_SESSION['email']        = $utente['email'];
                    $_SESSION['user_role']    = $utente['ruolo'];
                    $_SESSION['foto_profilo'] = $utente['foto_profilo'];

                    // Aggiorno l'ultimo login nel database
                    $upd = $connessione->prepare("UPDATE utenti SET ultimo_login = NOW() WHERE id = ?");
                    $upd->bind_param("i", $utente['id']);
                    $upd->execute();
                    $connessione->close();

                    header('Location: ../index.php');
                    exit();
                } else {
                    $errore = $errore_generico;
                }
            } else {
                $errore = $errore_generico;
            }

            fine_login:
            // Incremento il contatore dei tentativi falliti
            $_SESSION[$chiave_tentativi] = $tentativi + 1;
            if ($tentativi === 0) $_SESSION[$chiave_tempo] = time();

            $connessione->close();
        }
    }

    // Rigenero il token CSRF dopo ogni POST per sicurezza
    $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
}

require_once 'Header.php';
?>
<div class="container">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Accedi al tuo account</h2>
                <p>Benvenuto su Una Domenica Allo Stadio</p>
            </div>

            <?php if ($errore): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($errore); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">
                <!-- Token CSRF nascosto nel form: viene verificato lato server -->
                <input type="hidden" name="token_csrf" value="<?php echo htmlspecialchars($_SESSION['token_csrf']); ?>">

                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="email" name="email" required
                           placeholder="La tua email"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" id="password" name="password" required
                           placeholder="La tua password">
                </div>

                <div class="form-options">
                    <label class="checkbox-container">
                        <input type="checkbox" name="ricordami">
                        <span class="checkmark"></span>
                        Ricordami
                    </label>
                    <a href="password-dimenticata.php" class="forgot-password">Password dimenticata?</a>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Accedi
                </button>
            </form>

            <div class="auth-divider"><span>Oppure</span></div>

            <div class="auth-footer">
                <p>Non hai un account? <a href="Registrazione.php">Registrati qui</a></p>
                <a href="../index.php" class="btn-back-home">
                    <i class="fas fa-home"></i> Torna alla Home
                </a>
            </div>
        </div>

        <div class="auth-image">
            <img src="../IMG/auth-stadium.jpg" alt="Stadio" onerror="this.src='../IMG/default-hero.jpg'">
            <div class="auth-quote">
                <h3>Unisciti alla community</h3>
                <p>Condividi la tua passione per il calcio con migliaia di appassionati</p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'Footer.php'; ?>
