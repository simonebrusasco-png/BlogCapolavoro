
CREATE TABLE IF NOT EXISTS utenti (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nome VARCHAR(50),
    cognome VARCHAR(50),
    ruolo ENUM('guest', 'user', 'admin') DEFAULT 'user',
    foto_profilo VARCHAR(255) DEFAULT 'default-avatar.jpg',
    data_registrazione TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_login TIMESTAMP NULL,
    is_banned BOOLEAN DEFAULT FALSE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS articoli (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titolo VARCHAR(200) NOT NULL,
    contenuto TEXT NOT NULL,
    anteprima TEXT NOT NULL,
    autore_id INT,
    categoria ENUM('Serie A', 'Serie B', 'Premier League', 'La Liga', 'Bundesliga', 'Ligue 1', 'Champions League', 'Europa League', 'Nazionale') NOT NULL,
    paese ENUM('Italia', 'Inghilterra', 'Spagna', 'Germania', 'Francia', 'Europa', 'Mondiale') NOT NULL,
    data_pubblicazione TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    immagine_copertina VARCHAR(255) DEFAULT 'default-article.jpg',
    likes INT DEFAULT 0,
    is_approvato BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (autore_id) REFERENCES utenti(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commenti (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commento TEXT NOT NULL,
    autore_id INT NOT NULL,
    articolo_id INT NOT NULL,
    data_creazione TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_approvato BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (autore_id) REFERENCES utenti(id) ON DELETE CASCADE,
    FOREIGN KEY (articolo_id) REFERENCES articoli(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS likes_articoli (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utente_id INT NOT NULL,
    articolo_id INT NOT NULL,
    data_like TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (utente_id, articolo_id),
    FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE,
    FOREIGN KEY (articolo_id) REFERENCES articoli(id) ON DELETE CASCADE
) ENGINE=InnoDB;