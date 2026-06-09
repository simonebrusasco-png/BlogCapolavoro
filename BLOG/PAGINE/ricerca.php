<?php
// PAGINE/ricerca.php - Pagina di ricerca con autocomplete avanzato

require_once 'Header.php';

$query_ricerca = isset($_GET['q']) ? trim($_GET['q']) : '';
$tipo_ricerca = isset($_GET['type']) ? $_GET['type'] : 'all';
$categoria_ricerca = isset($_GET['cat']) ? $_GET['cat'] : '';
$data_ricerca = isset($_GET['date']) ? $_GET['date'] : '';

require_once __DIR__ . '/../CONFIG/Database.php';
$connessione = ottieni_connessione();

// Configurazione ricerca
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Funzione per ricerca fuzzy
function fuzzySearch($connessione, $query, $type = 'all', $category = '', $date = '', $limit, $offset) {
    $like_query = "%" . $query . "%";
    
    // Costruzione query base
    $query = "SELECT SQL_CALC_FOUND_ROWS a.*, 
                   u.username, 
                   u.foto_profilo,
                   0 as relevance
            FROM articoli a 
            JOIN utenti u ON a.autore_id = u.id 
            WHERE a.is_approvato = TRUE";
    
    $params = [];
    $types = "";
    
    // Aggiungi termino LIKE per migliorare i risultati
    $query .= " AND (a.titolo LIKE ? OR a.contenuto LIKE ? OR a.anteprima LIKE ?)";
    $params[] = $like_query;
    $params[] = $like_query;
    $params[] = $like_query;
    $types .= "sss";
    
    // Filtri aggiuntivi
    
    if (!empty($category) && $category !== 'all') {
        $query .= " AND a.categoria = ?";
        $params[] = $category;
        $types .= "s";
    }
    
    if (!empty($date)) {
        if ($date === 'today') {
            $query .= " AND DATE(a.data_pubblicazione) = CURDATE()";
        } elseif ($date === 'week') {
            $query .= " AND a.data_pubblicazione >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        } elseif ($date === 'month') {
            $query .= " AND a.data_pubblicazione >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        } elseif ($date === 'year') {
            $query .= " AND a.data_pubblicazione >= DATE_SUB(NOW(), INTERVAL 365 DAY)";
        }
    }
    
    // Ordinamento per rilevanza e data
    $query .= " ORDER BY relevance DESC, a.data_pubblicazione DESC 
              LIMIT ? OFFSET ?";
    
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";
    
    // Preparazione ed esecuzione
    $stmt = $connessione->prepare($query);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $risultato = $stmt->get_result();
        
        // Totale risultati per paginazione
        $total_sql = "SELECT FOUND_ROWS()";
        $tot_risultato = $connessione->query($total_sql);
        $totale_righe = $tot_risultato->fetch_array()[0];
        
        return [
            'result' => $risultato,
            'total' => $totale_righe
        ];
    }
    
    return ['result' => false, 'total' => 0];
}

// Ricerca suggerimenti per autocomplete
function getSearchSuggestions($connessione, $query) {
    $like_query = $query . '%';
    
    $suggerimenti = [];
    
    // Suggerimenti da titoli
    $title_sql = "SELECT DISTINCT titolo as text, 'titolo' as type 
                  FROM articoli 
                  WHERE titolo LIKE ? AND is_approvato = TRUE 
                  LIMIT 5";
    $stmt = $connessione->prepare($title_sql);
    $stmt->bind_param("s", $like_query);
    $stmt->execute();
    $title_results = $stmt->get_result();
    while ($row = $title_results->fetch_assoc()) {
        $suggerimenti[] = $row;
    }
    
    // Suggerimenti da categorie
    $cat_sql = "SELECT DISTINCT categoria as text, 'categoria' as type 
                FROM articoli 
                WHERE categoria LIKE ? 
                LIMIT 3";
    $stmt = $connessione->prepare($cat_sql);
    $stmt->bind_param("s", $like_query);
    $stmt->execute();
    $cat_results = $stmt->get_result();
    while ($row = $cat_results->fetch_assoc()) {
        $suggerimenti[] = $row;
    }
    
    return $suggerimenti;
}

// Esecuzione ricerca se c'è query
if (!empty($query_ricerca)) {
    $search_result = fuzzySearch($connessione, $query_ricerca, $tipo_ricerca, $categoria_ricerca, $data_ricerca, $limit, $offset);
    $results = $search_result['result'];
    $totale_righe = $search_result['total'];
    $totale_pagine = ceil($totale_righe / $limit);
    
    // Suggerimenti per ricerca correlata
    $suggerimenti = getSearchSuggestions($connessione, $query_ricerca);
    
    // Statistiche ricerca
    $stats = [
        'total' => $totale_righe,
        'categories' => $connessione->query("SELECT DISTINCT categoria FROM articoli WHERE is_approvato = TRUE ORDER BY categoria")->fetch_all(MYSQLI_ASSOC),
        'popular_searches' => ($r = @$connessione->query("SELECT query, COUNT(*) as count FROM log_ricerche GROUP BY query ORDER BY count DESC LIMIT 5")) ? $r->fetch_all(MYSQLI_ASSOC) : []
    ];
    
    // Log della ricerca
    if (!isset($_GET['autocomplete'])) {
        $log_sql = "INSERT INTO log_ricerche (query, utente_id, indirizzo_ip) VALUES (?, ?, ?)";
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : NULL;
        $ip_address = $_SERVER['REMOTE_ADDR'];
        
        $stmt = $connessione->prepare($log_sql);
        if ($stmt) {
            $stmt->bind_param("sis", $query_ricerca, $id_utente, $ip_address);
            $stmt->execute();
        }
    }
} else {
    $results = false;
    $totale_righe = 0;
    $totale_pagine = 0;
    $suggerimenti = [];
    $stats = ['total' => 0, 'categories' => [], 'popular_searches' => []];
}

$connessione->close();
?>
<div class="container">
    <!-- Header ricerca -->
    <div class="search-header">
        <h1 class="section-title">
            <i class="fas fa-search"></i> Ricerca
        </h1>
        
        <!-- Form di ricerca avanzata -->
        <div class="advanced-search-form">
            <form method="GET" action="" id="searchForm">
                <div class="search-input-group">
                    <div class="search-input-container">
                        <input type="text" 
                               name="q" 
                               id="searchInput" 
                               value="<?php echo htmlspecialchars($query_ricerca); ?>" 
                               placeholder="Cosa stai cercando? (es: Juventus, Serie A, Champions...)"
                               autocomplete="off"
                               class="search-main-input">
                        <button type="submit" class="search-submit-btn">
                            <i class="fas fa-search"></i>
                        </button>
                        <div id="searchSuggestions" class="search-suggestions"></div>
                    </div>
                    
                    <div class="search-options">
                        <div class="search-option">
                            <label for="searchType">
                                <i class="fas fa-filter"></i> Tipo ricerca:
                            </label>
                            <select name="type" id="searchType">
                                <option value="all"   <?php echo $tipo_ricerca === 'all'     ? 'selected' : ''; ?>>Tutto</option>
                                <option value="title" <?php echo $tipo_ricerca === 'title'   ? 'selected' : ''; ?>>Solo titoli</option>
                                <option value="content" <?php echo $tipo_ricerca === 'content' ? 'selected' : ''; ?>>Solo contenuti</option>
                            </select>
                        </div>
                        
                        <div class="search-option">
                            <label for="searchCategory">
                                <i class="fas fa-tag"></i> Categoria:
                            </label>
                            <select name="cat" id="searchCategory">
                                <option value="all" <?php echo empty($categoria_ricerca) || $categoria_ricerca === 'all' ? 'selected' : ''; ?>>Tutte le categorie</option>
                                <?php if (!empty($stats['categories'])): ?>
                                    <?php foreach($stats['categories'] as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat['categoria']); ?>" 
                                                <?php echo $categoria_ricerca === $cat['categoria'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['categoria']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="search-option">
                            <label for="searchDate">
                                <i class="fas fa-calendar"></i> Periodo:
                            </label>
                            <select name="date" id="searchDate">
                                <option value="" <?php echo empty($data_ricerca) ? 'selected' : ''; ?>>Tutto il tempo</option>
                                <option value="today" <?php echo $data_ricerca === 'today' ? 'selected' : ''; ?>>Oggi</option>
                                <option value="week" <?php echo $data_ricerca === 'week' ? 'selected' : ''; ?>>Ultima settimana</option>
                                <option value="month" <?php echo $data_ricerca === 'month' ? 'selected' : ''; ?>>Ultimo mese</option>
                                <option value="year" <?php echo $data_ricerca === 'year' ? 'selected' : ''; ?>>Ultimo anno</option>
                            </select>
                        </div>
                        
                        <button type="button" class="btn-clear-search" onclick="clearSearch()">
                            <i class="fas fa-times"></i> Pulisci
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Statistiche ricerca -->
        <?php if (!empty($query_ricerca)): ?>
            <div class="search-stats">
                <div class="stat">
                    <span class="stat-number"><?php echo $totale_righe; ?></span>
                    <span class="stat-label">risultati per "<?php echo htmlspecialchars($query_ricerca); ?>"</span>
                </div>
                
                <?php if (!empty($suggerimenti)): ?>
                    <div class="search-suggestions-box">
                        <h4><i class="fas fa-lightbulb"></i> Potresti cercare anche:</h4>
                        <div class="suggestions-list">
                            <?php foreach($suggerimenti as $suggestion): ?>
                                <a href="ricerca.php?q=<?php echo urlencode($suggestion['text']); ?>&type=<?php echo $suggestion['type']; ?>" 
                                   class="suggestion-tag">
                                    <?php echo htmlspecialchars($suggestion['text']); ?>
                                    <span class="suggestion-type"><?php echo $suggestion['type']; ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Risultati ricerca -->
    <div class="search-results-container">
        <?php if (!empty($query_ricerca)): ?>
            <?php if ($results && $results->num_rows > 0): ?>
                <div class="search-results-grid">
                    <?php while($articolo = $results->fetch_assoc()): ?>
                        <article class="article-card search-result-card">
                            <div class="article-image">
                                <img src="../IMG/<?php echo htmlspecialchars($articolo['immagine_copertina']); ?>" 
                                     alt="<?php echo htmlspecialchars($articolo['titolo']); ?>"
                                     onerror="this.src='../IMG/default-article.jpg'">
                                <span class="article-category"><?php echo htmlspecialchars($articolo['categoria']); ?></span>
                            </div>
                            <div class="article-content">
                                <h3 class="article-title">
                                    <a href="Articolo.php?id=<?php echo $articolo['id']; ?>">
                                        <?php 
                                        $title = htmlspecialchars($articolo['titolo']);
                                        // Evidenzia il termine cercato nel titolo
                                        echo highlightText($title, $query_ricerca);
                                        ?>
                                    </a>
                                </h3>
                                
                                <div class="search-snippet">
                                    <?php 
                                    $content = htmlspecialchars($articolo['contenuto']);
                                    $snippet = getSearchSnippet($content, $query_ricerca, 200);
                                    echo highlightText($snippet, $query_ricerca);
                                    ?>
                                </div>
                                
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
                                    <div class="article-relevance">
                                        <i class="fas fa-signal"></i>
                                        Rilevanza: <?php echo round($articolo['relevance'], 2); ?>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
                
                <!-- Paginazione -->
                <?php if ($totale_pagine > 1): ?>
                    <div class="search-pagination">
                        <?php if ($page > 1): ?>
                            <a href="ricerca.php?<?php 
                                $query = $_GET;
                                $query['page'] = $page - 1;
                                echo http_build_query($query);
                            ?>" class="page-link prev">
                                <i class="fas fa-chevron-left"></i> Precedente
                            </a>
                        <?php endif; ?>
                        
                        <div class="page-numbers">
                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($totale_pagine, $page + 2);
                            
                            for ($i = $start; $i <= $end; $i++):
                            ?>
                                <a href="ricerca.php?<?php 
                                    $query = $_GET;
                                    $query['page'] = $i;
                                    echo http_build_query($query);
                                ?>" class="page-number <?php echo $i == $page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                        </div>
                        
                        <?php if ($page < $totale_pagine): ?>
                            <a href="ricerca.php?<?php 
                                $query = $_GET;
                                $query['page'] = $page + 1;
                                echo http_build_query($query);
                            ?>" class="page-link next">
                                Successivo <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search" style="font-size: 60px; margin-bottom: 20px;"></i>
                    <h3>Nessun risultato trovato</h3>
                    <p>Prova a:</p>
                    <ul class="search-tips">
                        <li>Controllare gli errori di battitura</li>
                        <li>Usare parole più generiche</li>
                        <li>Prova a cercare con meno parole chiave</li>
                        <li>Usa i filtri per affinare la ricerca</li>
                    </ul>
                    
                    <?php if (!empty($stats['popular_searches'])): ?>
                        <div class="popular-searches">
                            <h4>Ricerche più popolari:</h4>
                            <div class="popular-tags">
                                <?php foreach($stats['popular_searches'] as $popular): ?>
                                    <a href="ricerca.php?q=<?php echo urlencode($popular['query']); ?>" class="popular-tag">
                                        <?php echo htmlspecialchars($popular['query']); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="search-intro">
                <div class="intro-content">
                    <i class="fas fa-search fa-4x"></i>
                    <h3>Cerca nel blog</h3>
                    <p>Inserisci una parola chiave per cercare tra tutti gli articoli del blog.</p>
                    
                    <div class="search-examples">
                        <h4>Esempi di ricerca:</h4>
                        <div class="example-tags">
                            <a href="ricerca.php?q=Serie A" class="example-tag">Serie A</a>
                            <a href="ricerca.php?q=Juventus" class="example-tag">Juventus</a>
                            <a href="ricerca.php?q=Champions League" class="example-tag">Champions League</a>
                            <a href="ricerca.php?q=calciomercato" class="example-tag">Calciomercato</a>
                            <a href="ricerca.php?q=Italia" class="example-tag">Nazionale italiana</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Sidebar con statistiche e aiuto -->
    <aside class="search-sidebar">
        <div class="sidebar-widget">
            <h3><i class="fas fa-chart-line"></i> Statistiche ricerca</h3>
            <div class="search-statistics">
                <div class="stat-item">
                    <span class="stat-label">Articoli totali</span>
                    <span class="stat-value"><?php echo $stats['total']; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Categorie disponibili</span>
                    <span class="stat-value"><?php echo count($stats['categories']); ?></span>
                </div>
                <?php if (!empty($query_ricerca)): ?>
                    <div class="stat-item">
                        <span class="stat-label">Risultati trovati</span>
                        <span class="stat-value"><?php echo $totale_righe; ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="sidebar-widget">
            <h3><i class="fas fa-question-circle"></i> Suggerimenti ricerca</h3>
            <div class="search-tips-widget">
                <p><strong>Usa le virgolette</strong> per frasi esatte</p>
                <p><strong>Usa OR</strong> per cercare alternative</p>
                <p><strong>Usa -</strong> per escludere termini</p>
                <p><strong>Usa *</strong> per il completamento automatico</p>
            </div>
        </div>
        
        <div class="sidebar-widget">
            <h3><i class="fas fa-history"></i> Ricerche recenti</h3>
            <div class="recent-searches" id="recentSearches">
                <!-- Caricato via JavaScript -->
            </div>
        </div>
    </aside>
</div>

<?php 
// Funzioni di utilità
function highlightText($text, $search) {
    if (empty($search)) return $text;
    
    $words = explode(' ', $search);
    foreach ($words as $word) {
        if (strlen($word) > 2) {
            $pattern = '/(' . preg_quote($word, '/') . ')/i';
            $replacement = '<span class="highlight">$1</span>';
            $text = preg_replace($pattern, $replacement, $text);
        }
    }
    return $text;
}

function getSearchSnippet($content, $search, $length = 200) {
    if (empty($search)) {
        return substr($content, 0, $length) . '...';
    }
    
    $words = explode(' ', $search);
    $position = false;
    
    // Cerca la prima occorrenza di una parola della ricerca
    foreach ($words as $word) {
        if (strlen($word) > 2) {
            $pos = stripos($content, $word);
            if ($pos !== false && ($position === false || $pos < $position)) {
                $position = $pos;
            }
        }
    }
    
    if ($position !== false) {
        $start = max(0, $position - 50);
        $snippet = substr($content, $start, $length);
        
        // Assicurati che il snippet inizi con una parola intera
        if ($start > 0) {
            $first_space = strpos($snippet, ' ');
            if ($first_space !== false) {
                $snippet = substr($snippet, $first_space);
            }
        }
        
        return '...' . $snippet . '...';
    }
    
    return substr($content, 0, $length) . '...';
}
?>

<?php 
require_once 'Footer.php'; 
?>