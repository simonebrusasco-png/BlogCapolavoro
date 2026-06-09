<?php
// PAGINE/Articoli.php - Pagina che mostra tutti gli articoli con filtri e paginazione

require_once 'Header.php';
require_once __DIR__ . '/../CONFIG/Database.php';

$connessione = ottieni_connessione();

// Leggo i parametri di filtro dall'URL
// Esempio: Articoli.php?cat=Serie+A&country=Italia&q=juventus&page=2
$categoria_filtro = $_GET['cat']     ?? '';
$paese_filtro     = $_GET['country'] ?? '';
$ricerca_filtro   = $_GET['q']       ?? '';
$pagina           = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_pagina       = 12;
$offset           = ($pagina - 1) * $per_pagina; // salto le prime N righe per la paginazione

// Costruisco la query dinamicamente aggiungendo i WHERE in base ai filtri attivi
// SQL_CALC_FOUND_ROWS fa sì che MySQL conti il totale SENZA il LIMIT, utile per la paginazione
$query  = "SELECT SQL_CALC_FOUND_ROWS a.*, u.username, u.foto_profilo
           FROM articoli a
           JOIN utenti u ON a.autore_id = u.id
           WHERE a.is_approvato = TRUE";
$params = [];
$tipi   = "";

if (!empty($categoria_filtro)) {
    $query   .= " AND a.categoria = ?";
    $params[] = $categoria_filtro;
    $tipi    .= "s";
}

if (!empty($paese_filtro)) {
    $query   .= " AND a.paese = ?";
    $params[] = $paese_filtro;
    $tipi    .= "s";
}

// LIKE con % cerca la sottostringa all'interno del campo
if (!empty($ricerca_filtro)) {
    $query   .= " AND (a.titolo LIKE ? OR a.contenuto LIKE ? OR a.anteprima LIKE ?)";
    $termine  = "%$ricerca_filtro%";
    $params[] = $termine;
    $params[] = $termine;
    $params[] = $termine;
    $tipi    .= "sss";
}

$query   .= " ORDER BY a.data_pubblicazione DESC LIMIT ? OFFSET ?";
$params[] = $per_pagina;
$params[] = $offset;
$tipi    .= "ii";

// Preparo ed eseguo la query con bind_param per sicurezza (anti SQL injection)
$stmt = $connessione->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($tipi, ...$params); // ... (splat) passa l'array come argomenti separati
}
$stmt->execute();
$risultato = $stmt->get_result();

// FOUND_ROWS() restituisce il totale senza il LIMIT (grazie a SQL_CALC_FOUND_ROWS)
$tot_risultato = $connessione->query("SELECT FOUND_ROWS()");
$totale_righe  = $tot_risultato->fetch_array()[0];
$totale_pagine = ceil($totale_righe / $per_pagina);

// Dati per la sidebar
$statistiche_sidebar = [
    'totale'   => $totale_righe,
    'categorie' => $connessione->query("SELECT categoria, COUNT(*) as conteggio FROM articoli WHERE is_approvato = TRUE GROUP BY categoria ORDER BY conteggio DESC")->fetch_all(MYSQLI_ASSOC),
    'popolari'  => $connessione->query("SELECT * FROM articoli WHERE is_approvato = TRUE ORDER BY likes DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC)
];

$connessione->close();
?>
<div class="container">
    <div class="articles-header">
        <h1 class="section-title">
            <?php
            if (!empty($categoria_filtro))     echo "Articoli: " . htmlspecialchars($categoria_filtro);
            elseif (!empty($paese_filtro))     echo "Articoli: " . htmlspecialchars($paese_filtro);
            elseif (!empty($ricerca_filtro))   echo "Risultati per: \"" . htmlspecialchars($ricerca_filtro) . "\"";
            else                               echo "Tutti gli Articoli";
            ?>
        </h1>
        <div class="articles-stats">
            <div class="stat">
                <span class="stat-number"><?php echo $statistiche_sidebar['totale']; ?></span>
                <span class="stat-label">Articoli totali</span>
            </div>
        </div>
        <div class="filters-container">
            <div class="filter-group">
                <h3><i class="fas fa-filter"></i> Filtra per categoria</h3>
                <div class="filter-tags">
                    <a href="Articoli.php" class="filter-tag <?php echo empty($categoria_filtro) ? 'active' : ''; ?>">Tutte</a>
                    <?php foreach ($statistiche_sidebar['categorie'] as $cat): ?>
                        <a href="Articoli.php?cat=<?php echo urlencode($cat['categoria']); ?>"
                           class="filter-tag <?php echo $categoria_filtro == $cat['categoria'] ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($cat['categoria']); ?> (<?php echo $cat['conteggio']; ?>)
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (!empty($ricerca_filtro)): ?>
                <div class="search-results-info">
                    <p><i class="fas fa-search"></i> Hai cercato: <strong><?php echo htmlspecialchars($ricerca_filtro); ?></strong></p>
                    <a href="Articoli.php" class="clear-search">Cancella ricerca</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="articles-container">
        <?php if ($risultato->num_rows > 0): ?>
            <div class="articles-grid" id="grigliaArticoli">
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
                                // substr() taglia la stringa ai primi 150 caratteri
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
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <button class="like-btn btn-like"
                                                data-id-articolo="<?php echo $articolo['id']; ?>"
                                                data-path-api="../API/LikeHandler.php"
                                                title="Metti like">
                                            <i class="far fa-heart"></i>
                                        </button>
                                    <?php else: ?>
                                        <a href="Login.php" class="like-btn-guest" title="Accedi per mettere like">
                                            <i class="far fa-heart"></i>
                                        </a>
                                    <?php endif; ?>
                                    <span class="like-count conta-like"><?php echo $articolo['likes']; ?></span>
                                </div>
                            </div>
                            <div class="article-country">
                                <i class="fas fa-globe"></i> <?php echo htmlspecialchars($articolo['paese']); ?>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>

            <!-- Paginazione con link alle pagine precedente e successiva -->
            <?php if ($totale_pagine > 1): ?>
                <div class="pagination">
                    <?php if ($pagina > 1): ?>
                        <a href="Articoli.php?<?php $pp = $_GET; $pp['page'] = $pagina - 1; echo http_build_query($pp); ?>" class="page-link prev">
                            <i class="fas fa-chevron-left"></i> Precedente
                        </a>
                    <?php endif; ?>
                    <div class="page-numbers">
                        <?php
                        // Mostro al massimo 5 numeri di pagina centrati sulla pagina corrente
                        $inizio = max(1, $pagina - 2);
                        $fine   = min($totale_pagine, $pagina + 2);
                        for ($i = $inizio; $i <= $fine; $i++):
                        ?>
                            <a href="Articoli.php?<?php $pp = $_GET; $pp['page'] = $i; echo http_build_query($pp); ?>"
                               class="page-number <?php echo $i == $pagina ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                    <?php if ($pagina < $totale_pagine): ?>
                        <a href="Articoli.php?<?php $pp = $_GET; $pp['page'] = $pagina + 1; echo http_build_query($pp); ?>" class="page-link next">
                            Successivo <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="no-articles">
                <i class="fas fa-newspaper" style="font-size:60px;margin-bottom:20px;"></i>
                <h3>Nessun articolo trovato</h3>
                <p>
                    <?php if (!empty($categoria_filtro) || !empty($paese_filtro) || !empty($ricerca_filtro)): ?>
                        Prova a rimuovere i filtri o a cercare qualcos'altro.
                    <?php else: ?>
                        Non ci sono ancora articoli pubblicati. Torna più tardi!
                    <?php endif; ?>
                </p>
                <a href="Articoli.php" class="btn-view-all">Vedi tutti gli articoli</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Sidebar destra con articoli popolari e statistiche -->
    <aside class="articles-sidebar">
        <div class="sidebar-widget">
            <h3><i class="fas fa-fire"></i> Articoli più popolari</h3>
            <div class="popular-articles">
                <?php foreach ($statistiche_sidebar['popolari'] as $indice => $popolare): ?>
                    <div class="popular-article">
                        <span class="popular-rank"><?php echo $indice + 1; ?></span>
                        <div class="popular-content">
                            <h4><a href="Articolo.php?id=<?php echo $popolare['id']; ?>"><?php echo htmlspecialchars($popolare['titolo']); ?></a></h4>
                            <div class="popular-meta">
                                <span><i class="far fa-heart"></i> <?php echo $popolare['likes']; ?></span>
                                <span><i class="far fa-calendar"></i> <?php echo date('d/m/Y', strtotime($popolare['data_pubblicazione'])); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Barre proporzionali per ogni categoria -->
        <div class="sidebar-widget">
            <h3><i class="fas fa-chart-pie"></i> Statistiche per categoria</h3>
            <div class="category-stats">
                <?php foreach ($statistiche_sidebar['categorie'] as $cat): ?>
                    <div class="category-stat">
                        <span class="category-name"><?php echo htmlspecialchars($cat['categoria']); ?></span>
                        <div class="category-bar">
                            <div class="category-fill"
                                 style="width:<?php echo min(100, ($cat['conteggio'] / max(1, $statistiche_sidebar['totale']) * 100)); ?>%">
                            </div>
                        </div>
                        <span class="category-count"><?php echo $cat['conteggio']; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin'): ?>
            <div class="sidebar-widget">
                <h3><i class="fas fa-shield-alt"></i> Azioni amministrative</h3>
                <div class="admin-actions">
                    <a href="ScriviArticolo.php"    class="admin-action"><i class="fas fa-edit"></i>       Scrivi nuovo articolo</a>
                    <a href="admin/Moderazione.php" class="admin-action"><i class="fas fa-comments"></i>   Moderazione commenti</a>
                    <a href="admin/dashboard.php"   class="admin-action"><i class="fas fa-chart-line"></i> Dashboard admin</a>
                </div>
            </div>
        <?php endif; ?>
    </aside>
</div>

<?php require_once 'Footer.php'; ?>
