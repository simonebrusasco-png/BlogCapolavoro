<?php
// PAGINE/password-dimenticata.php - Recupero password

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Utenti già loggati redirect
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Genera CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errore   = '';
$successo = '';
$step    = isset($_GET['step']) ? (int)$_GET['step'] : 1;

//  STEP 1: inserimento email 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {

    // CSRF check 
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errore = "Richiesta non valida.";
    } else {
        // Rate limiting: 3 richieste / 10 min per IP
        $rl_key  = 'reset_attempts_' . $_SERVER['REMOTE_ADDR'];
        $rl_time = 'reset_time_'     . $_SERVER['REMOTE_ADDR'];
        $attempts  = $_SESSION[$rl_key]  ?? 0;
        $first_try = $_SESSION[$rl_time] ?? time();

        if ((time() - $first_try) > 600) { $attempts = 0; $first_try = time(); }

        if ($attempts >= 3) {
            $remaining = 600 - (time() - $first_try);
            $errore = "Troppi tentativi. Riprova tra " . ceil($remaining / 60) . " minuti.";
        } else {
            require_once __DIR__ . '/../CONFIG/Database.php';
            $connessione  = ottieni_connessione();
            $email = trim($_POST['email'] ?? '');

            // Validazione email
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errore = "Formato email non valido.";
            } else {
                // Rilevo il nome reale della colonna ban (is_banned o is_bannato) prima della query,
                // così non chiedo esplicitamente entrambe le colonne e non ottengo "Unknown column"
                $_d = $connessione->query("SHOW COLUMNS FROM utenti LIKE 'is_banned'");
                $colonnaB = ($_d && $_d->num_rows > 0) ? 'is_banned' : 'is_bannato';

                $stmt = $connessione->prepare("SELECT id, username, " . $colonnaB . " as colonna_ban FROM utenti WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $risultato = $stmt->get_result();

                // Messaggio generico per prevenire user enumeration 
                $successo = "Se l'email è registrata, riceverai a breve le istruzioni per reimpostare la password.";

                if ($risultato->num_rows === 1) {
                    $user  = $risultato->fetch_assoc();
                    // Controllo ban tramite l'alias 'colonna_ban': funziona qualunque sia il nome reale della colonna
                    if (!empty($user['colonna_ban'])) {
                        $errore = "Account sospeso. Impossibile reimpostare la password.";
                        $connessione->close();
                        goto fine_reset;
                    }
                    $token = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', time() + 3600); // 1 ora

                    // Crea tabella token se non esiste
                    $connessione->query("CREATE TABLE IF NOT EXISTS password_resets (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        token VARCHAR(64) NOT NULL UNIQUE,
                        expires_at DATETIME NOT NULL,
                        used TINYINT(1) DEFAULT 0,
                        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                        INDEX idx_token (token),
                        INDEX idx_user (user_id)
                    )");

                    // Invalida token precedenti per questo utente
                    $del = $connessione->prepare("DELETE FROM password_resets WHERE user_id = ?");
                    $del->bind_param("i", $user['id']);
                    $del->execute();

                    // Salva nuovo token
                    $ins = $connessione->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
                    $ins->bind_param("iss", $user['id'], $token, $expires);
                    $ins->execute();

                    $_SESSION['reset_demo_link'] = "password-dimenticata.php?step=2&token=" . $token;
                }

                $_SESSION[$rl_key]  = $attempts + 1;
                if ($attempts === 0) $_SESSION[$rl_time] = time();

                $connessione->close();
            }
            fine_reset:
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}

//  STEP 2: nuova password 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errore = "Richiesta non valida.";
    } else {
        require_once __DIR__ . '/../CONFIG/Database.php';
        $connessione  = ottieni_connessione();
        $token = trim($_POST['token'] ?? '');
        $pass  = $_POST['new_password']   ?? '';
        $conf  = $_POST['confirm_password'] ?? '';

        // Validazione password
        if (strlen($pass) < 8) {
            $errore = "La password deve essere di almeno 8 caratteri.";
        } elseif (!preg_match('/[A-Z]/', $pass)) {
            $errore = "La password deve contenere almeno una maiuscola.";
        } elseif (!preg_match('/[0-9]/', $pass)) {
            $errore = "La password deve contenere almeno un numero.";
        } elseif (!preg_match('/[^A-Za-z0-9]/', $pass)) {
            $errore = "La password deve contenere almeno un carattere speciale.";
        } elseif ($pass !== $conf) {
            $errore = "Le password non coincidono.";
        } else {
            $stmt = $connessione->prepare("SELECT user_id FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0");
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();

            if (!$row) {
                $errore = "Link non valido o scaduto. Richiedi un nuovo link.";
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $upd  = $connessione->prepare("UPDATE utenti SET password_hash = ? WHERE id = ?");
                $upd->bind_param("si", $hash, $row['user_id']);
                $upd->execute();

                // Marca token come usato
                $mark = $connessione->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
                $mark->bind_param("s", $token);
                $mark->execute();

                $successo = "Password aggiornata con successo! Puoi ora effettuare il login.";
                $step    = 3; // step completato
            }
        }
        $connessione->close();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// Verifica token via GET per step 2
$reset_token = '';
if ($step === 2) {
    $reset_token = trim($_GET['token'] ?? $_POST['token'] ?? '');
    if (empty($reset_token)) { header('Location: password-dimenticata.php'); exit(); }
}

require_once 'Header.php';
?>

<div class="container">
    <div class="auth-container">
        <div class="auth-card" style="max-width:520px;width:100%;">

            <?php if ($step === 1): ?>
            <!-- STEP 1 – Inserimento email -->
            <div class="auth-header">
                <div style="font-size:48px;margin-bottom:15px;"></div>
                <h2>Password dimenticata?</h2>
                <p>Inserisci la tua email per ricevere le istruzioni di recupero</p>
            </div>

            <?php if ($errore): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errore); ?></div>
            <?php endif; ?>
            <?php if ($successo): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successo); ?></div>
                <?php if (!empty($_SESSION['reset_demo_link'])): ?>
                    <div class="alert" style="background:rgba(46,61,243,0.15);border:1px solid var(--secondary-blue);border-radius:12px;padding:15px;margin-top:10px;">
                        <p style="font-size:13px;color:var(--accent-mint);margin-bottom:8px;">
                            <i class="fas fa-info-circle"></i> <strong>Demo:</strong> In produzione questo link verrebbe inviato via email.
                        </p>
                        <a href="<?php echo htmlspecialchars($_SESSION['reset_demo_link']); ?>" style="color:var(--primary-purple);word-break:break-all;">
                            <?php echo htmlspecialchars($_SESSION['reset_demo_link']); ?>
                        </a>
                    </div>
                    <?php unset($_SESSION['reset_demo_link']); ?>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!$successo): ?>
            <form method="POST" action="password-dimenticata.php" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Indirizzo Email</label>
                    <input type="email" id="email" name="email" required
                           placeholder="La tua email registrata"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-paper-plane"></i> Invia istruzioni
                </button>
            </form>
            <?php endif; ?>

            <?php elseif ($step === 2): ?>
            <!-- STEP 2 – Nuova password -->
            <div class="auth-header">
                <div style="font-size:48px;margin-bottom:15px;"></div>
                <h2>Nuova password</h2>
                <p>Scegli una password sicura per il tuo account</p>
            </div>

            <?php if ($errore): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errore); ?></div>
            <?php endif; ?>

            <form method="POST" action="password-dimenticata.php?step=2" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($reset_token); ?>">

                <div class="form-group">
                    <label for="new_password"><i class="fas fa-lock"></i> Nuova Password</label>
                    <input type="password" id="new_password" name="new_password" required minlength="8"
                           placeholder="Almeno 8 caratteri">
                    <small class="form-text">Min. 8 caratteri, almeno una maiuscola, un numero e un carattere speciale</small>
                    <div class="password-strength">
                        <div class="strength-bar"></div>
                        <div class="strength-text">Sicurezza: <span id="strengthText">Nessuna</span></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-lock"></i> Conferma Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           placeholder="Ripeti la nuova password">
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-key"></i> Aggiorna password
                </button>
            </form>

            <?php elseif ($step === 3): ?>
            <!-- STEP 3 – Completato -->
            <div class="auth-header" style="text-align:center;">
                <div style="font-size:64px;margin-bottom:20px;"></div>
                <h2>Password aggiornata!</h2>
                <p>Il tuo account è di nuovo accessibile</p>
            </div>
            <?php if ($successo): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successo); ?></div>
            <?php endif; ?>
            <?php endif; ?>

            <div class="auth-footer" style="margin-top:20px;">
                <a href="Login.php" class="btn-back-home">
                    <i class="fas fa-sign-in-alt"></i>
                    <?php echo $step === 3 ? 'Accedi ora' : 'Torna al Login'; ?>
                </a>
            </div>
        </div>

        <div class="auth-image">
            <img src="../IMG/auth-stadium.jpg" alt="Stadio" onerror="this.src='../IMG/default-hero.jpg'">
            <div class="auth-quote">
                <h3>Account sicuro</h3>
                <p>Le tue credenziali sono protette con algoritmi di cifratura avanzati</p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'Footer.php'; ?>
