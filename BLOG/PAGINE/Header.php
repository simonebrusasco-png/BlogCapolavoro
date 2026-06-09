<?php
// PAGINE/Header.php - L'intestazione (header) comune a tutte le pagine

// Avvio la sessione se non è già stata avviata
// session_start() deve stare sempre prima di qualsiasi output HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Includo il file di configurazione del database
require_once __DIR__ . '/../CONFIG/Database.php';

// Calcolo i percorsi relativi: sono diversi se siamo in una pagina admin o normale
if (!isset($paginaAdmin)) {
    $paginaAdmin = false;
}
$baseNav  = $paginaAdmin ? '../'   : '';
$basePath = $paginaAdmin ? '../../' : '../';

// Controllo se l'utente è loggato leggendo le variabili di sessione
$utenteLoggato = isset($_SESSION['user_id']);
$ruoloUtente   = $utenteLoggato ? $_SESSION['user_role'] : 'guest';
$nomeUtente    = $utenteLoggato ? $_SESSION['username']  : '';

// Gestisco l'immagine del profilo: se non esiste uso quella di default
if ($utenteLoggato && isset($_SESSION['foto_profilo'])) {
    $avatarUtente = $_SESSION['foto_profilo'];
    if (!file_exists(__DIR__ . '/../IMG/' . $avatarUtente)) {
        $avatarUtente = 'default-avatar.jpg';
    }
} else {
    $avatarUtente = 'default-avatar.jpg';
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Una Domenica Allo Stadio - Blog di Calcio</title>
    <!--
        Carico Font Awesome, una libreria di icone vettoriali.
        Le icone di Font Awesome sono caratteri di un font speciale, esattamente come
        le lettere normali ma con forme grafiche, sono icone monocromatiche in formato SVG/font che posso
        stilizzare liberamente con CSS (colore, dimensione, ombra...).
        Le uso al posto di immagini PNG perché sono scalabili, leggere e sempre nitide
        su qualsiasi risoluzione di schermo.
        Per usarle scrivo semplicemente: <i class="fas fa-nomeicona"></i>
    -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>CSS/Style.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>CSS/Responsive.css">
</head>
<body
    data-logged-in="<?php echo $utenteLoggato ? 'true' : 'false'; ?>"
    data-ha-consenso-cookie="<?php echo isset($_COOKIE['blog_consenso_cookie']) ? 'true' : 'false'; ?>"
    data-nav-base="<?php echo $baseNav; ?>"
>
    <!-- Intestazione principale -->
    <header class="header">
        <div class="header-container">
            <div class="menu-left">
                <!-- Pulsante hamburger per aprire il menu laterale -->
                <button class="hamburger-menu" id="btnHamburger">
                    <i class="fas fa-bars"></i>
                </button>

                <!-- Logo e titolo del blog -->
                <a href="<?php echo $basePath; ?>index.php">
                    <img src="<?php echo $basePath; ?>IMG/logo.png" alt="Logo Una Domenica Allo Stadio" class="logo"
                         onerror="this.src=this.src.replace(/[^/]+$/, 'default-logo.jpg')">
                </a>
                <a href="<?php echo $basePath; ?>index.php" class="blog-title">Una Domenica Allo Stadio</a>
            </div>

            <div class="header-right">
                <!-- Barra di ricerca -->
                <div class="search-container">
                    <input type="text" class="search-input campo-ricerca" placeholder="Cerca articoli...">
                    <button class="search-btn btn-ricerca">
                        <i class="fas fa-search"></i>
                    </button>
                </div>

                <!-- Icona utente: avatar se loggato, icona generica se no -->
                <a href="<?php echo $baseNav; ?><?php echo $utenteLoggato ? 'profilo.php' : 'Login.php'; ?>"
                   class="user-icon" id="iconaUtente" style="text-decoration:none;">
                    <?php if ($utenteLoggato): ?>
                        <img src="<?php echo $basePath; ?>IMG/<?php echo $avatarUtente; ?>"
                             alt="<?php echo htmlspecialchars($nomeUtente); ?>">
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <!-- Menu laterale che si apre cliccando l'hamburger -->
    <nav class="sidebar" id="menuLaterale">
        <div class="sidebar-header">
            <h3 class="sidebar-title">Menu</h3>
            <button class="close-sidebar" id="btnChiudiMenu">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Categorie di calcio -->
        <div class="menu-section">
            <h4 class="menu-section-title">Categorie</h4>
            <div class="categories-grid">
                <div class="category-item voce-categoria" data-category="Serie A">Serie A</div>
                <div class="category-item voce-categoria" data-category="Premier League">Premier League</div>
                <div class="category-item voce-categoria" data-category="La Liga">La Liga</div>
                <div class="category-item voce-categoria" data-category="Bundesliga">Bundesliga</div>
                <div class="category-item voce-categoria" data-category="Champions League">Champions League</div>
                <div class="category-item voce-categoria" data-category="Nazionale">Nazionale</div>
            </div>
        </div>

        <!-- Menu account: cambia in base allo stato di login -->
        <?php if ($utenteLoggato): ?>
        <div class="menu-section">
            <h4 class="menu-section-title">Il mio profilo</h4>
            <ul class="menu-list">
                <li class="menu-item">
                    <a href="<?php echo $baseNav; ?>profilo.php" class="menu-link">
                        <i class="fas fa-user-circle"></i><span>Il mio profilo</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="<?php echo $baseNav; ?>impostazioni.php" class="menu-link">
                        <i class="fas fa-cog"></i><span>Impostazioni</span>
                    </a>
                </li>
                <?php if ($ruoloUtente == 'admin'): ?>
                <li class="menu-item">
                    <a href="<?php echo $baseNav; ?>admin/dashboard.php" class="menu-link admin-link">
                        <i class="fas fa-shield-alt"></i><span>Amministrazione</span>
                    </a>
                </li>
                <?php endif; ?>
                <li class="menu-item">
                    <a href="<?php echo $baseNav; ?>Logout.php" class="menu-link logout-link">
                        <i class="fas fa-sign-out-alt"></i><span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
        <?php else: ?>
        <div class="menu-section">
            <h4 class="menu-section-title">Account</h4>
            <ul class="menu-list">
                <li class="menu-item">
                    <a href="<?php echo $baseNav; ?>Login.php" class="menu-link">
                        <i class="fas fa-sign-in-alt"></i><span>Login</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="<?php echo $baseNav; ?>Registrazione.php" class="menu-link">
                        <i class="fas fa-user-plus"></i><span>Registrati</span>
                    </a>
                </li>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Paesi -->
        <div class="menu-section">
            <h4 class="menu-section-title">Paesi</h4>
            <div class="categories-grid">
                <div class="category-item voce-categoria" data-country="Italia">Italia</div>
                <div class="category-item voce-categoria" data-country="Inghilterra">Inghilterra</div>
                <div class="category-item voce-categoria" data-country="Spagna">Spagna</div>
                <div class="category-item voce-categoria" data-country="Germania">Germania</div>
                <div class="category-item voce-categoria" data-country="Francia">Francia</div>
                <div class="category-item voce-categoria" data-country="Europa">Europa</div>
            </div>
        </div>
    </nav>

    <!-- Sfondo scuro che appare dietro il menu laterale -->
    <div class="sidebar-overlay" id="sfondoMenu"></div>

    <!-- Inizio del contenuto principale della pagina -->
    <main class="main-content">
