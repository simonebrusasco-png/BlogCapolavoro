<?php
// PAGINE/Articolo.php - Pagina di visualizzazione completa di un articolo

require_once 'Header.php';

// Se non viene passato l'ID nell'URL, torno alla home
if (!isset($_GET['id'])) {
    header('Location: ../index.php');
    exit();
}

require_once __DIR__ . '/../CONFIG/Database.php';
$connessione = ottieni_connessione();

// Leggo l'ID dall'URL: ?id=5 → intval lo converte in numero intero sicuro
$id_articolo = intval($_GET['id']);

// Seleziono l'articolo con JOIN per avere anche i dati dell'autore
$stmt = $connessione->prepare(
    "SELECT a.*, u.username, u.foto_profilo, u.id as id_autore
     FROM articoli a
     JOIN utenti u ON a.autore_id = u.id
     WHERE a.id = ? AND a.is_approvato = TRUE"
);
$stmt->bind_param("i", $id_articolo);
$stmt->execute();
$risultato = $stmt->get_result();

// Se l'articolo non esiste mostro un messaggio e esco
if ($risultato->num_rows === 0) {
    echo '<div class="container"><div class="no-articles"><p>Articolo non trovato</p></div></div>';
    require_once 'Footer.php';
    exit();
}

$articolo = $risultato->fetch_assoc();

// Seleziono i commenti dell'articolo: dal più recente al più vecchio (ORDER BY DESC)
$stmt_commenti = $connessione->prepare(
    "SELECT c.*, u.username, u.foto_profilo
     FROM commenti c
     JOIN utenti u ON c.autore_id = u.id
     WHERE c.articolo_id = ? AND c.is_approvato = TRUE
     ORDER BY c.data_creazione DESC"
);
$stmt_commenti->bind_param("i", $id_articolo);
$stmt_commenti->execute();
$risultato_commenti = $stmt_commenti->get_result();

// Controllo se l'utente ha già messo like a questo articolo
$utente_ha_messo_like = false;
if (isset($_SESSION['user_id'])) {
    $stmt_like = $connessione->prepare("SELECT id FROM likes_articoli WHERE utente_id = ? AND articolo_id = ?");
    $stmt_like->bind_param("ii", $_SESSION['user_id'], $id_articolo);
    $stmt_like->execute();
    $utente_ha_messo_like = $stmt_like->get_result()->num_rows > 0;
}
?>
<div class="container">
    <article class="full-article">

        <!-- Breadcrumb di navigazione -->
        <div class="breadcrumb">
            <a href="../index.php">Home</a> &gt;
            <a href="Articoli.php?cat=<?php echo urlencode($articolo['categoria']); ?>">
                <?php echo htmlspecialchars($articolo['categoria']); ?>
            </a> &gt;
            <span><?php echo htmlspecialchars($articolo['titolo']); ?></span>
        </div>

        <h1 class="article-main-title"><?php echo htmlspecialchars($articolo['titolo']); ?></h1>

        <div class="article-meta-full">
            <div class="author-info">
                <img src="../IMG/<?php echo htmlspecialchars($articolo['foto_profilo']); ?>"
                     alt="<?php echo htmlspecialchars($articolo['username']); ?>"
                     onerror="this.src='../IMG/default-avatar.jpg'">
                <div>
                    <span class="author-name"><?php echo htmlspecialchars($articolo['username']); ?></span>
                    <span class="article-date"><?php echo date('d/m/Y H:i', strtotime($articolo['data_pubblicazione'])); ?></span>
                </div>
            </div>
            <div class="article-actions">
                <button class="btn-like btn-like-completo <?php echo $utente_ha_messo_like ? 'liked' : ''; ?>"
                        data-id-articolo="<?php echo $articolo['id']; ?>"
                        data-path-api="../API/LikeHandler.php"
                        <?php echo !isset($_SESSION['user_id']) ? 'disabled title="Accedi per mettere like"' : ''; ?>>
                    <i class="fas fa-heart"></i>
                    <span class="like-count conta-like"><?php echo $articolo['likes']; ?></span>
                </button>
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin'): ?>
                    <a href="admin/modifica-articolo.php?id=<?php echo $articolo['id']; ?>" class="btn-edit">
                        <i class="fas fa-edit"></i> Modifica
                    </a>
                    <form method="POST" action="elimina-articolo.php" style="display:inline;"
                          onsubmit="return confirm('Sei sicuro di voler eliminare questo articolo?');">
                        <input type="hidden" name="id_articolo" value="<?php echo intval($articolo['id']); ?>">
                        <button type="submit" class="btn-delete"><i class="fas fa-trash"></i> Elimina</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="article-image-full">
            <img src="../IMG/<?php echo htmlspecialchars($articolo['immagine_copertina']); ?>"
                 alt="<?php echo htmlspecialchars($articolo['titolo']); ?>"
                 onerror="this.src='../IMG/default-article.jpg'">
        </div>

        <!-- nl2br converte i ritorni a capo in <br>, htmlspecialchars previene XSS -->
        <div class="article-content-full">
            <?php echo nl2br(htmlspecialchars($articolo['contenuto'])); ?>
        </div>

        <div class="article-tags">
            <span class="tag"><?php echo htmlspecialchars($articolo['categoria']); ?></span>
            <span class="tag"><?php echo htmlspecialchars($articolo['paese']); ?></span>
        </div>

        <!-- Sezione commenti -->
        <div class="comments-section">
            <h3>Commenti (<?php echo $risultato_commenti->num_rows; ?>)</h3>

            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="comment-form">
                    <!-- data-id-articolo è letto dal JS per inviare l'AJAX corretto -->
                    <form id="formCommento" data-id-articolo="<?php echo $articolo['id']; ?>">
                        <textarea name="commento" placeholder="Lascia un commento..." required></textarea>
                        <button type="submit" class="btn-submit-comment">
                            <i class="fas fa-paper-plane"></i> Invia commento
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="login-prompt">
                    <p><a href="Login.php">Accedi</a> per lasciare un commento</p>
                </div>
            <?php endif; ?>

            <div class="comments-list" id="listaCommenti">
                <?php if ($risultato_commenti->num_rows > 0): ?>
                    <?php while ($commento = $risultato_commenti->fetch_assoc()): ?>
                        <div class="comment-item" data-id-commento="<?php echo $commento['id']; ?>">
                            <div class="comment-author">
                                <img src="../IMG/<?php echo htmlspecialchars($commento['foto_profilo']); ?>"
                                     alt="<?php echo htmlspecialchars($commento['username']); ?>"
                                     onerror="this.src='../IMG/default-avatar.jpg'">
                                <div>
                                    <span class="comment-author-name"><?php echo htmlspecialchars($commento['username']); ?></span>
                                    <span class="comment-date"><?php echo date('d/m/Y H:i', strtotime($commento['data_creazione'])); ?></span>
                                </div>
                            </div>
                            <div class="comment-content">
                                <?php echo nl2br(htmlspecialchars($commento['commento'])); ?>
                            </div>
                            <?php if (isset($_SESSION['user_role']) && ($_SESSION['user_role'] == 'admin' || $_SESSION['user_id'] == $commento['autore_id'])): ?>
                                <div class="comment-actions">
                                    <button class="btn-delete-comment" data-id-commento="<?php echo $commento['id']; ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-comments"><p>Nessun commento ancora. Sii il primo a commentare!</p></div>
                <?php endif; ?>
            </div>
        </div>
    </article>
</div>

<script src="../JS/Article.js"></script>
<?php $connessione->close(); require_once 'Footer.php'; ?>
