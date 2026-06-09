<?php
// PAGINE/admin/backup.php - Backup del database

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

// Genera CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$type    = '';

// Esegui backup via POST + CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $message = "Richiesta non valida.";
        $type    = 'error';
    } else {
        require_once __DIR__ . '/../../CONFIG/Database.php';
        $connessione = ottieni_connessione();

        if ($_POST['action'] === 'export_sql') {
            // Genera SQL dump in memoria
            $tables_res = $connessione->query("SHOW TABLES");
            $sql_dump   = "-- Una Domenica Allo Stadio – Backup SQL\n";
            $sql_dump  .= "-- Generato il: " . date('Y-m-d H:i:s') . "\n";
            $sql_dump  .= "-- Generato da: " . htmlspecialchars($_SESSION['username']) . "\n\n";
            $sql_dump  .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            while ($trow = $tables_res->fetch_row()) {
                $table = $trow[0];
                // CREATE TABLE
                $create = $connessione->query("SHOW CREATE TABLE `$table`")->fetch_row();
                $sql_dump .= "-- Tabella: $table\n";
                $sql_dump .= "DROP TABLE IF EXISTS `$table`;\n";
                $sql_dump .= $create[1] . ";\n\n";

                // INSERT data
                $rows = $connessione->query("SELECT * FROM `$table`");
                while ($row = $rows->fetch_assoc()) {
                    $vals = array_map(fn($v) => $v === null ? 'NULL' : "'" . $connessione->real_escape_string($v) . "'", array_values($row));
                    $sql_dump .= "INSERT INTO `$table` VALUES (" . implode(', ', $vals) . ");\n";
                }
                $sql_dump .= "\n";
            }

            $sql_dump .= "SET FOREIGN_KEY_CHECKS=1;\n";
            $connessione->close();

            // Log del backup
            $log_msg = "[" . date('Y-m-d H:i:s') . "] Backup SQL eseguito da: " . $_SESSION['username'];
            file_put_contents(__DIR__ . '/../../backup_log.txt', $log_msg . "\n", FILE_APPEND);

            // Download del file
            $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($sql_dump));
            echo $sql_dump;
            exit();
        }

        if ($_POST['action'] === 'export_json') {
            require_once __DIR__ . '/../../CONFIG/Database.php';
            $connessione = ottieni_connessione();

            $export = ['timestamp' => date('c'), 'tables' => []];
            $tables_res = $connessione->query("SHOW TABLES");
            while ($trow = $tables_res->fetch_row()) {
                $table = $trow[0];
                $export['tables'][$table] = $connessione->query("SELECT * FROM `$table`")->fetch_all(MYSQLI_ASSOC);
            }
            $connessione->close();

            $json     = json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            $filename = 'backup_' . date('Y-m-d_H-i-s') . '.json';
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo $json;
            exit();
        }

        $connessione->close();
    }
    // Rigenera CSRF
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Leggi log backup
$log_lines = [];
if (file_exists(__DIR__ . '/../../backup_log.txt')) {
    $log_lines = array_reverse(array_filter(explode("\n", file_get_contents(__DIR__ . '/../../backup_log.txt'))));
}

$paginaAdmin = true;
require_once '../Header.php';
?>

<div class="container">
    <div class="admin-panel">
        <div class="section-header" style="margin-bottom:40px;">
            <h1 class="section-title">
                <i class="fas fa-database"></i> Backup del Database
            </h1>
            <a href="dashboard.php" class="btn-back-home" style="text-decoration:none;">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $type === 'error' ? 'error' : 'success'; ?>">
                <i class="fas fa-<?php echo $type === 'error' ? 'exclamation' : 'check'; ?>-circle"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Avviso sicurezza -->
        <div class="alert" style="background:rgba(255,165,0,0.1);border:1px solid #ffa502;border-radius:12px;padding:20px;margin-bottom:30px;display:flex;gap:15px;align-items:flex-start;">
            <i class="fas fa-shield-alt" style="color:#ffa502;font-size:24px;margin-top:2px;"></i>
            <div>
                <strong style="color:#ffa502;">Zona riservata agli amministratori</strong>
                <p style="margin:5px 0 0;color:rgba(255,255,255,0.8);font-size:14px;">
                    I backup contengono tutti i dati del sito. Conservali in un luogo sicuro e non condividerli.
                    Il backup include anche hash delle password (mai in chiaro).
                </p>
            </div>
        </div>

        <div class="backup-grid">
            <!-- Export SQL -->
            <div class="backup-card">
                <div class="backup-icon" style="background:linear-gradient(135deg,#C934F2,#2E3DF3);">
                    <i class="fas fa-file-code"></i>
                </div>
                <h3>Backup SQL</h3>
                <p>Esporta il database in formato SQL. Compatibile con phpMyAdmin e MySQL.</p>
                <ul class="backup-features">
                    <li><i class="fas fa-check"></i> Struttura + dati</li>
                    <li><i class="fas fa-check"></i> Importabile direttamente</li>
                    <li><i class="fas fa-check"></i> Formato standard MySQL</li>
                </ul>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="action" value="export_sql">
                    <button type="submit" class="btn-login" style="width:100%;margin-top:20px;">
                        <i class="fas fa-download"></i> Scarica SQL
                    </button>
                </form>
            </div>

            <!-- Export JSON -->
            <div class="backup-card">
                <div class="backup-icon" style="background:linear-gradient(135deg,#A7FCDD,#2E3DF3);">
                    <i class="fas fa-file-alt"></i>
                </div>
                <h3>Backup JSON</h3>
                <p>Esporta i dati in formato JSON. Utile per migrazioni o analisi esterne.</p>
                <ul class="backup-features">
                    <li><i class="fas fa-check"></i> Formato leggibile</li>
                    <li><i class="fas fa-check"></i> Facile da elaborare</li>
                    <li><i class="fas fa-check"></i> Solo dati (no struttura)</li>
                </ul>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="action" value="export_json">
                    <button type="submit" class="btn-login" style="width:100%;margin-top:20px;background:linear-gradient(135deg,#A7FCDD,#2E3DF3);color:#120B49;">
                        <i class="fas fa-download"></i> Scarica JSON
                    </button>
                </form>
            </div>

            <!-- Istruzioni ripristino -->
            <div class="backup-card">
                <div class="backup-icon" style="background:linear-gradient(135deg,#ffa502,#C934F2);">
                    <i class="fas fa-undo"></i>
                </div>
                <h3>Ripristino</h3>
                <p>Per ripristinare un backup SQL, importalo tramite phpMyAdmin o da riga di comando:</p>
                <code class="backup-code">mysql -u user -p db_name &lt; backup.sql</code>
                <div class="alert" style="background:rgba(255,71,87,0.1);border:1px solid #ff4757;border-radius:8px;padding:12px;margin-top:15px;">
                    <small style="color:#ff4757;"><i class="fas fa-exclamation-triangle"></i>
                    Il ripristino sovrascrive i dati esistenti. Esegui un backup prima.</small>
                </div>
            </div>
        </div>

        <!-- Log backup -->
        <?php if (!empty($log_lines)): ?>
        <div class="admin-table-container" style="margin-top:40px;">
            <h3 style="color:var(--accent-mint);margin-bottom:20px;">
                <i class="fas fa-history"></i> Storico backup
            </h3>
            <div style="background:rgba(0,0,0,0.3);border-radius:12px;padding:20px;font-family:monospace;font-size:13px;color:rgba(255,255,255,0.7);max-height:200px;overflow-y:auto;">
                <?php foreach (array_slice($log_lines, 0, 20) as $line): ?>
                    <?php if (trim($line)): ?>
                        <div style="padding:4px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
                            <?php echo htmlspecialchars($line); ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

    <script src="../../JS/Admin.js"></script>

<?php require_once '../Footer.php'; ?>
