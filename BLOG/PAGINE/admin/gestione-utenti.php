<?php
// PAGINE/admin/gestione-utenti.php - Gestione utenti per admin


if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Controllo se l'utente è admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../../index.php');
    exit();
}

$paginaAdmin = true;

require_once '../Header.php';

require_once __DIR__ . '/../../CONFIG/Database.php';
$connessione = ottieni_connessione();

// Rilevo il nome reale della colonna ban nel database

$_detect = $connessione->query("SHOW COLUMNS FROM utenti LIKE 'is_banned'");
$colonnaB = ($_detect && $_detect->num_rows > 0) ? 'is_banned' : 'is_bannato';

// Parametri
$azione = $_GET['action'] ?? '';
$id_utente = isset($_GET['id']) ? intval($_GET['id']) : 0;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_role = isset($_GET['role']) ? $_GET['role'] : 'all';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Gestione azioni
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['action'] ?? '';
    $target_user_id = intval($_POST['user_id'] ?? 0);
    
    switch ($post_action) {
        case 'change_role':
            $new_role = $_POST['role'] ?? '';
            if (in_array($new_role, ['user', 'admin'])) {
                $query = "UPDATE utenti SET ruolo = ? WHERE id = ?";
                $stmt = $connessione->prepare($query);
                $stmt->bind_param("si", $new_role, $target_user_id);
                if ($stmt->execute()) {
                    $message = "Ruolo utente aggiornato";
                    $message_type = "success";
                }
            }
            break;
            
        case 'ban_user':
            $query = "UPDATE utenti SET " . $colonnaB . " = TRUE WHERE id = ?";
            $stmt = $connessione->prepare($query);
            $stmt->bind_param("i", $target_user_id);
            if ($stmt->execute()) {
                $message = "Utente bannato";
                $message_type = "success";
            }
            break;
            
        case 'unban_user':
            $query = "UPDATE utenti SET " . $colonnaB . " = FALSE WHERE id = ?";
            $stmt = $connessione->prepare($query);
            $stmt->bind_param("i", $target_user_id);
            if ($stmt->execute()) {
                $message = "Utente sbannato";
                $message_type = "success";
            }
            break;
            
        case 'delete_user':
            // Verifica che non sia l'utente corrente
            if ($target_user_id != $_SESSION['user_id']) {
                // Inizia transazione
                $connessione->begin_transaction();
                
                try {
                    // Elimina likes dell'utente
                    $sql1 = "DELETE FROM likes_articoli WHERE utente_id = ?";
                    $stmt1 = $connessione->prepare($sql1);
                    $stmt1->bind_param("i", $target_user_id);
                    $stmt1->execute();
                    
                    // Elimina commenti dell'utente
                    $sql2 = "DELETE FROM commenti WHERE autore_id = ?";
                    $stmt2 = $connessione->prepare($sql2);
                    $stmt2->bind_param("i", $target_user_id);
                    $stmt2->execute();
                    
                    // Trasferisci articoli a admin o elimina
                    $sql3 = "UPDATE articoli SET autore_id = ? WHERE autore_id = ?";
                    $admin_id = $_SESSION['user_id'];
                    $stmt3 = $connessione->prepare($sql3);
                    $stmt3->bind_param("ii", $admin_id, $target_user_id);
                    $stmt3->execute();
                    
                    // Elimina utente
                    $sql4 = "DELETE FROM utenti WHERE id = ?";
                    $stmt4 = $connessione->prepare($sql4);
                    $stmt4->bind_param("i", $target_user_id);
                    $stmt4->execute();
                    
                    $connessione->commit();
                    $message = "Utente eliminato";
                    $message_type = "success";
                } catch (Exception $e) {
                    $connessione->rollback();
                    $message = "Errore durante l'eliminazione";
                    $message_type = "error";
                }
            } else {
                $message = "Non puoi eliminare il tuo account";
                $message_type = "error";
            }
            break;
    }
}

// Configurazione paginazione
$limit = 20;
$offset = ($page - 1) * $limit;

// Costruzione query
$query = "SELECT SQL_CALC_FOUND_ROWS * FROM utenti WHERE 1=1";
$count_sql = "SELECT COUNT(*) as total FROM utenti WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $search_term = "%$search%";
    $query .= " AND (username LIKE ? OR email LIKE ? OR nome LIKE ? OR cognome LIKE ?)";
    $count_sql .= " AND (username LIKE ? OR email LIKE ? OR nome LIKE ? OR cognome LIKE ?)";
    $params = array_fill(0, 4, $search_term);
    $types = "ssss";
}

if ($filter_role != 'all') {
    $query .= " AND ruolo = ?";
    $count_sql .= " AND ruolo = ?";
    $params[] = $filter_role;
    $types .= "s";
}

if ($filter_status != 'all') {
    $query .= " AND " . $colonnaB . " = ?";
    $count_sql .= " AND " . $colonnaB . " = ?";
    $params[] = ($filter_status == 'banned') ? 1 : 0;
    $types .= "i";
}

$query .= " ORDER BY data_registrazione DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

// Esecuzione query
$stmt = $connessione->prepare($query);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $users_result = $stmt->get_result();
    
    // Totale utenti per paginazione
    $count_stmt = $connessione->prepare($count_sql);
    if (!empty($search) || $filter_role != 'all' || $filter_status != 'all') {
        $count_params = array_slice($params, 0, -2); // Rimuovi limit e offset
        $count_types = substr($types, 0, -2);
        if (!empty($count_params)) {
            $count_stmt->bind_param($count_types, ...$count_params);
        }
    }
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_users = $count_result->fetch_assoc()['total'];
    $total_pages = ceil($total_users / $limit);
} else {
    $users_result = false;
    $total_users = 0;
    $total_pages = 0;
}

// Statistiche
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN ruolo = 'admin' THEN 1 ELSE 0 END) as admins,
    SUM(CASE WHEN ruolo = 'user' THEN 1 ELSE 0 END) as users,
    SUM(CASE WHEN " . $colonnaB . " = 1 THEN 1 ELSE 0 END) as banned,
    SUM(CASE WHEN DATE(data_registrazione) = CURDATE() THEN 1 ELSE 0 END) as new_today
    FROM utenti";
$stats_result = $connessione->query($stats_sql);
$stats = $stats_result->fetch_assoc();

$connessione->close();
?>

    
    <div class="container">
        <div class="admin-panel">
            <!-- Header -->
            <div class="dashboard-header">
                <h1 class="section-title">
                    <i class="fas fa-users-cog"></i> Gestione Utenti
                </h1>
                <div class="dashboard-welcome">
                    <p>Totale utenti: <strong><?php echo $stats['total']; ?></strong></p>
                    <span class="admin-badge">
                        <i class="fas fa-shield-alt"></i> Amministratore
                    </span>
                </div>
            </div>
            
            <!-- Messaggi -->
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type == 'success' ? 'alert-success' : 'alert-error'; ?>">
                    <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistiche -->
            <div class="dashboard-stats">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(201, 52, 242, 0.2);">
                            <i class="fas fa-users" style="color: var(--primary-purple);"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Utenti Totali</h3>
                            <div class="stat-numbers">
                                <span class="stat-main"><?php echo $stats['total']; ?></span>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-user-plus"></i> +<?php echo $stats['new_today']; ?> oggi
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(46, 61, 243, 0.2);">
                            <i class="fas fa-user-shield" style="color: var(--secondary-blue);"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Amministratori</h3>
                            <div class="stat-numbers">
                                <span class="stat-main"><?php echo $stats['admins']; ?></span>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-shield-alt"></i> Sistema
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(167, 252, 221, 0.2);">
                            <i class="fas fa-user-check" style="color: var(--accent-mint);"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Utenti Attivi</h3>
                            <div class="stat-numbers">
                                <span class="stat-main"><?php echo $stats['users']; ?></span>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-user-check"></i> Normali
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: rgba(255, 71, 87, 0.2);">
                            <i class="fas fa-user-slash" style="color: #ff4757;"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Utenti Bannati</h3>
                            <div class="stat-numbers">
                                <span class="stat-main"><?php echo $stats['banned']; ?></span>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-ban"></i> Sospesi
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filtri e ricerca -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label><i class="fas fa-search"></i> Ricerca</label>
                            <input type="text" 
                                   name="search" 
                                   placeholder="Cerca per username, email, nome..."
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label><i class="fas fa-user-tag"></i> Ruolo</label>
                            <select name="role">
                                <option value="all" <?php echo $filter_role == 'all' ? 'selected' : ''; ?>>Tutti i ruoli</option>
                                <option value="admin" <?php echo $filter_role == 'admin' ? 'selected' : ''; ?>>Amministratori</option>
                                <option value="user" <?php echo $filter_role == 'user' ? 'selected' : ''; ?>>Utenti</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label><i class="fas fa-user-slash"></i> Stato</label>
                            <select name="status">
                                <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>Tutti</option>
                                <option value="active" <?php echo $filter_status == 'active' ? 'selected' : ''; ?>>Attivi</option>
                                <option value="banned" <?php echo $filter_status == 'banned' ? 'selected' : ''; ?>>Bannati</option>
                            </select>
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-filter"></i> Filtra
                            </button>
                            <a href="gestione-utenti.php" class="btn-clear">
                                <i class="fas fa-times"></i> Pulisci
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Bulk actions -->
            <div class="bulk-actions">
                <h4><i class="fas fa-tasks"></i> Azioni di gruppo</h4>
                <div class="bulk-form">
                    <label class="checkbox-container">
                        <input type="checkbox" id="selectAll" class="bulk-checkbox">
                        <span class="checkmark"></span>
                        Seleziona tutti
                    </label>
                    
                    <div class="bulk-buttons">
                        <select id="bulkAction" class="bulk-select">
                            <option value="">Seleziona azione...</option>
                            <option value="ban">Banna selezionati</option>
                            <option value="unban">Sbanna selezionati</option>
                            <option value="make_admin">Rendi amministratori</option>
                            <option value="make_user">Rendi utenti normali</option>
                            <option value="delete">Elimina selezionati</option>
                        </select>
                        <button type="button" class="btn-bulk-apply" onclick="applyBulkAction()">
                            <i class="fas fa-play"></i> Applica
                        </button>
                    </div>
                    
                    <div class="export-options">
                        <button type="button" class="btn-export" onclick="exportUsers('csv')">
                            <i class="fas fa-file-csv"></i> Esporta CSV
                        </button>
                        <button type="button" class="btn-export" onclick="exportUsers('json')">
                            <i class="fas fa-file-code"></i> Esporta JSON
                        </button>
                        <button type="button" class="btn-export" onclick="exportUsers('pdf')">
                            <i class="fas fa-file-pdf"></i> Esporta PDF
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Tabella utenti -->
            <div class="table-container">
                <?php if ($users_result && $users_result->num_rows > 0): ?>
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th width="50">
                                    <input type="checkbox" id="selectAllTable">
                                </th>
                                <th>Utente</th>
                                <th>Email</th>
                                <th>Ruolo</th>
                                <th>Stato</th>
                                <th>Registrazione</th>
                                <th>Ultimo Login</th>
                                <th>Azioni</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($user = $users_result->fetch_assoc()): ?>
                                <tr data-user-id="<?php echo $user['id']; ?>">
                                    <td>
                                        <input type="checkbox" class="user-checkbox" value="<?php echo $user['id']; ?>">
                                    </td>
                                    <td>
                                        <div class="user-info-cell">
                                            <img src="../../IMG/<?php echo htmlspecialchars($user['foto_profilo']); ?>" 
                                                 alt="<?php echo htmlspecialchars($user['username']); ?>"
                                                 class="user-avatar-small"
                                                 onerror="this.src='../../IMG/default-avatar.jpg'">
                                            <div>
                                                <strong><?php echo htmlspecialchars($user['username']); ?></strong><br>
                                                <small><?php echo htmlspecialchars($user['nome'] . ' ' . $user['cognome']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="user-status status-<?php echo $user['ruolo']; ?>">
                                            <?php echo $user['ruolo']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($user[$colonnaB])): ?>
                                            <span class="user-status status-banned">BANNATO</span>
                                        <?php else: ?>
                                            <span class="user-status status-active">ATTIVO</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['data_registrazione'])); ?></td>
                                    <td>
                                        <?php echo $user['ultimo_login'] ? date('d/m/Y H:i', strtotime($user['ultimo_login'])) : 'Mai'; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-view" onclick="viewUserDetails(<?php echo $user['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            
                                            <div class="dropdown">
                                                <button class="btn-more">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="dropdown-content">
                                                    <?php if (empty($user[$colonnaB])): ?>
                                                        <a href="#" onclick="banUser(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-ban"></i> Banna
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="#" onclick="unbanUser(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-check"></i> Sbanna
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($user['ruolo'] != 'admin'): ?>
                                                        <a href="#" onclick="changeRole(<?php echo $user['id']; ?>, 'admin')">
                                                            <i class="fas fa-shield-alt"></i> Rendi admin
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="#" onclick="changeRole(<?php echo $user['id']; ?>, 'user')">
                                                            <i class="fas fa-user"></i> Rendi utente
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <a href="#" onclick="resetPassword(<?php echo $user['id']; ?>)">
                                                        <i class="fas fa-key"></i> Reset password
                                                    </a>
                                                    
                                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                        <a href="#" onclick="deleteUser(<?php echo $user['id']; ?>)" style="color: #ff4757;">
                                                            <i class="fas fa-trash"></i> Elimina
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <!-- Paginazione -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="gestione-utenti.php?<?php 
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
                                $end = min($total_pages, $page + 2);
                                
                                for ($i = $start; $i <= $end; $i++):
                                ?>
                                    <a href="gestione-utenti.php?<?php 
                                        $query = $_GET;
                                        $query['page'] = $i;
                                        echo http_build_query($query);
                                    ?>" class="page-number <?php echo $i == $page ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                            </div>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="gestione-utenti.php?<?php 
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
                    <div class="no-data">
                        <i class="fas fa-users-slash"></i>
                        <p>Nessun utente trovato</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal dettagli utente -->
<div id="userDetailsModal" class="user-details-modal">
    <div class="user-details-content">
        <span class="close-modal" onclick="closeUserDetails()">&times;</span>
        <div id="userDetailsContent"></div>
    </div>
</div>

<script src="../../JS/Admin.js"></script>

<?php require_once '../Footer.php'; ?>