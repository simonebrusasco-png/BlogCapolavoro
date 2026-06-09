<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'Header.php';
?>
<div class="container">
    <div class="contatti-page">
        <div class="legal-header">
            <h1 class="section-title"><i class="fas fa-envelope"></i> Contatti</h1>
            <p class="legal-subtitle">Hai domande o suggerimenti? Scrivici!</p>
        </div>
        <div class="contatti-grid">
            <div class="contatti-info">
                <div class="sidebar-widget">
                    <h3><i class="fas fa-info-circle"></i> Informazioni</h3>
                    <div class="contact-detail">
                        <i class="fas fa-user"></i>
                        <div><strong>Responsabile</strong><p>Simone Brusasco</p></div>
                    </div>
                    <div class="contact-detail">
                        <i class="fas fa-envelope"></i>
                        <div><strong>Email</strong>
                            <p><a href="mailto:simonebrusasco@gmail.com">simonebrusasco@gmail.com</a></p>
                        </div>
                    </div>
                    <div class="contact-detail">
                        <i class="fas fa-map-marker-alt"></i>
                        <div><strong>Sede</strong><p>Via Borzoli, Genova (Italia)</p></div>
                    </div>
                    <div class="contact-detail">
                        <i class="fas fa-clock"></i>
                        <div><strong>Risposta entro</strong><p>48 ore lavorative</p></div>
                    </div>
                </div>
                <div class="sidebar-widget">
                    <h3><i class="fas fa-share-alt"></i> Social</h3>
                    <div class="social-links" style="justify-content:flex-start;gap:15px;margin-top:10px;">
                        <a href="#" class="social-link"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
            </div>
            <div class="contatti-form-container">
                <div class="sidebar-widget">
                    <h3><i class="fas fa-paper-plane"></i> Inviaci un messaggio</h3>
                    <div id="contactSuccess" class="alert alert-success" style="display:none;">
                        <i class="fas fa-check-circle"></i> Messaggio inviato con successo! Ti risponderemo presto.
                    </div>
                    <div id="contactError" class="alert alert-error" style="display:none;"></div>
                    <form id="contactForm" class="auth-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Nome</label>
                                <input type="text" id="cNome" required placeholder="Il tuo nome" minlength="2">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Cognome</label>
                                <input type="text" id="cCognome" required placeholder="Il tuo cognome" minlength="2">
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" id="cEmail" required placeholder="La tua email">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Oggetto</label>
                            <select id="cOggetto">
                                <option value="">Seleziona oggetto</option>
                                <option>Informazioni generali</option>
                                <option>Segnalazione problema</option>
                                <option>Collaborazione</option>
                                <option>Privacy e dati personali</option>
                                <option>Altro</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-comment"></i> Messaggio</label>
                            <textarea id="cMessaggio" required rows="6"
                                placeholder="Scrivi qui il tuo messaggio..."></textarea>
                        </div>
                        <div class="form-options">
                            <label class="checkbox-container">
                                <input type="checkbox" id="cPrivacy" required>
                                <span class="checkmark"></span>
                                Ho letto e accetto la <a href="privacy.php" target="_blank">Privacy Policy</a>
                            </label>
                        </div>
                        <button type="submit" class="btn-login">
                            <i class="fas fa-paper-plane"></i> Invia messaggio
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'Footer.php'; ?>
