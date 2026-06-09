<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'Header.php';
?>
<div class="container">
    <div class="legal-page">
        <div class="legal-header">
            <h1 class="section-title"><i class="fas fa-file-contract"></i> Termini d'uso</h1>
            <p class="legal-subtitle">Condizioni generali di utilizzo del sito "Una Domenica Allo Stadio"</p>
            <div class="legal-date"><i class="fas fa-calendar-alt"></i> Ultimo aggiornamento: Marzo 2026</div>
        </div>
        <div class="legal-sections">
            <section class="legal-section">
                <h2>1. Accettazione dei termini</h2>
                <p>Utilizzando il sito <strong>"Una Domenica Allo Stadio"</strong>, l'utente accetta integralmente i presenti Termini d'uso. Chi non accetta tali condizioni è pregato di non utilizzare il sito.</p>
            </section>
            <section class="legal-section">
                <h2>2. Descrizione del servizio</h2>
                <p>Il sito è un blog dedicato al calcio che offre articoli, analisi e commenti sul mondo del calcio italiano e internazionale. Gli utenti registrati possono commentare gli articoli, esprimere apprezzamenti e interagire con la community.</p>
            </section>
            <section class="legal-section">
                <h2>3. Registrazione e account</h2>
                <ul>
                    <li>L'utente deve fornire informazioni veritiere durante la registrazione</li>
                    <li>L'account è personale e non cedibile a terzi</li>
                    <li>L'utente è responsabile della riservatezza delle proprie credenziali</li>
                    <li>In caso di uso non autorizzato dell'account, l'utente deve notificarlo immediatamente</li>
                </ul>
            </section>
            <section class="legal-section">
                <h2>4. Contenuti e condotta degli utenti</h2>
                <p>Gli utenti si impegnano a non pubblicare contenuti che:</p>
                <ul>
                    <li>Siano offensivi, diffamatori o discriminatori</li>
                    <li>Violino diritti di terzi o la normativa vigente</li>
                    <li>Contengano spam, pubblicità non autorizzata o malware</li>
                    <li>Siano falsi, fuorvianti o fraudolenti</li>
                </ul>
            </section>
            <section class="legal-section">
                <h2>5. Proprietà intellettuale</h2>
                <p>Tutti i contenuti presenti sul sito (testi, immagini, loghi) sono di proprietà di Simone Brusasco o dei rispettivi autori. È vietata la riproduzione senza autorizzazione scritta.</p>
            </section>
            <section class="legal-section">
                <h2>6. Limitazione di responsabilità</h2>
                <p>Il Titolare non è responsabile per eventuali danni derivanti dall'utilizzo del sito, dall'inattendibilità dei contenuti pubblicati dagli utenti o da interruzioni del servizio.</p>
            </section>
            <section class="legal-section">
                <h2>7. Sospensione e chiusura account</h2>
                <p>Il Titolare si riserva il diritto di sospendere o chiudere account che violino i presenti Termini, senza preavviso e senza necessità di motivazione.</p>
            </section>
            <section class="legal-section">
                <h2>8. Modifiche ai termini</h2>
                <p>Il Titolare si riserva il diritto di modificare i presenti Termini in qualsiasi momento. Le modifiche saranno comunicate agli utenti tramite pubblicazione sul sito.</p>
            </section>
            <section class="legal-section">
                <h2>9. Legge applicabile</h2>
                <p>I presenti Termini sono regolati dalla legge italiana. Per qualsiasi controversia è competente il Foro di Genova.</p>
            </section>
            <section class="legal-section">
                <h2>10. Contatti</h2>
                <p>Per qualsiasi richiesta relativa ai presenti Termini, contattare:
                    <a href="mailto:simonebrusasco@gmail.com">simonebrusasco@gmail.com</a>
                </p>
            </section>
        </div>
        <div class="legal-footer-nav">
            <a href="privacy.php" class="btn-legal"><i class="fas fa-shield-alt"></i> Privacy Policy</a>
            <a href="cookie.php"  class="btn-legal"><i class="fas fa-cookie"></i> Cookie Policy</a>
            <a href="contatti.php" class="btn-legal"><i class="fas fa-envelope"></i> Contattaci</a>
        </div>
    </div>
</div>

<?php require_once 'Footer.php'; ?>
