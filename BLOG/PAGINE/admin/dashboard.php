<?php
// PAGINE/admin/dashboard.php - Dashboard amministrativa

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../../index.php');
    exit();
}

$paginaAdmin = true;
require_once '../Header.php';

require_once __DIR__ . '/../../CONFIG/Database.php';
$connessione = ottieni_connessione();

// Statistiche generali
$stats = [];

// Statistiche utenti
$stats['total_users'] = $connessione->query("SELECT COUNT(*) as count FROM utenti")->fetch_assoc()['count'];
// Conto tutti gli utenti e poi divido in attivi/bannati in PHP
// per evitare di riferirmi a un nome di colonna che potrebbe variare
$tutti_utenti = $connessione->query("SELECT * FROM utenti")->fetch_all(MYSQLI_ASSOC);
$colonnaB = isset($tutti_utenti[0]['is_banned']) ? 'is_banned' : (isset($tutti_utenti[0]['is_bannato']) ? 'is_bannato' : null);
$stats['active_users'] = count(array_filter($tutti_utenti, fn($u) => $colonnaB ? !$u[$colonnaB] : true));
$stats['banned_users'] = count(array_filter($tutti_utenti, fn($u) => $colonnaB && $u[$colonnaB]));
$stats['new_users_today'] = $connessione->query("SELECT COUNT(*) as count FROM utenti WHERE DATE(data_registrazione) = CURDATE()")->fetch_assoc()['count'];

// Statistiche articoli
$stats['total_articles'] = $connessione->query("SELECT COUNT(*) as count FROM articoli")->fetch_assoc()['count'];
$stats['published_articles'] = $connessione->query("SELECT COUNT(*) as count FROM articoli WHERE is_approvato = TRUE")->fetch_assoc()['count'];
$stats['articles_today'] = $connessione->query("SELECT COUNT(*) as count FROM articoli WHERE DATE(data_pubblicazione) = CURDATE()")->fetch_assoc()['count'];

// Statistiche commenti
$stats['total_comments'] = $connessione->query("SELECT COUNT(*) as count FROM commenti")->fetch_assoc()['count'];
$stats['pending_comments'] = $connessione->query("SELECT COUNT(*) as count FROM commenti WHERE is_approvato = FALSE")->fetch_assoc()['count'];
$stats['comments_today'] = $connessione->query("SELECT COUNT(*) as count FROM commenti WHERE DATE(data_creazione) = CURDATE()")->fetch_assoc()['count'];

// Statistiche likes
$stats['total_likes'] = $connessione->query("SELECT COUNT(*) as count FROM likes_articoli")->fetch_assoc()['count'];
$stats['likes_today'] = $connessione->query("SELECT COUNT(*) as count FROM likes_articoli WHERE DATE(data_like) = CURDATE()")->fetch_assoc()['count'];

// Articoli più popolari
$articoli_popolari = $connessione->query("SELECT a.*, u.username FROM articoli a JOIN utenti u ON a.autore_id = u.id ORDER BY a.likes DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Utenti più attivi
$utenti_attivi = $connessione->query("SELECT u.*, COUNT(a.id) as article_count FROM utenti u LEFT JOIN articoli a ON u.id = a.autore_id GROUP BY u.id ORDER BY article_count DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

// Ultimi commenti
$commenti_recenti = $connessione->query("SELECT c.*, u.username, a.titolo FROM commenti c JOIN utenti u ON c.autore_id = u.id JOIN articoli a ON c.articolo_id = a.id ORDER BY c.data_creazione DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

$connessione->close();
?>
<div class="container">
    <div class="admin-dashboard">
        <!-- Header dashboard -->
        <div class="dashboard-header">
            <h1 class="section-title">
                <i class="fas fa-tachometer-alt"></i> Dashboard Amministrativa
            </h1>
            <div class="dashboard-welcome">
                <p>Benvenuto, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></p>
                <span class="admin-badge">
                    <i class="fas fa-shield-alt"></i> Amministratore
                </span>
            </div>
        </div>
        
        <!-- Statistiche principali -->
        <div class="dashboard-stats">
            <div class="stats-grid">
                <!-- Statistiche utenti -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(201, 52, 242, 0.2);">
                        <i class="fas fa-users" style="color: var(--primary-purple);"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Utenti</h3>
                        <div class="stat-numbers">
                            <span class="stat-main"><?php echo $stats['total_users']; ?></span>
                            <span class="stat-detail">
                                <?php echo $stats['active_users']; ?> attivi | 
                                <?php echo $stats['banned_users']; ?> bannati
                            </span>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-user-plus"></i> +<?php echo $stats['new_users_today']; ?> oggi
                        </div>
                    </div>
                </div>
                
                <!-- Statistiche articoli -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(46, 61, 243, 0.2);">
                        <i class="fas fa-newspaper" style="color: var(--secondary-blue);"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Articoli</h3>
                        <div class="stat-numbers">
                            <span class="stat-main"><?php echo $stats['total_articles']; ?></span>
                            <span class="stat-detail">
                                <?php echo $stats['published_articles']; ?> pubblicati
                            </span>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-chart-line"></i> +<?php echo $stats['articles_today']; ?> oggi
                        </div>
                    </div>
                </div>
                
                <!-- Statistiche commenti -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(167, 252, 221, 0.2);">
                        <i class="fas fa-comments" style="color: var(--accent-mint);"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Commenti</h3>
                        <div class="stat-numbers">
                            <span class="stat-main"><?php echo $stats['total_comments']; ?></span>
                            <span class="stat-detail">
                                <?php echo $stats['pending_comments']; ?> da moderare
                            </span>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-comment-medical"></i> +<?php echo $stats['comments_today']; ?> oggi
                        </div>
                    </div>
                </div>
                
                <!-- Statistiche likes -->
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(255, 71, 87, 0.2);">
                        <i class="fas fa-heart" style="color: #ff4757;"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Likes</h3>
                        <div class="stat-numbers">
                            <span class="stat-main"><?php echo $stats['total_likes']; ?></span>
                            <span class="stat-detail">
                                Totale likes su tutti gli articoli
                            </span>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-heartbeat"></i> +<?php echo $stats['likes_today']; ?> oggi
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Contenuto dashboard -->
        <div class="dashboard-content">

            <!-- Articoli più popolari -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h3><i class="fas fa-fire"></i> Articoli più popolari</h3>
                    <a href="../Articoli.php" class="view-all">Vedi tutti</a>
                </div>
                
                <div class="popular-list">
                    <?php foreach ($articoli_popolari as $indice => $articolo): ?>
                        <div class="popular-item">
                            <span class="popular-rank"><?php echo $indice + 1; ?></span>
                            <div class="popular-info">
                                <h4>
                                    <a href="../Articolo.php?id=<?php echo $articolo['id']; ?>">
                                        <?php echo htmlspecialchars($articolo['titolo']); ?>
                                    </a>
                                </h4>
                                <div class="popular-details">
                                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($articolo['username']); ?></span>
                                    <span><i class="fas fa-heart"></i> <?php echo $articolo['likes']; ?> likes</span>
                                    <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($articolo['data_pubblicazione'])); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Ultimi commenti -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h3><i class="fas fa-comment-dots"></i> Ultimi commenti</h3>
                    <a href="Moderazione.php" class="view-all">Modera tutti</a>
                </div>
                
                <?php if (count($commenti_recenti) > 0): ?>
                    <div class="comments-list">
                        <?php foreach ($commenti_recenti as $commento): ?>
                            <div class="comment-item">
                                <div class="comment-header">
                                    <div class="comment-author">
                                        <i class="fas fa-user-circle"></i>
                                        <span><?php echo htmlspecialchars($commento['username']); ?></span>
                                    </div>
                                    <span class="comment-date">
                                        <?php echo date('d/m/Y H:i', strtotime($commento['data_creazione'])); ?>
                                    </span>
                                </div>
                                <div class="comment-content">
                                    <?php echo nl2br(htmlspecialchars($commento['commento'])); ?>
                                </div>
                                <div class="comment-article">
                                    <i class="fas fa-newspaper"></i>
                                    <span>Articolo: <?php echo htmlspecialchars($commento['titolo']); ?></span>
                                </div>
                                <div class="comment-actions">
                                    <?php if (!$commento['is_approvato']): ?>
                                        <button class="btn-approve-comment" data-id-commento="<?php echo $commento['id']; ?>">
                                            <i class="fas fa-check"></i> Approva
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn-delete-comment" data-id-commento="<?php echo $commento['id']; ?>">
                                        <i class="fas fa-trash"></i> Elimina
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-comment-slash"></i>
                        <p>Nessun commento recente</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Utenti più attivi -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h3><i class="fas fa-user-check"></i> Utenti più attivi</h3>
                    <a href="gestione-utenti.php" class="view-all">Gestisci utenti</a>
                </div>
                
                <div class="users-list">
                    <?php foreach ($utenti_attivi as $utente): ?>
                        <div class="user-item">
                            <div class="user-avatar">
                                <img src="../../IMG/<?php echo htmlspecialchars($utente['foto_profilo']); ?>" 
                                     alt="<?php echo htmlspecialchars($utente['username']); ?>"
                                     onerror="this.src='../../IMG/default-avatar.jpg'">
                            </div>
                            <div class="user-info">
                                <h4><?php echo htmlspecialchars($utente['username']); ?></h4>
                                <div class="user-details">
                                    <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($utente['email']); ?></span>
                                    <span><i class="fas fa-newspaper"></i> <?php echo $utente['article_count']; ?> articoli</span>
                                    <span><i class="fas fa-user-tag"></i> <?php echo htmlspecialchars($utente['ruolo']); ?></span>
                                </div>
                            </div>
                            <div class="user-actions" style="display:flex;gap:8px;align-items:center;flex-shrink:0;">
                                <?php if ($utente['id'] != $_SESSION['user_id']): ?>
                                    <?php if ($colonnaB && !empty($utente[$colonnaB])): ?>
                                        <button class="btn-ban-user btn-unban-dash" data-user-id="<?php echo $utente['id']; ?>" data-action="unban_user"
                                            style="background:rgba(46,213,115,0.12);color:#2ed573;border:1px solid rgba(46,213,115,0.35);">
                                            <i class="fas fa-check"></i> Sbanna
                                        </button>
                                    <?php else: ?>
                                        <button class="btn-ban-user" data-user-id="<?php echo $utente['id']; ?>" data-action="ban_user">
                                            <i class="fas fa-ban"></i> Banna
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn-delete-user-dash" data-user-id="<?php echo $utente['id']; ?>"
                                        style="background:rgba(255,71,87,0.12);color:#ff4757;border:1px solid rgba(255,71,87,0.35);border-radius:8px;padding:6px 14px;font-size:13px;cursor:pointer;display:flex;align-items:center;gap:6px;transition:all 0.2s;">
                                        <i class="fas fa-trash"></i> Elimina
                                    </button>
                                <?php else: ?>
                                    <span style="font-size:12px;color:rgba(255,255,255,0.3);font-style:italic;">Tu</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Azioni rapide -->
        <div class="sidebar-widget">
            <h3>Azioni rapide</h3>
            <div class="admin-actions">
                <a href="../ScriviArticolo.php" class="admin-action">
                    <i class="fas fa-edit"></i> Scrivi articolo
                </a>
                <a href="Moderazione.php" class="admin-action">
                    <i class="fas fa-comments"></i> Modera commenti
                </a>
                <a href="gestione-utenti.php" class="admin-action">
                    <i class="fas fa-users-cog"></i> Gestisci utenti
                </a>
                <a href="gestione-articoli.php" class="admin-action">
                    <i class="fas fa-newspaper"></i> Gestisci articoli
                </a>
                <a href="backup.php" class="admin-action">
                    <i class="fas fa-database"></i> Backup database
                </a>
            </div>
        </div>
    </div>
</div>

<script src="../../JS/Admin.js"></script>
<?php 
require_once '../Footer.php'; 
?>