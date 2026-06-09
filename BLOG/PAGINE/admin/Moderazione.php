<?php
// PAGINE/admin/Moderazione.php - Pagina moderazione commenti

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../../index.php');
    exit();
}

// Gestione azioni POST prima di qualsiasi output HTML
require_once __DIR__ . '/../../CONFIG/Database.php';
$connessione = ottieni_connessione();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $azione = $_POST['action'] ?? '';
    $id_commento = intval($_POST['comment_id'] ?? 0);

    if ($azione === 'approve') {
        $stmt = $connessione->prepare("UPDATE commenti SET is_approvato = TRUE WHERE id = ?");
        $stmt->bind_param("i", $id_commento);
        $stmt->execute();
    } elseif ($azione === 'delete') {
        $stmt = $connessione->prepare("DELETE FROM commenti WHERE id = ?");
        $stmt->bind_param("i", $id_commento);
        $stmt->execute();
    }

    // Redirect PRIMA di qualsiasi output
    $filter = $_GET['filter'] ?? 'all';
    header('Location: Moderazione.php' . ($filter !== 'all' ? '?filter=' . urlencode($filter) : ''));
    exit();
}

$paginaAdmin = true;
require_once '../Header.php';

// Recupera TUTTI i commenti per dare all'admin controllo completo
// NOTA: is_approvato DEFAULT TRUE nel DB, quindi la tab "in attesa" sarà quasi sempre vuota
$filter = $_GET['filter'] ?? 'all';

if ($filter === 'pending') {
    $query = "SELECT c.*, u.username, a.titolo as articolo_titolo 
            FROM commenti c 
            JOIN utenti u ON c.autore_id = u.id 
            JOIN articoli a ON c.articolo_id = a.id 
            WHERE c.is_approvato = FALSE 
            ORDER BY c.data_creazione DESC";
} else {
    $query = "SELECT c.*, u.username, a.titolo as articolo_titolo 
            FROM commenti c 
            JOIN utenti u ON c.autore_id = u.id 
            JOIN articoli a ON c.articolo_id = a.id 
            ORDER BY c.data_creazione DESC";
}
$risultato = $connessione->query($query);

// Conta pending separatamente
$pending_count = $connessione->query("SELECT COUNT(*) as n FROM commenti WHERE is_approvato = FALSE")->fetch_assoc()['n'];
$all_count = $connessione->query("SELECT COUNT(*) as n FROM commenti")->fetch_assoc()['n'];
?>
<div class="container">
    <div class="admin-panel">
        <h2 class="section-title"><i class="fas fa-comments"></i> Moderazione Commenti</h2>
        
        <!-- Tabs filtro -->
        <div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
            <a href="?filter=all" style="padding:8px 20px;border-radius:20px;text-decoration:none;font-size:14px;font-weight:600;
                <?php echo $filter !== 'pending' ? 'background:rgba(201,52,242,0.2);color:var(--accent-mint);border:1px solid rgba(201,52,242,0.4);' : 'background:rgba(255,255,255,0.05);color:rgba(255,255,255,0.5);border:1px solid rgba(255,255,255,0.1);'; ?>">
                Tutti (<?php echo $all_count; ?>)
            </a>
            <a href="?filter=pending" style="padding:8px 20px;border-radius:20px;text-decoration:none;font-size:14px;font-weight:600;
                <?php echo $filter === 'pending' ? 'background:rgba(201,52,242,0.2);color:var(--accent-mint);border:1px solid rgba(201,52,242,0.4);' : 'background:rgba(255,255,255,0.05);color:rgba(255,255,255,0.5);border:1px solid rgba(255,255,255,0.1);'; ?>">
                In attesa (<?php echo $pending_count; ?>)
            </a>
        </div>
        
        <?php if ($risultato && $risultato->num_rows > 0): ?>
            <div class="comments-to-moderate">
                <?php while($comment = $risultato->fetch_assoc()): ?>
                    <div class="moderation-item" style="margin-bottom:16px;padding:18px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:14px;">
                        <div class="moderation-item-header" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:10px;">
                            <strong style="color:var(--white);"><?php echo htmlspecialchars($comment['username']); ?></strong>
                            <span style="color:rgba(255,255,255,0.45);font-size:13px;"><?php echo date('d/m/Y H:i', strtotime($comment['data_creazione'])); ?></span>
                            <span style="color:var(--accent-mint);font-size:12px;"><i class="fas fa-newspaper"></i> <?php echo htmlspecialchars($comment['articolo_titolo']); ?></span>
                            <?php if (!$comment['is_approvato']): ?>
                                <span style="background:rgba(255,165,0,0.18);color:#ffa502;border:1px solid rgba(255,165,0,0.4);border-radius:20px;padding:2px 10px;font-size:11px;font-weight:700;">IN ATTESA</span>
                            <?php else: ?>
                                <span style="background:rgba(46,213,115,0.15);color:#2ed573;border:1px solid rgba(46,213,115,0.3);border-radius:20px;padding:2px 10px;font-size:11px;font-weight:700;">APPROVATO</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="moderation-item-content" style="color:rgba(255,255,255,0.75);padding:10px 14px;background:rgba(0,0,0,0.2);border-radius:8px;margin-bottom:12px;font-size:14px;line-height:1.6;">
                            <?php echo nl2br(htmlspecialchars($comment['commento'])); ?>
                        </div>
                        
                        <div class="moderation-item-actions" style="display:flex;gap:8px;flex-wrap:wrap;">
                            <?php if (!$comment['is_approvato']): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" style="padding:7px 16px;border-radius:8px;background:rgba(46,213,115,0.15);color:#2ed573;border:1px solid rgba(46,213,115,0.4);cursor:pointer;font-size:13px;display:flex;align-items:center;gap:6px;">
                                    <i class="fas fa-check"></i> Approva
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" onclick="return confirm('Eliminare questo commento?')"
                                    style="padding:7px 16px;border-radius:8px;background:rgba(255,71,87,0.15);color:#ff4757;border:1px solid rgba(255,71,87,0.4);cursor:pointer;font-size:13px;display:flex;align-items:center;gap:6px;">
                                    <i class="fas fa-trash"></i> Elimina
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div style="text-align:center;padding:40px;color:rgba(255,255,255,0.4);">
                <i class="fas fa-comment-slash" style="font-size:48px;margin-bottom:16px;display:block;"></i>
                <p><?php echo $filter === 'pending' ? 'Nessun commento in attesa di moderazione.' : 'Nessun commento presente.'; ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php 
$connessione->close();
require_once '../Footer.php'; 
?>