<?php
// PAGINE/ScriviArticolo.php - Pagina per scrivere un nuovo articolo

// Avvio la sessione PRIMA di includere l'intestazione che produce HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Questo controllo deve stare qui e non dopo l'HTML, altrimenti header() non funziona
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

require_once __DIR__ . '/../CONFIG/Database.php';
$connessione = ottieni_connessione();

$errore  = '';
$successo = '';

// Lista dei valori ENUM ammessi: li uso per validare prima di fare la query
$categorie_ammesse = ['Serie A', 'Serie B', 'Premier League', 'La Liga', 'Bundesliga', 'Ligue 1', 'Champions League', 'Europa League', 'Nazionale'];
$paesi_ammessi     = ['Italia', 'Inghilterra', 'Spagna', 'Germania', 'Francia', 'Europa', 'Mondiale'];

// Processo il form solo se è stato inviato con POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Leggo i dati del form e li pulisco con trim()
    $titolo    = trim($_POST['titolo']    ?? '');
    $contenuto = trim($_POST['contenuto'] ?? '');
    $anteprima = trim($_POST['anteprima'] ?? '');
    $categoria = $_POST['categoria']       ?? '';
    $paese     = $_POST['paese']           ?? '';
    $id_autore = $_SESSION['user_id'];

    // Valido i campi obbligatori
    if (empty($titolo) || empty($contenuto) || empty($anteprima)) {
        $errore = "Tutti i campi sono obbligatori!";
    } elseif (!in_array($categoria, $categorie_ammesse)) {
        $errore = "Categoria non valida!";
    } elseif (!in_array($paese, $paesi_ammessi)) {
        $errore = "Paese non valido!";
    } else {
        $immagine_copertina = 'default-article.jpg'; // Immagine di default

        // Gestisco l'upload dell'immagine di copertina
        if (isset($_FILES['immagine_copertina']) && $_FILES['immagine_copertina']['error'] == 0) {
            $estensioni_ok = ['jpg', 'jpeg', 'png', 'gif'];
            $nome_file     = $_FILES['immagine_copertina']['name'];
            $estensione    = strtolower(pathinfo($nome_file, PATHINFO_EXTENSION));

            if (in_array($estensione, $estensioni_ok)) {
                // Valido il tipo MIME reale (non mi fido solo dell'estensione)
                $finfo     = finfo_open(FILEINFO_MIME_TYPE);
                $tipo_mime = finfo_file($finfo, $_FILES['immagine_copertina']['tmp_name']);
                finfo_close($finfo);
                $mime_ok = ['image/jpeg', 'image/png', 'image/gif'];

                if (in_array($tipo_mime, $mime_ok)) {
                    // Creo un nome univoco con uniqid() per evitare sovrascritture
                    $nuovo_nome   = uniqid() . '.' . $estensione;
                    $percorso_img = __DIR__ . '/../IMG/' . $nuovo_nome;

                    // move_uploaded_file sposta il file dalla cartella temporanea a quella definitiva
                    if (move_uploaded_file($_FILES['immagine_copertina']['tmp_name'], $percorso_img)) {
                        $immagine_copertina = $nuovo_nome;
                    }
                } else {
                    $errore = "Tipo di file immagine non valido!";
                }
            }
        }

        // Inserisco l'articolo solo se non ci sono stati errori con l'immagine
        if (empty($errore)) {
            $stmt = $connessione->prepare(
                "INSERT INTO articoli (titolo, contenuto, anteprima, autore_id, categoria, paese, immagine_copertina, is_approvato)
                 VALUES (?, ?, ?, ?, ?, ?, ?, TRUE)"
            );
            // sssssss: 7 stringhe (anche id_autore viene trattato come stringa ma è intero → corretto con i)
            $stmt->bind_param("sssisss", $titolo, $contenuto, $anteprima, $id_autore, $categoria, $paese, $immagine_copertina);

            if ($stmt->execute()) {
                $successo = "Articolo pubblicato con successo!";
                $_POST = []; // Svuoto il form dopo il successo
            } else {
                $errore = "Errore durante la pubblicazione: " . $connessione->error;
            }
        }
    }
}

// Includo l'intestazione DOPO tutta la logica PHP per evitare errori header already sent
require_once 'Header.php';
?>
<div class="container">
    <div class="write-article-container">
        <h2 class="section-title">Scrivi un nuovo articolo</h2>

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

        <!-- enctype="multipart/form-data" è obbligatorio per l'upload di file -->
        <form method="POST" action="" class="write-article-form" enctype="multipart/form-data">
            <div class="form-group">
                <label for="titolo"><i class="fas fa-heading"></i> Titolo</label>
                <input type="text" id="titolo" name="titolo" required
                       placeholder="Titolo dell'articolo"
                       value="<?php echo isset($_POST['titolo']) ? htmlspecialchars($_POST['titolo']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="anteprima"><i class="fas fa-align-left"></i> Anteprima (breve descrizione)</label>
                <textarea id="anteprima" name="anteprima" required
                          placeholder="Breve descrizione dell'articolo"
                          rows="3"><?php echo isset($_POST['anteprima']) ? htmlspecialchars($_POST['anteprima']) : ''; ?></textarea>
            </div>

            <div class="form-group">
                <label for="contenuto"><i class="fas fa-file-alt"></i> Contenuto</label>
                <textarea id="contenuto" name="contenuto" required
                          placeholder="Contenuto completo dell'articolo"
                          rows="15"><?php echo isset($_POST['contenuto']) ? htmlspecialchars($_POST['contenuto']) : ''; ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="categoria"><i class="fas fa-tag"></i> Categoria</label>
                    <select id="categoria" name="categoria" required>
                        <option value="">Seleziona categoria</option>
                        <?php foreach ($categorie_ammesse as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"
                                    <?php echo (isset($_POST['categoria']) && $_POST['categoria'] == $cat) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="paese"><i class="fas fa-globe"></i> Paese</label>
                    <select id="paese" name="paese" required>
                        <option value="">Seleziona paese</option>
                        <?php foreach ($paesi_ammessi as $p): ?>
                            <option value="<?php echo htmlspecialchars($p); ?>"
                                    <?php echo (isset($_POST['paese']) && $_POST['paese'] == $p) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="immagine_copertina"><i class="fas fa-image"></i> Immagine di copertina</label>
                <input type="file" id="immagine_copertina" name="immagine_copertina"
                       accept="image/jpeg,image/png,image/gif">
                <small>Formati accettati: JPG, PNG, GIF (max 5MB)</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-publish">
                    <i class="fas fa-paper-plane"></i> Pubblica articolo
                </button>
                <a href="../index.php" class="btn-cancel">
                    <i class="fas fa-times"></i> Annulla
                </a>
            </div>
        </form>
    </div>
</div>

<?php $connessione->close(); require_once 'Footer.php'; ?>
