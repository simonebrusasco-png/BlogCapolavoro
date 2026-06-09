<?php
// PAGINE/profilo.php - Pagina del profilo utente

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Solo gli utenti loggati possono vedere il profilo
if (!isset($_SESSION['user_id'])) {
    header('Location: Login.php');
    exit();
}

require_once 'Header.php';
require_once __DIR__ . '/../CONFIG/Database.php';

$connessione = ottieni_connessione();
$id_utente   = $_SESSION['user_id'];

// Leggo tutti i dati dell'utente dal database
$stmt = $connessione->prepare("SELECT * FROM utenti WHERE id = ?");
$stmt->bind_param("i", $id_utente);
$stmt->execute();
$utente = $stmt->get_result()->fetch_assoc();

// Leggo le statistiche: quanti commenti ha scritto e quanti like ha dato
// Uso sub-query con COUNT(*) per ogni statistica in una sola query
$stmt_stats = $connessione->prepare(
    "SELECT
        (SELECT COUNT(*) FROM commenti       WHERE autore_id = ?) as commenti_scritti,
        (SELECT COUNT(*) FROM likes_articoli WHERE utente_id = ?) as likes_dati"
);
$stmt_stats->bind_param("ii", $id_utente, $id_utente);
$stmt_stats->execute();
$statistiche = $stmt_stats->get_result()->fetch_assoc();

// Seleziono gli ultimi 5 commenti dell'utente con il titolo dell'articolo commentato
$stmt_commenti = $connessione->prepare(
    "SELECT c.*, a.titolo, a.id as id_articolo
     FROM commenti c
     JOIN articoli a ON c.articolo_id = a.id
     WHERE c.autore_id = ?
     ORDER BY c.data_creazione DESC
     LIMIT 5"
);
$stmt_commenti->bind_param("i", $id_utente);
$stmt_commenti->execute();
$commenti_recenti = $stmt_commenti->get_result();

$connessione->close();
?>

<div class="container">
    <div class="profile-container">

        <!-- Intestazione profilo con avatar -->
        <div class="profile-header">
            <div class="profile-avatar">
                <img src="../IMG/<?php echo htmlspecialchars($utente['foto_profilo']); ?>"
                     alt="<?php echo htmlspecialchars($utente['username']); ?>"
                     class="profile-avatar-img img-avatar-profilo"
                     onerror="this.src='../IMG/default-avatar.jpg'">
                <div class="avatar-actions">
                    <!-- Il pulsante cambia avatar chiama la funzione cambiaAvatar() in Main.js -->
                    <button class="btn-change-avatar btn-cambia-avatar" onclick="cambiaAvatar()" title="Cambia avatar"
                        data-vecchio-avatar="<?php echo htmlspecialchars($utente['foto_profilo']); ?>"
                        data-base-api="../">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
            </div>

            <div class="profile-info">
                <h1 class="profile-name"><?php echo htmlspecialchars($utente['username']); ?></h1>
                <p class="profile-email">
                    <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($utente['email']); ?>
                </p>
                <p class="profile-role">
                    <span class="role-badge role-<?php echo htmlspecialchars($utente['ruolo']); ?>">
                        <i class="fas fa-user-tag"></i> <?php echo ucfirst($utente['ruolo']); ?>
                    </span>
                </p>
                <p class="profile-date">
                    <i class="fas fa-calendar-alt"></i>
                    Membro dal <?php echo date('d/m/Y', strtotime($utente['data_registrazione'])); ?>
                </p>
                <?php if ($utente['ultimo_login']): ?>
                    <p class="profile-date">
                        <i class="fas fa-sign-in-alt"></i>
                        Ultimo accesso: <?php echo date('d/m/Y H:i', strtotime($utente['ultimo_login'])); ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="profile-actions">
                <a href="impostazioni.php" class="btn-settings">
                    <i class="fas fa-cog"></i> Impostazioni
                </a>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <a href="admin/dashboard.php" class="btn-settings" style="background:rgba(201,52,242,0.15);border-color:var(--primary-purple);color:var(--primary-purple);">
                        <i class="fas fa-shield-alt"></i> Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Statistiche -->
        <div class="profile-stats">
            <h2 class="section-title">Le mie statistiche</h2>
            <div class="stats-grid stats-two">
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#2E3DF3,#C934F2);">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Commenti scritti</h3>
                        <span class="stat-number"><?php echo intval($statistiche['commenti_scritti']); ?></span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#ff4757,#C934F2);">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Likes dati</h3>
                        <span class="stat-number"><?php echo intval($statistiche['likes_dati']); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenuto principale: commenti recenti + informazioni personali -->
        <div class="profile-main">
            <!-- Ultimi commenti scritti -->
            <div class="profile-section">
                <div class="section-header">
                    <h3><i class="fas fa-comments"></i> I miei commenti recenti</h3>
                </div>
                <?php if ($commenti_recenti->num_rows > 0): ?>
                    <div class="comments-list">
                        <?php while ($commento = $commenti_recenti->fetch_assoc()): ?>
                            <div class="comment-item">
                                <div class="comment-header">
                                    <div class="comment-article">
                                        <i class="fas fa-newspaper"></i>
                                        <a href="Articolo.php?id=<?php echo $commento['id_articolo']; ?>">
                                            <?php echo htmlspecialchars($commento['titolo']); ?>
                                        </a>
                                    </div>
                                    <span class="comment-date">
                                        <?php echo date('d/m/Y H:i', strtotime($commento['data_creazione'])); ?>
                                    </span>
                                </div>
                                <div class="comment-content">
                                    <?php echo nl2br(htmlspecialchars($commento['commento'])); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-comment-slash"></i>
                        <p>Non hai ancora scritto commenti.<br>
                           <a href="Articoli.php">Sfoglia gli articoli</a> e partecipa alla discussione!
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Scheda informazioni personali (sidebar) -->
            <aside class="profile-aside">
                <div class="sidebar-widget">
                    <h3><i class="fas fa-id-card"></i> Informazioni personali</h3>
                    <div class="personal-info">
                        <div class="info-row">
                            <span class="info-label">Nome</span>
                            <span class="info-value"><?php echo htmlspecialchars($utente['nome'] ?? '—'); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Cognome</span>
                            <span class="info-value"><?php echo htmlspecialchars($utente['cognome'] ?? '—'); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Email</span>
                            <span class="info-value" style="word-break:break-all;"><?php echo htmlspecialchars($utente['email']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Username</span>
                            <span class="info-value"><?php echo htmlspecialchars($utente['username']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Ruolo</span>
                            <span class="info-value">
                                <span class="role-badge role-<?php echo htmlspecialchars($utente['ruolo']); ?>" style="font-size:12px;padding:3px 10px;">
                                    <?php echo ucfirst($utente['ruolo']); ?>
                                </span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Membro dal</span>
                            <span class="info-value"><?php echo date('d/m/Y', strtotime($utente['data_registrazione'])); ?></span>
                        </div>
                    </div>
                    <a href="impostazioni.php" class="btn-edit-profile">
                        <i class="fas fa-edit"></i> Modifica profilo
                    </a>
                </div>
            </aside>
        </div>

    </div>
</div>

<?php require_once 'Footer.php'; ?>
