<?php
// PAGINE/Footer.php - Il piè di pagina comune a tutte le pagine
// Contiene anche il modale per la gestione dei cookie (completamente lato client)

$paginaAdminPdp = isset($paginaAdmin) ? $paginaAdmin : false;
$basePathPdp    = $paginaAdminPdp ? '../../' : '../';
$baseNavPdp     = $paginaAdminPdp ? '../'    : '';
$utenteLoggato  = isset($_SESSION['user_id']);
?>
    </main>

    <!-- Piè di pagina -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h4 class="footer-title">Navigazione</h4>
                <ul class="footer-links">
                    <li><a href="<?php echo $basePathPdp; ?>index.php">Home</a></li>
                    <li><a href="<?php echo $baseNavPdp; ?>Articoli.php">Articoli</a></li>
                    <li><a href="<?php echo $baseNavPdp; ?>categorie.php">Categorie</a></li>
                    <li><a href="<?php echo $baseNavPdp; ?>contatti.php">Contatti</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4 class="footer-title">Categorie</h4>
                <ul class="footer-links">
                    <li><a href="<?php echo $baseNavPdp; ?>Articoli.php?cat=Serie+A">Serie A</a></li>
                    <li><a href="<?php echo $baseNavPdp; ?>Articoli.php?cat=Premier+League">Premier League</a></li>
                    <li><a href="<?php echo $baseNavPdp; ?>Articoli.php?cat=La+Liga">La Liga</a></li>
                    <li><a href="<?php echo $baseNavPdp; ?>Articoli.php?cat=Champions+League">Champions League</a></li>
                    <li><a href="<?php echo $baseNavPdp; ?>Articoli.php?cat=Nazionale">Nazionale</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4 class="footer-title">Contatti</h4>
                <div class="contact-info">
                    <p><i class="fas fa-envelope"></i> info@unadomenicaallostadio.com</p>
                    <p><i class="fas fa-phone"></i> +39 02 1234567</p>
                    <p><i class="fas fa-map-marker-alt"></i> Genova, Italia</p>
                </div>
                <div class="social-links">
                    <a href="#" class="social-link"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h4 class="footer-title">Info</h4>
                <p class="footer-info">
                    "Una Domenica Allo Stadio" è un blog dedicato agli amanti del calcio.
                    Condividiamo analisi, notizie e commenti sul mondo del calcio italiano e internazionale.
                </p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 Una Domenica Allo Stadio. Tutti i diritti riservati. — Titolare: Simone Brusasco</p>
            <p>
                <a href="<?php echo $baseNavPdp; ?>privacy.php">Privacy Policy</a> |
                <a href="<?php echo $baseNavPdp; ?>termini.php">Termini d'uso</a> |
                <a href="<?php echo $baseNavPdp; ?>cookie.php">Cookie Policy</a>
            </p>
        </div>
    </footer>

    <!-- Modale gestione cookie -->
    <div id="overlayConsenso"
         style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.80); align-items:center; justify-content:center;"
         role="dialog" aria-modal="true" aria-label="Preferenze cookie">

        <div style="background:rgba(12,7,50,0.98); border:2px solid #C934F2; border-radius:18px; padding:28px 24px 24px; max-width:480px; width:94%; max-height:90vh; display:flex; flex-direction:column; box-shadow:0 25px 60px rgba(0,0,0,0.7);">

            <!-- ── PASSO 1: Lettura Privacy Policy ── -->
            <div id="ckPasso1">
                <h2 style="color:#fff; font-size:19px; font-weight:700; margin:0 0 6px; display:flex; align-items:center; gap:10px;">
                    <i class="fas fa-shield-alt" style="color:#C934F2;"></i> Privacy Policy
                </h2>
                <p style="color:rgba(255,255,255,0.55); font-size:13px; margin:0 0 14px;">
                    Scorri fino in fondo per continuare.
                </p>

                <!-- Riquadro con il testo della privacy policy: l'utente deve scorrere -->
                <div id="ckBoxPrivacy"
                     style="background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.12); border-radius:10px; padding:16px 14px; height:260px; overflow-y:auto; font-size:13px; color:rgba(255,255,255,0.75); line-height:1.65; margin-bottom:14px;">

                    <strong style="display:block; color:#fff; margin-bottom:8px;">Titolare del trattamento</strong>
                    <p style="margin:0 0 12px;">Simone Brusasco — Via Borzoli, Genova (Italia) — <a href="mailto:simonebrusasco@gmail.com" style="color:#A7FCDD;">simonebrusasco@gmail.com</a></p>

                    <strong style="display:block; color:#fff; margin-bottom:8px;">Dati trattati (art. 13 GDPR)</strong>
                    <p style="margin:0 0 12px;">Raccogliamo dati di navigazione anonimi (IP, pagine visitate, orario delle richieste) e, in caso di registrazione, email, username e password cifrata con bcrypt. Nessun dato viene venduto a terzi.</p>

                    <strong style="display:block; color:#fff; margin-bottom:8px;">Finalità del trattamento</strong>
                    <p style="margin:0 0 12px;">Autenticazione degli utenti, sicurezza del sito (prevenzione accessi non autorizzati), statistiche anonime aggregate, miglioramento del servizio e adempimento agli obblighi di legge.</p>

                    <strong style="display:block; color:#fff; margin-bottom:8px;">Base giuridica (art. 6 GDPR)</strong>
                    <p style="margin:0 0 6px;">Esecuzione del contratto (art. 6.1.b) per l'autenticazione.</p>
                    <p style="margin:0 0 6px;">Legittimo interesse (art. 6.1.f) per la sicurezza del sito.</p>
                    <p style="margin:0 0 12px;">Consenso (art. 6.1.a) per cookie analitici, marketing e preferenze.</p>

                    <strong style="display:block; color:#fff; margin-bottom:8px;">Cookie utilizzati</strong>
                    <p style="margin:0 0 6px;"><strong style="color:#A7FCDD;">Necessari</strong> — PHPSESSID per la sessione di login. Obbligatori, non disattivabili.</p>
                    <p style="margin:0 0 6px;"><strong style="color:#A7FCDD;">Analitici</strong> — Statistiche anonime sull'utilizzo del sito.</p>
                    <p style="margin:0 0 6px;"><strong style="color:#A7FCDD;">Preferenze</strong> — Memorizza le impostazioni di navigazione dell'utente.</p>
                    <p style="margin:0 0 12px;"><strong style="color:#A7FCDD;">Marketing</strong> — Contenuti e comunicazioni personalizzate.</p>

                    <strong style="display:block; color:#fff; margin-bottom:8px;">Conservazione dei dati</strong>
                    <p style="margin:0 0 12px;">I dati sono conservati per il tempo strettamente necessario secondo gli obblighi di legge. Le preferenze cookie durano 12 mesi, poi vengono cancellate automaticamente.</p>

                    <strong style="display:block; color:#fff; margin-bottom:8px;">I tuoi diritti (artt. 15-22 GDPR)</strong>
                    <p style="margin:0 0 12px;">Hai diritto di accesso, rettifica, cancellazione ("diritto all'oblio"), portabilità e opposizione al trattamento. Puoi esercitarli scrivendo a <a href="mailto:simonebrusasco@gmail.com" style="color:#A7FCDD;">simonebrusasco@gmail.com</a>. Hai anche il diritto di presentare reclamo al Garante per la Protezione dei Dati Personali.</p>

                    <strong style="display:block; color:#fff; margin-bottom:8px;">Sicurezza</strong>
                    <p style="margin:0 0 12px;">Le password non vengono mai salvate in chiaro: usiamo algoritmi di hashing sicuri (bcrypt). I dati sensibili non vengono mai salvati nei cookie, solo sul server.</p>

                    <p style="margin:0; text-align:center; color:rgba(255,255,255,0.35); font-size:12px;">
                        — Fine della Privacy Policy —<br>
                        <a href="<?php echo $baseNavPdp; ?>privacy.php" style="color:#A7FCDD;" target="_blank">Leggi la versione completa</a>
                    </p>
                </div>

                <!-- Suggerimento di scorrimento, sparisce quando si arriva in fondo -->
                <div id="ckSuggerimentoScroll" style="display:flex; align-items:center; gap:8px; color:rgba(255,255,255,0.45); font-size:12px; margin-bottom:14px;">
                    <i class="fas fa-arrow-down" style="color:#C934F2;"></i>
                    Scorri per leggere tutta la policy
                </div>

                <!-- Questo pulsante è disabilitato finché l'utente non scorre fino in fondo -->
                <button id="ckPasso1Avanti"
                        disabled
                        style="width:100%; background:linear-gradient(135deg,#C934F2,#2E3DF3); color:white; border:none; padding:13px; border-radius:10px; font-size:15px; font-weight:700; cursor:not-allowed; opacity:0.4; transition:opacity 0.3s;">
                    Ho letto la Privacy Policy — Continua <i class="fas fa-arrow-right"></i>
                </button>
            </div>

            <!-- ── PASSO 2: Scelta delle preferenze cookie ── -->
            <div id="ckPasso2" style="display:none; flex-direction:column; flex:1; min-height:0;">
                <h2 style="color:#fff; font-size:19px; font-weight:700; margin:0 0 6px; display:flex; align-items:center; gap:10px;">
                    <i class="fas fa-cookie-bite" style="color:#C934F2;"></i> Preferenze Cookie
                </h2>
                <p style="color:rgba(255,255,255,0.55); font-size:13px; margin:0 0 18px;">
                    I cookie necessari sono sempre attivi. Scegli gli altri.
                </p>

                <!-- Cookie necessari: sempre attivi, non modificabili -->
                <div style="display:flex; align-items:center; justify-content:space-between; padding:11px 13px; background:rgba(255,255,255,0.04); border-radius:10px; margin-bottom:7px; opacity:0.65;">
                    <div>
                        <strong style="display:block; color:#fff; font-size:13px; margin-bottom:2px;">
                            <i class="fas fa-lock" style="color:#A7FCDD; margin-right:5px;"></i>Necessari
                        </strong>
                        <span style="color:rgba(255,255,255,0.45); font-size:12px;">Sessione e autenticazione. Non disattivabili.</span>
                    </div>
                    <label style="position:relative; display:inline-block; width:44px; height:24px; flex-shrink:0;">
                        <input type="checkbox" checked disabled style="opacity:0; width:0; height:0; position:absolute;">
                        <span style="display:block; position:absolute; inset:0; background:#A7FCDD; border-radius:24px; cursor:not-allowed;">
                            <span style="position:absolute; top:3px; left:3px; width:18px; height:18px; background:white; border-radius:50%; transform:translateX(20px);"></span>
                        </span>
                    </label>
                </div>

                <!-- Cookie analitici: toggle attivabile dall'utente -->
                <div style="display:flex; align-items:center; justify-content:space-between; padding:11px 13px; background:rgba(255,255,255,0.04); border-radius:10px; margin-bottom:7px;">
                    <div>
                        <strong style="display:block; color:#fff; font-size:13px; margin-bottom:2px;">Analitici</strong>
                        <span style="color:rgba(255,255,255,0.45); font-size:12px;">Statistiche anonime sull'utilizzo del sito.</span>
                    </div>
                    <label style="position:relative; display:inline-block; width:44px; height:24px; flex-shrink:0; cursor:pointer;">
                        <input type="checkbox" id="ck_analitici" style="opacity:0; width:0; height:0; position:absolute;">
                        <span id="sliderAnalitici" style="display:block; position:absolute; inset:0; background:rgba(255,255,255,0.15); border-radius:24px;">
                            <span id="manopolaAnalitici" style="position:absolute; top:3px; left:3px; width:18px; height:18px; background:white; border-radius:50%; transition:transform 0.25s;"></span>
                        </span>
                    </label>
                </div>

                <!-- Cookie preferenze -->
                <div style="display:flex; align-items:center; justify-content:space-between; padding:11px 13px; background:rgba(255,255,255,0.04); border-radius:10px; margin-bottom:7px;">
                    <div>
                        <strong style="display:block; color:#fff; font-size:13px; margin-bottom:2px;">Preferenze</strong>
                        <span style="color:rgba(255,255,255,0.45); font-size:12px;">Memorizza le tue impostazioni di navigazione.</span>
                    </div>
                    <label style="position:relative; display:inline-block; width:44px; height:24px; flex-shrink:0; cursor:pointer;">
                        <input type="checkbox" id="ck_preferenze" style="opacity:0; width:0; height:0; position:absolute;">
                        <span id="sliderPreferenze" style="display:block; position:absolute; inset:0; background:rgba(255,255,255,0.15); border-radius:24px;">
                            <span id="manopolaPreferenze" style="position:absolute; top:3px; left:3px; width:18px; height:18px; background:white; border-radius:50%; transition:transform 0.25s;"></span>
                        </span>
                    </label>
                </div>

                <!-- Cookie marketing -->
                <div style="display:flex; align-items:center; justify-content:space-between; padding:11px 13px; background:rgba(255,255,255,0.04); border-radius:10px; margin-bottom:18px;">
                    <div>
                        <strong style="display:block; color:#fff; font-size:13px; margin-bottom:2px;">Marketing</strong>
                        <span style="color:rgba(255,255,255,0.45); font-size:12px;">Contenuti e comunicazioni personalizzate.</span>
                    </div>
                    <label style="position:relative; display:inline-block; width:44px; height:24px; flex-shrink:0; cursor:pointer;">
                        <input type="checkbox" id="ck_marketing" style="opacity:0; width:0; height:0; position:absolute;">
                        <span id="sliderMarketing" style="display:block; position:absolute; inset:0; background:rgba(255,255,255,0.15); border-radius:24px;">
                            <span id="manopolaMarketing" style="position:absolute; top:3px; left:3px; width:18px; height:18px; background:white; border-radius:50%; transition:transform 0.25s;"></span>
                        </span>
                    </label>
                </div>

                <!-- I tre pulsanti di azione -->
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button id="ckRifiutaTutti"
                        style="flex:1; background:transparent; color:rgba(255,255,255,0.6); border:1px solid rgba(255,255,255,0.25); padding:11px 12px; border-radius:9px; font-size:13px; cursor:pointer; white-space:nowrap;">
                        Rifiuta tutti
                    </button>
                    <button id="ckSalvaScelte"
                        style="flex:1; background:rgba(46,61,243,0.2); color:#A7FCDD; border:1px solid rgba(46,61,243,0.5); padding:11px 12px; border-radius:9px; font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">
                        Salva scelte
                    </button>
                    <button id="ckAccettaTutti"
                        style="flex:1; background:linear-gradient(135deg,#C934F2,#2E3DF3); color:white; border:none; padding:11px 12px; border-radius:9px; font-size:13px; font-weight:700; cursor:pointer; white-space:nowrap;">
                        Accetta tutti
                    </button>
                </div>

                <!-- Messaggio di conferma salvataggio -->
                <div id="ckConferma" style="display:none; align-items:center; gap:8px; color:#2ed573; font-size:13px; margin-top:12px; padding:10px 14px; background:rgba(46,213,115,0.1); border:1px solid #2ed573; border-radius:8px;">
                    <i class="fas fa-check-circle"></i> Preferenze salvate.
                </div>
            </div>

        </div>
    </div>

    <!-- Pulsante FAB sempre visibile in basso a destra per riaprire le preferenze -->
    <button id="btnPreferenzeCookie"
        style="position:fixed; bottom:22px; right:22px; z-index:9990; background:rgba(18,11,73,0.95); border:2px solid #C934F2; color:#A7FCDD; padding:10px 18px; border-radius:30px; font-size:13px; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:8px; box-shadow:0 4px 20px rgba(201,52,242,0.3);">
        <i class="fas fa-cookie-bite"></i> Preferenze Cookie
    </button>

    <!-- Carico il file JavaScript principale -->
    <script src="<?php echo $basePathPdp; ?>JS/Main.js"></script>

</body>
</html>
