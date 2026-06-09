<?php
// Qui definisco le costanti per la connessione al database
// Le costanti sono come variabili che non cambiano mai durante l'esecuzione

define('DB_HOST',    'localhost');   // indirizzo del server MySQL
define('DB_UTENTE',  'root');        // nome utente MySQL
define('DB_PASS',    '');            // password MySQL (vuota in locale)
define('DB_NOME',    'DATABASEBLOG'); // nome del database
define('DB_CHARSET', 'utf8mb4');     // charset: supporta emoji e caratteri speciali

// Questa funzione apre la connessione al database e la restituisce
// La uso ogni volta che ho bisogno di fare una query
function ottieni_connessione() {
    // Creo la connessione con i parametri definiti sopra
    $connessione = new mysqli(DB_HOST, DB_UTENTE, DB_PASS, DB_NOME);

    // Se la connessione fallisce, fermo tutto e mostro l'errore
    if ($connessione->connect_error) {
        die("Connessione al database fallita: " . $connessione->connect_error);
    }

    // Imposto il charset per evitare problemi con caratteri speciali
    $connessione->set_charset(DB_CHARSET);

    return $connessione;
}

// Questa funzione crea le tabelle del database se non esistono ancora
// La chiamo solo una volta all'avvio
function crea_tabelle_se_non_esistono($connessione) {
    // Array con tutte le query di creazione tabelle
    $tabelle = [
        // Tabella utenti: contiene tutti i dati degli utenti registrati
        "CREATE TABLE IF NOT EXISTS utenti (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            nome VARCHAR(50),
            cognome VARCHAR(50),
            ruolo ENUM('guest','user','admin') DEFAULT 'user',
            foto_profilo VARCHAR(255) DEFAULT 'default-avatar.jpg',
            data_registrazione TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ultimo_login TIMESTAMP NULL,
            is_bannato BOOLEAN DEFAULT FALSE
        ) ENGINE=InnoDB",

        // Tabella articoli: contiene tutti gli articoli del blog
        "CREATE TABLE IF NOT EXISTS articoli (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titolo VARCHAR(200) NOT NULL,
            contenuto TEXT NOT NULL,
            anteprima TEXT NOT NULL,
            autore_id INT,
            categoria ENUM('Serie A','Serie B','Premier League','La Liga','Bundesliga','Ligue 1','Champions League','Europa League','Nazionale') NOT NULL,
            paese ENUM('Italia','Inghilterra','Spagna','Germania','Francia','Europa','Mondiale') NOT NULL,
            data_pubblicazione TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            immagine_copertina VARCHAR(255) DEFAULT 'default-article.jpg',
            likes INT DEFAULT 0,
            is_approvato BOOLEAN DEFAULT FALSE,
            FOREIGN KEY (autore_id) REFERENCES utenti(id) ON DELETE SET NULL
        ) ENGINE=InnoDB",

        // Tabella commenti: ogni commento è collegato a un utente e un articolo
        "CREATE TABLE IF NOT EXISTS commenti (
            id INT AUTO_INCREMENT PRIMARY KEY,
            commento TEXT NOT NULL,
            autore_id INT NOT NULL,
            articolo_id INT NOT NULL,
            data_creazione TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            is_approvato BOOLEAN DEFAULT TRUE,
            FOREIGN KEY (autore_id) REFERENCES utenti(id) ON DELETE CASCADE,
            FOREIGN KEY (articolo_id) REFERENCES articoli(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        // Tabella likes: tiene traccia di chi ha messo like a quale articolo
        "CREATE TABLE IF NOT EXISTS likes_articoli (
            id INT AUTO_INCREMENT PRIMARY KEY,
            utente_id INT NOT NULL,
            articolo_id INT NOT NULL,
            data_like TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY like_unico (utente_id, articolo_id),
            FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE,
            FOREIGN KEY (articolo_id) REFERENCES articoli(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        // Tabella log ricerche: salva le ricerche degli utenti per statistiche
        "CREATE TABLE IF NOT EXISTS log_ricerche (
            id INT AUTO_INCREMENT PRIMARY KEY,
            query VARCHAR(255) NOT NULL,
            utente_id INT NULL,
            indirizzo_ip VARCHAR(45) NOT NULL,
            data_ricerca TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE SET NULL
        ) ENGINE=InnoDB"
    ];

    // Eseguo ogni query di creazione tabella
    foreach ($tabelle as $query) {
        if (!$connessione->query($query)) {
            die("Errore creazione tabella: " . $connessione->error);
        }
    }

    // Creo l'utente admin di default se non esiste già
    $controlla_admin = $connessione->query("SELECT id FROM utenti WHERE username = 'admin'");
    if ($controlla_admin->num_rows == 0) {
        // Uso password_hash per non salvare la password in chiaro
        $hash_password = password_hash('Admin123!', PASSWORD_DEFAULT);
        $stmt = $connessione->prepare("INSERT INTO utenti (username, email, password_hash, ruolo, nome, cognome) VALUES ('admin', 'admin@stadio.com', ?, 'admin', 'Admin', 'Sistema')");
        $stmt->bind_param("s", $hash_password);
        $stmt->execute();
        $stmt->close();
    }

    // Inserisco articoli di esempio se il database è vuoto
    $conta_articoli = $connessione->query("SELECT COUNT(*) as totale FROM articoli")->fetch_assoc();
    if ($conta_articoli['totale'] == 0) {
        $risultato_admin = $connessione->query("SELECT id FROM utenti WHERE username = 'admin'");
        $id_admin = $risultato_admin->fetch_assoc()['id'];

        $articoli_esempio = [
            ['titolo' => 'Juventus vince il derby di Torino', 'contenuto' => 'Analisi completa della partita...', 'anteprima' => 'La Juventus si impone nel derby...', 'categoria' => 'Serie A', 'paese' => 'Italia', 'likes' => 245],
            ['titolo' => 'Manchester City domina la Premier League', 'contenuto' => 'Il City continua la sua striscia...', 'anteprima' => 'Analisi della stagione del City...', 'categoria' => 'Premier League', 'paese' => 'Inghilterra', 'likes' => 312],
            ['titolo' => 'Champions League: sorteggio ottavi di finale', 'contenuto' => 'Le sfide più interessanti...', 'anteprima' => 'Analisi dei match degli ottavi...', 'categoria' => 'Champions League', 'paese' => 'Europa', 'likes' => 421],
        ];

        // Inserisco ogni articolo usando prepared statement per sicurezza
        $stmt = $connessione->prepare("INSERT INTO articoli (titolo, contenuto, anteprima, autore_id, categoria, paese, is_approvato, likes) VALUES (?, ?, ?, ?, ?, ?, TRUE, ?)");
        foreach ($articoli_esempio as $a) {
            $stmt->bind_param("sssissi", $a['titolo'], $a['contenuto'], $a['anteprima'], $id_admin, $a['categoria'], $a['paese'], $a['likes']);
            $stmt->execute();
        }
        $stmt->close();
    }
}

// Uso una costante come "semaforo" per evitare di eseguire il setup più volte per pagina
if (!defined('DB_INIZIALIZZATO')) {
    define('DB_INIZIALIZZATO', true);
    $connessione_temp = ottieni_connessione();
    crea_tabelle_se_non_esistono($connessione_temp);
    $connessione_temp->close();
}
?>
