<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'Header.php';
?>
<div class="container">
    <div class="legal-page">
        <div class="legal-header">
            <h1 class="section-title"><i class="fas fa-cookie-bite"></i> Cookie Policy</h1>
            <p class="legal-subtitle">Informativa sull'utilizzo dei cookie sul sito "Una Domenica Allo Stadio"</p>
            <div class="legal-date"><i class="fas fa-calendar-alt"></i> Ultimo aggiornamento: Marzo 2026</div>
        </div>
        <div class="legal-sections">
            <section class="legal-section">
                <h2>1. Cosa sono i cookie</h2>
                <p>I cookie sono piccoli file di testo che i siti visitati inviano al browser dell'utente e vengono memorizzati sul dispositivo. Vengono poi ritrasmessi ai siti ad ogni successiva visita.</p>
            </section>
            <section class="legal-section">
                <h2>2. Tipologie di cookie utilizzati</h2>
                <h3>Cookie tecnici (necessari)</h3>
                <p>Utilizzati per il funzionamento del sito e per la gestione delle sessioni di autenticazione. Non richiedono consenso.</p>
                <ul>
                    <li><strong>PHPSESSID</strong> – gestione sessione utente (durata: sessione del browser)</li>
                </ul>
                <h3>Cookie analitici (anonimi)</h3>
                <p>Utilizzati per raccogliere informazioni statistiche aggregate sull'utilizzo del sito in forma anonima.</p>
            </section>
            <section class="legal-section">
                <h2>3. Cookie di terze parti</h2>
                <p>Il sito utilizza le seguenti librerie esterne che potrebbero impostare cookie propri:</p>
                <ul>
                    <li><strong>Font Awesome</strong> (cdnjs.cloudflare.com) – icone vettoriali</li>
                </ul>
            </section>
            <section class="legal-section">
                <h2>4. Gestione dei cookie</h2>
                <p>L'utente può gestire o disabilitare i cookie attraverso le impostazioni del proprio browser. Si avverte però che la disabilitazione dei cookie tecnici potrebbe compromettere il funzionamento del sito (es. impossibilità di effettuare il login).</p>
            </section>
            <section class="legal-section">
                <h2>5. Contatti</h2>
                <p>Per informazioni: <a href="mailto:simonebrusasco@gmail.com">simonebrusasco@gmail.com</a></p>
            </section>
        </div>
        <div class="legal-footer-nav">
            <a href="privacy.php" class="btn-legal"><i class="fas fa-shield-alt"></i> Privacy Policy</a>
            <a href="termini.php" class="btn-legal"><i class="fas fa-file-contract"></i> Termini d'uso</a>
            <a href="contatti.php" class="btn-legal"><i class="fas fa-envelope"></i> Contattaci</a>
        </div>
    </div>
</div>

<?php require_once 'Footer.php'; ?>
