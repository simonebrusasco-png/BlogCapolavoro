<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../../index.php'); exit();
}

$paginaAdmin = true;
require_once '../Header.php';
require_once __DIR__ . '/../../CONFIG/Database.php';
$connessione = ottieni_connessione();

// Handle approve/suspend toggle only (deletion goes through elimina-articolo.php)
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_approval') {
    $aid = intval($_POST['article_id'] ?? 0);
    $val = intval($_POST['is_approvato'] ?? 0);
    if ($aid > 0) {
        $s = $connessione->prepare("UPDATE articoli SET is_approvato = ? WHERE id = ?");
        $s->bind_param("ii", $val, $aid);
        $s->execute();
        $msg = $val ? 'Articolo approvato.' : 'Articolo sospeso.';
    }
}

// Filters
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$page   = max(1, intval($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;
$status = $_GET['deleted'] ?? '';

$where  = "WHERE 1=1";
$params = [];
$types  = "";
if ($filter === 'approved') { $where .= " AND a.is_approvato = TRUE"; }
if ($filter === 'pending')  { $where .= " AND a.is_approvato = FALSE"; }
if ($search !== '') {
    $like = "%$search%";
    $where .= " AND (a.titolo LIKE ? OR u.username LIKE ?)";
    $params[] = $like; $params[] = $like; $types .= "ss";
}

$cs = $connessione->prepare("SELECT COUNT(*) as c FROM articoli a JOIN utenti u ON a.autore_id = u.id $where");
if ($types) $cs->bind_param($types, ...$params);
$cs->execute();
$total       = $cs->get_result()->fetch_assoc()['c'];
$total_pages = ceil($total / $limit);

$params[] = $limit; $params[] = $offset; $types .= "ii";
$st = $connessione->prepare("SELECT a.*, u.username FROM articoli a JOIN utenti u ON a.autore_id = u.id $where ORDER BY a.data_pubblicazione DESC LIMIT ? OFFSET ?");
if ($types) $st->bind_param($types, ...$params);
$st->execute();
$articles = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$connessione->close();
?>

<div class="container">
  <div class="admin-panel">

    <div class="dashboard-header">
      <h1 class="section-title"><i class="fas fa-newspaper"></i> Gestione Articoli</h1>
      <span class="admin-badge"><i class="fas fa-shield-alt"></i> Amministratore</span>
    </div>

    <?php if ($msg): ?>
      <div style="background:rgba(39,174,96,0.2);border:1px solid #27ae60;color:#2ecc71;padding:14px 20px;border-radius:10px;margin-bottom:20px;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($msg); ?>
      </div>
    <?php endif; ?>

    <?php if ($status === 'ok'): ?>
      <div style="background:rgba(39,174,96,0.2);border:1px solid #27ae60;color:#2ecc71;padding:14px 20px;border-radius:10px;margin-bottom:20px;">
        <i class="fas fa-check-circle"></i> Articolo eliminato con successo.
      </div>
    <?php elseif ($status !== ''): ?>
      <div style="background:rgba(255,71,87,0.2);border:1px solid #ff4757;color:#ff4757;padding:14px 20px;border-radius:10px;margin-bottom:20px;">
        <i class="fas fa-exclamation-circle"></i> Errore eliminazione: <?php echo htmlspecialchars($status); ?>.
      </div>
    <?php endif; ?>

    <!-- Filters -->
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:20px;">
      <div>
        <label style="display:block;margin-bottom:5px;color:rgba(255,255,255,0.7);font-size:13px;">Ricerca</label>
        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
               placeholder="Titolo o autore..."
               style="padding:8px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.2);background:rgba(255,255,255,0.05);color:#fff;">
      </div>
      <div>
        <label style="display:block;margin-bottom:5px;color:rgba(255,255,255,0.7);font-size:13px;">Stato</label>
        <select name="filter" style="padding:8px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.2);background:rgba(18,11,73,0.8);color:#fff;">
          <option value="all"      <?php echo $filter==='all'?'selected':''; ?>>Tutti</option>
          <option value="approved" <?php echo $filter==='approved'?'selected':''; ?>>Pubblicati</option>
          <option value="pending"  <?php echo $filter==='pending'?'selected':''; ?>>In attesa</option>
        </select>
      </div>
      <button type="submit" style="padding:8px 20px;border-radius:8px;background:var(--primary-purple);color:#fff;border:none;cursor:pointer;">
        <i class="fas fa-filter"></i> Filtra
      </button>
      <a href="gestione-articoli.php" style="padding:8px 16px;border-radius:8px;background:rgba(255,255,255,0.1);color:#fff;text-decoration:none;">
        <i class="fas fa-times"></i> Reset
      </a>
    </form>

    <!-- Table -->
    <div class="table-container">
      <?php if (empty($articles)): ?>
        <div style="text-align:center;padding:60px 20px;color:rgba(255,255,255,0.5);">
          <i class="fas fa-newspaper" style="font-size:40px;margin-bottom:15px;display:block;"></i>
          <p>Nessun articolo trovato</p>
        </div>
      <?php else: ?>
        <table class="dashboard-table">
          <thead>
            <tr>
              <th>Titolo</th><th>Autore</th><th>Categoria</th><th>Data</th><th>Stato</th><th>Azioni</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($articles as $a): ?>
              <tr>
                <td style="max-width:250px;">
                  <a href="../Articolo.php?id=<?php echo $a['id']; ?>" target="_blank" style="color:var(--accent-mint);text-decoration:none;">
                    <?php echo htmlspecialchars(mb_strimwidth($a['titolo'], 0, 60, '...')); ?>
                  </a>
                </td>
                <td><?php echo htmlspecialchars($a['username']); ?></td>
                <td><span class="category-badge"><?php echo htmlspecialchars($a['categoria']); ?></span></td>
                <td><?php echo date('d/m/Y', strtotime($a['data_pubblicazione'])); ?></td>
                <td>
                  <?php if ($a['is_approvato']): ?>
                    <span style="color:#2ecc71;font-size:12px;"><i class="fas fa-check-circle"></i> Pubblicato</span>
                  <?php else: ?>
                    <span style="color:#ffa502;font-size:12px;"><i class="fas fa-clock"></i> In attesa</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">

                    <!-- Toggle approval via POST to this same page -->
                    <form method="POST" action="" style="display:inline;">
                      <input type="hidden" name="action" value="toggle_approval">
                      <input type="hidden" name="article_id" value="<?php echo $a['id']; ?>">
                      <input type="hidden" name="is_approvato" value="<?php echo $a['is_approvato'] ? 0 : 1; ?>">
                      <button type="submit" style="padding:5px 10px;border-radius:6px;cursor:pointer;font-size:12px;
                        <?php echo $a['is_approvato']
                          ? 'background:rgba(255,165,0,0.2);color:#ffa502;border:1px solid #ffa502;'
                          : 'background:rgba(39,174,96,0.2);color:#2ecc71;border:1px solid #2ecc71;'; ?>">
                        <?php echo $a['is_approvato'] ? '<i class="fas fa-pause"></i> Sospendi' : '<i class="fas fa-check"></i> Approva'; ?>
                      </button>
                    </form>

                    <!-- Edit -->
                    <a href="modifica-articolo.php?id=<?php echo $a['id']; ?>"
                       style="padding:5px 10px;border-radius:6px;background:rgba(46,61,243,0.2);color:#7b8ff7;border:1px solid rgba(46,61,243,0.5);text-decoration:none;font-size:12px;">
                      <i class="fas fa-edit"></i>
                    </a>

                    <!-- Delete via dedicated handler -->
                    <form method="POST" action="../elimina-articolo.php" style="display:inline;"
                          onsubmit="return confirm('Eliminare definitivamente questo articolo?');">
                      <input type="hidden" name="id_articolo" value="<?php echo $a['id']; ?>">
                      <button type="submit"
                              style="padding:5px 10px;border-radius:6px;background:rgba(255,71,87,0.2);color:#ff4757;border:1px solid #ff4757;cursor:pointer;font-size:12px;">
                        <i class="fas fa-trash"></i>
                      </button>
                    </form>

                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
          <div style="display:flex;justify-content:center;gap:8px;margin-top:20px;flex-wrap:wrap;">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
              <a href="?filter=<?php echo $filter; ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>"
                 style="padding:6px 14px;border-radius:8px;color:#fff;text-decoration:none;font-size:13px;
                 background:<?php echo $i==$page?'var(--primary-purple)':'rgba(255,255,255,0.1)'; ?>;">
                <?php echo $i; ?>
              </a>
            <?php endfor; ?>
          </div>
          <p style="text-align:center;color:rgba(255,255,255,0.5);font-size:13px;margin-top:10px;">
            <?php echo $total; ?> articoli totali
          </p>
        <?php endif; ?>
      <?php endif; ?>
    </div>

  </div>
</div>

   <script src="../../JS/Admin.js"></script>

<?php require_once '../Footer.php'; ?>
