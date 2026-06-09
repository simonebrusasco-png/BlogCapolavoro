<?php
// PAGINE/impostazioni.php - Pagina di impostazioni account

if (session_status() === PHP_SESSION_NONE) session_start();

// Solo gli utenti loggati possono accedere alle impostazioni
if (!isset($_SESSION['user_id'])) {
    header('Location: Login.php');
    exit();
}

require_once 'Header.php';
?>
<div class="container">
    <div class="profile-container">
        <h1 class="section-title"><i class="fas fa-cog"></i> Impostazioni Account</h1>

        <!-- Messaggi di esito: mostrati/nascosti dal JavaScript dopo le chiamate AJAX -->
        <div id="messaggioSuccesso" class="alert alert-success" style="display:none;"></div>
        <div id="messaggioErrore"   class="alert alert-error"   style="display:none;"></div>

        <div class="settings-grid">

            <!-- Form modifica dati profilo -->
            <!-- Inviato via AJAX in Main.js → UserHandler.php → aggiorna_profilo -->
            <div class="sidebar-widget">
                <h3><i class="fas fa-user-edit"></i> Modifica profilo</h3>
                <form id="formProfilo" class="auth-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nome</label>
                            <!-- htmlspecialchars protegge da XSS nell'attributo value -->
                            <input type="text" name="nome" id="sNome"
                                   value="<?php echo htmlspecialchars($_SESSION['nome'] ?? ''); ?>"
                                   minlength="2" required>
                        </div>
                        <div class="form-group">
                            <label>Cognome</label>
                            <input type="text" name="cognome" id="sCognome"
                                   value="<?php echo htmlspecialchars($_SESSION['cognome'] ?? ''); ?>"
                                   minlength="2" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" id="sUsername"
                               value="<?php echo htmlspecialchars($_SESSION['username']); ?>"
                               minlength="3" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="sEmail"
                               value="<?php echo htmlspecialchars($_SESSION['email']); ?>"
                               required>
                    </div>
                    <button type="submit" class="btn-login">
                        <i class="fas fa-save"></i> Salva modifiche
                    </button>
                </form>
            </div>

            <!-- Form cambio password -->
            <!-- Inviato via AJAX → UserHandler.php → cambia_password -->
            <div class="sidebar-widget">
                <h3><i class="fas fa-lock"></i> Cambia password</h3>
                <form id="formPassword" class="auth-form">
                    <div class="form-group">
                        <label>Password attuale</label>
                        <input type="password" name="password_corrente" id="passCorrente"
                               required placeholder="Password corrente">
                    </div>
                    <div class="form-group">
                        <label>Nuova password</label>
                        <input type="password" name="nuova_password" id="nuovaPass"
                               required placeholder="Almeno 8 caratteri" minlength="8">
                    </div>
                    <div class="form-group">
                        <label>Conferma nuova password</label>
                        <input type="password" name="conferma_password" id="confermaPass"
                               required placeholder="Ripeti la nuova password">
                    </div>
                    <button type="submit" class="btn-login">
                        <i class="fas fa-key"></i> Cambia password
                    </button>
                </form>
            </div>

            <!-- Zona pericolosa: logout -->
            <div class="sidebar-widget" style="border-color:rgba(255,71,87,0.4);">
                <h3 style="color:#ff4757;"><i class="fas fa-exclamation-triangle"></i> Zona pericolosa</h3>
                <p style="color:rgba(255,255,255,0.7);margin-bottom:20px;">
                    Per uscire dal tuo account clicca il pulsante qui sotto.
                    La sessione verrà distrutta con session_destroy().
                </p>
                <a href="Logout.php" class="btn-login"
                   style="background:rgba(255,71,87,0.2);border:1px solid #ff4757;color:#ff4757;text-decoration:none;display:inline-flex;align-items:center;gap:10px;">
                    <i class="fas fa-sign-out-alt"></i> Esci dall'account
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'Footer.php'; ?>
