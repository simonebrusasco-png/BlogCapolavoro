<?php
// PAGINE/admin/modifica-articolo.php - Modifica articolo esistente


if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Controllo se l'utente è admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../../index.php');
    exit();
}

$paginaAdmin = true;
require_once '../Header.php';

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$id_articolo = intval($_GET['id']);

require_once __DIR__ . '/../../CONFIG/Database.php';
$connessione = ottieni_connessione();

// Recupera articolo da modificare
$query = "SELECT a.*, u.username FROM articoli a 
        JOIN utenti u ON a.autore_id = u.id 
        WHERE a.id = ?";
$stmt = $connessione->prepare($query);
$stmt->bind_param("i", $id_articolo);
$stmt->execute();
$risultato = $stmt->get_result();

if ($risultato->num_rows === 0) {
    echo '<div class="container"><div class="no-articles"><p>Articolo non trovato</p></div></div>';
    require_once '../Footer.php';
    exit();
}

$articolo = $risultato->fetch_assoc();

// Gestione aggiornamento
$errore = '';
$successo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titolo = trim($_POST['titolo'] ?? '');
    $contenuto = trim($_POST['contenuto'] ?? '');
    $anteprima = trim($_POST['anteprima'] ?? '');
    $categoria = $_POST['categoria'] ?? '';
    $paese = $_POST['paese'] ?? '';
    $is_approvato = isset($_POST['is_approvato']) ? 1 : 0;
    
    // Validazione
    if (empty($titolo) || empty($contenuto) || empty($anteprima)) {
        $errore = "Tutti i campi obbligatori devono essere compilati";
    } else {
        // Gestione upload nuova immagine
        $immagine_copertina = $articolo['immagine_copertina'];
        
        if (isset($_FILES['immagine_copertina']) && $_FILES['immagine_copertina']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['immagine_copertina']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_filename = uniqid() . '.' . $ext;
                $upload_path = __DIR__ . '/../../IMG/' . $new_filename;
                
                if (move_uploaded_file($_FILES['immagine_copertina']['tmp_name'], $upload_path)) {
                    // Elimina vecchia immagine se non è quella di default
                    if ($immagine_copertina != 'default-article.jpg') {
                        $old_path = __DIR__ . '/../../IMG/' . $immagine_copertina;
                        if (file_exists($old_path)) {
                            unlink($old_path);
                        }
                    }
                    $immagine_copertina = $new_filename;
                }
            }
        }
        
        // Aggiornamento nel database
        $query = "UPDATE articoli SET 
                titolo = ?, 
                contenuto = ?, 
                anteprima = ?, 
                categoria = ?, 
                paese = ?, 
                immagine_copertina = ?, 
                is_approvato = ? 
                WHERE id = ?";
        
        $stmt = $connessione->prepare($query);
        $stmt->bind_param("ssssssii", $titolo, $contenuto, $anteprima, $categoria, $paese, $immagine_copertina, $is_approvato, $id_articolo);
        
        if ($stmt->execute()) {
            $successo = "Articolo aggiornato con successo!";
            // Ricarica i dati aggiornati
            $query = "SELECT * FROM articoli WHERE id = ?";
            $stmt = $connessione->prepare($query);
            $stmt->bind_param("i", $id_articolo);
            $stmt->execute();
            $articolo = $stmt->get_result()->fetch_assoc();
        } else {
            $errore = "Errore durante l'aggiornamento: " . $connessione->error;
        }
    }
}

$connessione->close();
?>

    
    <div class="container">
        <div class="admin-panel">
            <!-- Header -->
            <div class="dashboard-header">
                <h1 class="section-title">
                    <i class="fas fa-edit"></i> Modifica Articolo
                </h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> &gt; 
                    <a href="../Articoli.php">Articoli</a> &gt; 
                    <span>Modifica</span>
                </div>
            </div>
            
            <!-- Messaggi -->
            <?php if ($errore): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($errore); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($successo): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($successo); ?>
                </div>
            <?php endif; ?>
            
            <!-- Form modifica -->
            <div class="edit-article-container">
                <form method="POST" action="" class="edit-article-form" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="titolo">
                                <i class="fas fa-heading"></i> Titolo *
                            </label>
                            <input type="text" id="titolo" name="titolo" required 
                                   value="<?php echo htmlspecialchars($articolo['titolo']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="categoria">
                                <i class="fas fa-tag"></i> Categoria *
                            </label>
                            <select id="categoria" name="categoria" required>
                                <option value="Serie A" <?php echo $articolo['categoria'] == 'Serie A' ? 'selected' : ''; ?>>Serie A</option>
                                <option value="Premier League" <?php echo $articolo['categoria'] == 'Premier League' ? 'selected' : ''; ?>>Premier League</option>
                                <option value="La Liga" <?php echo $articolo['categoria'] == 'La Liga' ? 'selected' : ''; ?>>La Liga</option>
                                <option value="Champions League" <?php echo $articolo['categoria'] == 'Champions League' ? 'selected' : ''; ?>>Champions League</option>
                                <option value="Nazionale" <?php echo $articolo['categoria'] == 'Nazionale' ? 'selected' : ''; ?>>Nazionale</option>
                                <option value="Serie B" <?php echo $articolo['categoria'] == 'Serie B' ? 'selected' : ''; ?>>Serie B</option>
                                <option value="Bundesliga" <?php echo $articolo['categoria'] == 'Bundesliga' ? 'selected' : ''; ?>>Bundesliga</option>
                                <option value="Ligue 1" <?php echo $articolo['categoria'] == 'Ligue 1' ? 'selected' : ''; ?>>Ligue 1</option>
                                <option value="Europa League" <?php echo $articolo['categoria'] == 'Europa League' ? 'selected' : ''; ?>>Europa League</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="anteprima">
                                <i class="fas fa-align-left"></i> Anteprima *
                            </label>
                            <textarea id="anteprima" name="anteprima" required rows="4"><?php echo htmlspecialchars($articolo['anteprima']); ?></textarea>
                            <small>Massimo 200 caratteri</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contenuto">
                                <i class="fas fa-file-alt"></i> Contenuto *
                            </label>
                            <textarea id="contenuto" name="contenuto" required rows="15"><?php echo htmlspecialchars($articolo['contenuto']); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="paese">
                                <i class="fas fa-globe"></i> Paese *
                            </label>
                            <select id="paese" name="paese" required>
                                <option value="Italia" <?php echo $articolo['paese'] == 'Italia' ? 'selected' : ''; ?>>Italia</option>
                                <option value="Inghilterra" <?php echo $articolo['paese'] == 'Inghilterra' ? 'selected' : ''; ?>>Inghilterra</option>
                                <option value="Spagna" <?php echo $articolo['paese'] == 'Spagna' ? 'selected' : ''; ?>>Spagna</option>
                                <option value="Germania" <?php echo $articolo['paese'] == 'Germania' ? 'selected' : ''; ?>>Germania</option>
                                <option value="Francia" <?php echo $articolo['paese'] == 'Francia' ? 'selected' : ''; ?>>Francia</option>
                                <option value="Europa" <?php echo $articolo['paese'] == 'Europa' ? 'selected' : ''; ?>>Europa</option>
                                <option value="Mondiale" <?php echo $articolo['paese'] == 'Mondiale' ? 'selected' : ''; ?>>Mondiale</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="immagine_copertina">
                                <i class="fas fa-image"></i> Immagine di copertina
                            </label>
                            <input type="file" id="immagine_copertina" name="immagine_copertina" accept="image/*">
                            <small>Formati: JPG, PNG, GIF. Lasciare vuoto per mantenere l'immagine corrente.</small>
                            <?php if ($articolo['immagine_copertina']): ?>
                                <div class="current-image">
                                    <p>Immagine attuale:</p>
                                    <img src="../../IMG/<?php echo htmlspecialchars($articolo['immagine_copertina']); ?>" 
                                         alt="Immagine corrente" style="max-width: 200px; margin-top: 10px;">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="checkbox-container">
                                <input type="checkbox" name="is_approvato" <?php echo $articolo['is_approvato'] ? 'checked' : ''; ?>>
                                <span class="checkmark"></span>
                                Articolo approvato
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Salva modifiche
                        </button>
                        <a href="dashboard.php" class="btn-cancel">
                            <i class="fas fa-times"></i> Annulla
                        </a>
                        <a href="../Articolo.php?id=<?php echo $articolo['id']; ?>" class="btn-preview" target="_blank">
                            <i class="fas fa-eye"></i> Anteprima
                        </a>
                    </div>
                </form>
                
                <!-- Statistiche articolo -->
                <div class="article-stats">
                    <h3><i class="fas fa-chart-bar"></i> Statistiche articolo</h3>
                    <div class="stats-grid">
                        <div class="stat">
                            <span class="stat-number"><?php echo $articolo['likes']; ?></span>
                            <span class="stat-label">Likes</span>
                        </div>
                        <div class="stat">
                            <span class="stat-number">
                                <?php 
                                require_once __DIR__ . '/../../CONFIG/Database.php';
                                $connessione = ottieni_connessione();
                                $comment_sql = "SELECT COUNT(*) as count FROM commenti WHERE articolo_id = ?";
                                $stmt = $connessione->prepare($comment_sql);
                                $stmt->bind_param("i", $articolo['id']);
                                $stmt->execute();
                                $comment_count = $stmt->get_result()->fetch_assoc()['count'];
                                $connessione->close();
                                echo $comment_count;
                                ?>
                            </span>
                            <span class="stat-label">Commenti</span>
                        </div>
                        <div class="stat">
                            <span class="stat-number">
                                <?php echo date('d/m/Y', strtotime($articolo['data_pubblicazione'])); ?>
                            </span>
                            <span class="stat-label">Pubblicazione</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    
    
    
    
    
    
    <script src="../../JS/Admin.js"></script>

<?php require_once '../Footer.php'; ?>