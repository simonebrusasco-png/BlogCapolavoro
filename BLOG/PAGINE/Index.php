<?php
// PAGINE/Index.php - Home page del blog
// Carica e mostra gli ultimi articoli dal database

require_once 'Header.php';
require_once __DIR__ . '/../CONFIG/Database.php';

$connessione = ottieni_connessione();

// Controllo se l'utente arriva dalla registrazione (mostrare banner cookie)
$mostra_benvenuto = isset($_GET['preferenze_cookie']) && $_GET['preferenze_cookie'] === '1';

// Seleziono gli ultimi 6 articoli approvati con i dati dell'autore
// JOIN collega la tabella articoli con utenti per prendere username e avatar
$query = "SELECT a.*, u.username, u.foto_profilo 
        FROM articoli a 
        JOIN utenti u ON a.autore_id = u.id 
        WHERE a.is_approvato = TRUE 
        ORDER BY a.data_pubblicazione DESC 
        LIMIT 6";
$risultato = $connessione->query($query);

// Calcolo le statistiche da mostrare nella sezione hero
$statistiche = [
    'articoli' => $connessione->query("SELECT COUNT(*) as c FROM articoli WHERE is_approvato = TRUE")->fetch_assoc()['c'],
    'commenti' => $connessione->query("SELECT COUNT(*) as c FROM commenti WHERE is_approvato = TRUE")->fetch_assoc()['c'],
    'utenti'   => $connessione->query("SELECT COUNT(*) as c FROM utenti")->fetch_assoc()['c'],
];

$utenteLoggato = isset($_SESSION['user_id']);
$connessione->close();
?>

<div class="container">

    <?php if ($mostra_benvenuto): ?>
    <!-- Banner benvenuto dopo registrazione: invita a scegliere le preferenze cookie -->
    <div class="cookie-welcome-banner" id="bannerBenvenuto">
        <div class="cookie-welcome-inner">
            <div class="cookie-welcome-icon"><i class="fas fa-user-check"></i></div>
            <div class="cookie-welcome-text">
                <h3>Benvenuto nella community!</h3>
                <p>Scegli le tue preferenze cookie per personalizzare la tua esperienza.</p>
            </div>
            <div class="cookie-welcome-actions">
                <button class="cookie-welcome-btn" id="btnApriPreferenzeCookie">
                    <i class="fas fa-sliders-h"></i> Preferenze Cookie
                </button>
                <button class="cookie-welcome-dismiss" id="btnChiudiBenvenuto" aria-label="Chiudi">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Sezione Hero: presentazione del blog con statistiche -->
    <div class="hero-section">
        <div class="hero-content">
            <h1>Benvenuti su Una Domenica Allo Stadio</h1>
            <p>Il blog dove il calcio diventa passione, analisi e condivisione</p>
            <div class="hero-stats">
                <div class="stat">
                    <span class="stat-number"><?php echo $statistiche['articoli']; ?>+</span>
                    <span class="stat-label">Articoli</span>
                </div>
                <div class="stat">
                    <span class="stat-number"><?php echo $statistiche['commenti']; ?>+</span>
                    <span class="stat-label">Commenti</span>
                </div>
                <div class="stat">
                    <span class="stat-number"><?php echo $statistiche['utenti']; ?>+</span>
                    <span class="stat-label">Utenti</span>
                </div>
            </div>
        </div>
        <div class="hero-image">
            <img src="../IMG/default-hero.jpg" alt="Stadio di calcio" onerror="this.src='../IMG/default-hero.jpg'">
        </div>
    </div>

    <!-- Griglia degli ultimi articoli -->
    <section class="featured-articles">
        <h2 class="section-title">Ultimi Articoli</h2>
        <div class="articles-grid" id="grigliaArticoli">
            <?php if ($risultato && $risultato->num_rows > 0): ?>
                <?php while ($articolo = $risultato->fetch_assoc()): ?>
                    <article class="article-card" data-id-articolo="<?php echo $articolo['id']; ?>">
                        <div class="article-image">
                            <a href="Articolo.php?id=<?php echo $articolo['id']; ?>">
                                <img src="../IMG/<?php echo htmlspecialchars($articolo['immagine_copertina']); ?>"
                                     alt="<?php echo htmlspecialchars($articolo['titolo']); ?>"
                                     onerror="this.src='../IMG/default-article.jpg'">
                            </a>
                            <span class="article-category"><?php echo htmlspecialchars($articolo['categoria']); ?></span>
                        </div>
                        <div class="article-content">
                            <h3 class="article-title">
                                <a href="Articolo.php?id=<?php echo $articolo['id']; ?>">
                                    <?php echo htmlspecialchars($articolo['titolo']); ?>
                                </a>
                            </h3>
                            <p class="article-excerpt">
                                <?php
                                // Uso substr() per mostrare solo i primi 150 caratteri dell'anteprima
                                // substr(stringa, inizio, lunghezza)
                                $anteprima = htmlspecialchars($articolo['anteprima']);
                                echo strlen($anteprima) > 150 ? substr($anteprima, 0, 150) . '...' : $anteprima;
                                ?>
                            </p>
                            <div class="article-meta">
                                <div class="article-author">
                                    <img src="../IMG/<?php echo htmlspecialchars($articolo['foto_profilo']); ?>"
                                         alt="<?php echo htmlspecialchars($articolo['username']); ?>"
                                         onerror="this.src='../IMG/default-avatar.jpg'">
                                    <span><?php echo htmlspecialchars($articolo['username']); ?></span>
                                </div>
                                <div class="article-date">
                                    <i class="far fa-calendar"></i>
                                    <?php echo date('d/m/Y', strtotime($articolo['data_pubblicazione'])); ?>
                                </div>
                                <div class="article-likes likes-articolo">
                                    <?php if ($utenteLoggato): ?>
                                        <!-- Pulsante like per utenti loggati -->
                                        <button class="like-btn btn-like"
                                                data-id-articolo="<?php echo $articolo['id']; ?>"
                                                data-path-api="../API/LikeHandler.php"
                                                title="Metti like">
                                            <i class="far fa-heart"></i>
                                        </button>
                                    <?php else: ?>
                                        <!-- Link al login per utenti non loggati -->
                                        <a href="Login.php" class="like-btn-guest" title="Accedi per mettere like">
                                            <i class="far fa-heart"></i>
                                        </a>
                                    <?php endif; ?>
                                    <span class="like-count conta-like"><?php echo $articolo['likes']; ?></span>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-articles">
                    <i class="fas fa-newspaper"></i>
                    <p>Nessun articolo disponibile al momento.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="view-all-container">
            <a href="Articoli.php" class="btn-view-all">Vedi tutti gli articoli</a>
        </div>
    </section>
</div>

<?php require_once 'Footer.php'; ?>
