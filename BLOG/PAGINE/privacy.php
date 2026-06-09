<?php
// PAGINE/privacy.php – Privacy Policy
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'Header.php';
?>
<div class="container">
    <div class="legal-page">

        <div class="legal-header">
            <h1 class="section-title"><i class="fas fa-shield-alt"></i> Privacy Policy</h1>
            <p class="legal-subtitle">
                Informativa sul trattamento dei dati personali<br>
                ai sensi dell'art. 13 del Regolamento (UE) 2016/679 (GDPR)
            </p>
            <div class="legal-date"><i class="fas fa-calendar-alt"></i> Ultimo aggiornamento: Marzo 2026</div>
        </div>

        <div class="legal-intro">
            <p>La presente Privacy Policy descrive le modalità di trattamento dei dati personali degli utenti
            che consultano e utilizzano il sito web (di seguito "Sito"), in conformità al Regolamento (UE)
            2016/679 ("GDPR") e alla normativa nazionale vigente.</p>
        </div>

        <div class="legal-toc">
            <h3><i class="fas fa-list"></i> Indice</h3>
            <ol>
                <li><a href="#titolare">Titolare del trattamento</a></li>
                <li><a href="#tipologie">Tipologie di dati trattati</a></li>
                <li><a href="#finalita">Finalità del trattamento</a></li>
                <li><a href="#base">Base giuridica del trattamento</a></li>
                <li><a href="#modalita">Modalità del trattamento e sicurezza</a></li>
                <li><a href="#conservazione">Conservazione dei dati</a></li>
                <li><a href="#comunicazione">Comunicazione e diffusione dei dati</a></li>
                <li><a href="#trasferimento">Trasferimento dei dati extra UE</a></li>
                <li><a href="#diritti">Diritti dell'interessato</a></li>
                <li><a href="#reclamo">Reclamo all'Autorità di controllo</a></li>
                <li><a href="#modifiche">Modifiche alla presente Privacy Policy</a></li>
            </ol>
        </div>

        <div class="legal-sections">

            <section class="legal-section" id="titolare">
                <h2>1. Titolare del trattamento</h2>
                <p>Il Titolare del trattamento dei dati personali è:</p>
                <div class="legal-info-box">
                    <p><strong>Titolare:</strong> Simone Brusasco</p>
                    <p><strong>Sede:</strong> Via Borzoli, Genova (Italia)</p>
                    <p><strong>Email di contatto:</strong>
                        <a href="mailto:simonebrusasco@gmail.com">simonebrusasco@gmail.com</a>
                    </p>
                </div>
                <p>Il Titolare determina le finalità e i mezzi del trattamento dei dati personali.</p>
            </section>

            <section class="legal-section" id="tipologie">
                <h2>2. Tipologie di dati trattati</h2>
                <h3>2.1 Dati di navigazione</h3>
                <p>I sistemi informatici e le procedure software preposte al funzionamento del Sito
                acquisiscono automaticamente alcuni dati personali, tra cui:</p>
                <ul>
                    <li>indirizzi IP</li>
                    <li>nomi a dominio dei dispositivi utilizzati</li>
                    <li>URI delle risorse richieste</li>
                    <li>orario della richiesta</li>
                    <li>parametri relativi al sistema operativo e all'ambiente informatico dell'utente</li>
                </ul>
                <p>Tali dati sono utilizzati al solo fine di ricavare informazioni statistiche anonime e
                per controllare il corretto funzionamento del Sito.</p>

                <h3>2.2 Dati forniti volontariamente dall'utente</h3>
                <p>In caso di registrazione o utilizzo di funzionalità che richiedono autenticazione,
                possono essere raccolti:</p>
                <ul>
                    <li>nome e cognome (se richiesti)</li>
                    <li>indirizzo email</li>
                    <li>username</li>
                    <li>password (trattata esclusivamente in forma cifrata/hash)</li>
                    <li>eventuali ulteriori dati forniti volontariamente dall'utente</li>
                </ul>
            </section>

            <section class="legal-section" id="finalita">
                <h2>3. Finalità del trattamento</h2>
                <p>I dati personali sono trattati per le seguenti finalità:</p>
                <ul>
                    <li>consentire la registrazione e la gestione degli account utenti</li>
                    <li>permettere l'autenticazione e l'accesso alle aree riservate</li>
                    <li>garantire la sicurezza del Sito e prevenire accessi non autorizzati</li>
                    <li>adempiere ad obblighi di legge</li>
                    <li>gestire richieste di assistenza o supporto</li>
                    <li>migliorare l'esperienza di navigazione e i servizi offerti</li>
                </ul>
            </section>

            <section class="legal-section" id="base">
                <h2>4. Base giuridica del trattamento</h2>
                <p>Il trattamento dei dati personali si fonda sulle seguenti basi giuridiche:</p>
                <ul>
                    <li>esecuzione di un contratto o di misure precontrattuali (art. 6, par. 1, lett. b GDPR)</li>
                    <li>adempimento di obblighi legali (art. 6, par. 1, lett. c GDPR)</li>
                    <li>legittimo interesse del Titolare (art. 6, par. 1, lett. f GDPR)</li>
                    <li>consenso dell'interessato, ove richiesto (art. 6, par. 1, lett. a GDPR)</li>
                </ul>
            </section>

            <section class="legal-section" id="modalita">
                <h2>5. Modalità del trattamento e sicurezza</h2>
                <p>Il trattamento dei dati personali avviene mediante strumenti informatici e telematici,
                nel rispetto dei principi di:</p>
                <ul>
                    <li>liceità</li>
                    <li>correttezza</li>
                    <li>trasparenza</li>
                    <li>minimizzazione</li>
                    <li>integrità e riservatezza</li>
                </ul>
                <p>Sono adottate adeguate misure di sicurezza tecniche e organizzative per proteggere i dati
                da accessi non autorizzati, perdita, distruzione o divulgazione indebita.</p>
                <div class="legal-highlight">
                    <i class="fas fa-lock"></i>
                    <p>Le password non vengono mai memorizzate in chiaro e sono protette tramite algoritmi
                    di hashing sicuri.</p>
                </div>
            </section>

            <section class="legal-section" id="conservazione">
                <h2>6. Conservazione dei dati</h2>
                <p>I dati personali sono conservati per il tempo strettamente necessario al conseguimento
                delle finalità per cui sono stati raccolti e, comunque:</p>
                <ul>
                    <li>per tutta la durata del rapporto con l'utente</li>
                    <li>nei limiti previsti dalla normativa vigente</li>
                </ul>
                <p>Al termine del periodo di conservazione, i dati saranno cancellati o resi anonimi.</p>
            </section>

            <section class="legal-section" id="comunicazione">
                <h2>7. Comunicazione e diffusione dei dati</h2>
                <p>I dati personali <strong>non sono diffusi</strong>. Possono essere comunicati a:</p>
                <ul>
                    <li>fornitori di servizi tecnici e di hosting</li>
                    <li>soggetti autorizzati dal Titolare</li>
                    <li>autorità competenti in caso di obbligo di legge</li>
                </ul>
                <p>Tali soggetti trattano i dati in qualità di Responsabili del trattamento o Autonomi titolari.</p>
            </section>

            <section class="legal-section" id="trasferimento">
                <h2>8. Trasferimento dei dati extra UE</h2>
                <p>Qualora i dati personali siano trasferiti verso Paesi extra UE, il trasferimento avverrà
                nel rispetto delle garanzie previste dal GDPR, quali:</p>
                <ul>
                    <li>decisioni di adeguatezza della Commissione Europea</li>
                    <li>clausole contrattuali standard</li>
                </ul>
            </section>

            <section class="legal-section" id="diritti">
                <h2>9. Diritti dell'interessato</h2>
                <p>L'utente può esercitare in qualsiasi momento i diritti previsti dagli artt. 15-22
                del GDPR, tra cui:</p>
                <div class="rights-grid">
                    <div class="right-item"><i class="fas fa-eye"></i><span>diritto di accesso</span></div>
                    <div class="right-item"><i class="fas fa-edit"></i><span>diritto di rettifica</span></div>
                    <div class="right-item"><i class="fas fa-trash"></i><span>diritto alla cancellazione</span></div>
                    <div class="right-item"><i class="fas fa-pause-circle"></i><span>diritto di limitazione del trattamento</span></div>
                    <div class="right-item"><i class="fas fa-download"></i><span>diritto alla portabilità dei dati</span></div>
                    <div class="right-item"><i class="fas fa-hand-paper"></i><span>diritto di opposizione</span></div>
                    <div class="right-item"><i class="fas fa-undo"></i><span>diritto di revocare il consenso</span></div>
                </div>
                <p style="margin-top:20px;">Le richieste possono essere inviate al Titolare tramite email
                all'indirizzo:
                    <a href="mailto:simonebrusasco@gmail.com">simonebrusasco@gmail.com</a>
                </p>
            </section>

            <section class="legal-section" id="reclamo">
                <h2>10. Reclamo all'Autorità di controllo</h2>
                <p>L'interessato ha il diritto di proporre reclamo al <strong>Garante per la protezione
                dei dati personali</strong> qualora ritenga che il trattamento dei propri dati violi
                la normativa vigente.</p>
            </section>

            <section class="legal-section" id="modifiche">
                <h2>11. Modifiche alla presente Privacy Policy</h2>
                <p>Il Titolare si riserva il diritto di modificare la presente Privacy Policy in
                qualsiasi momento.</p>
                <p>Le modifiche saranno pubblicate su questa pagina e, ove necessario, comunicate
                agli utenti.</p>
            </section>

        </div>

        <div class="legal-footer-nav">
            <a href="termini.php"  class="btn-legal"><i class="fas fa-file-contract"></i> Termini d'uso</a>
            <a href="cookie.php"   class="btn-legal"><i class="fas fa-cookie"></i> Cookie Policy</a>
            <a href="contatti.php" class="btn-legal"><i class="fas fa-envelope"></i> Contattaci</a>
        </div>
    </div>
</div>

<?php require_once 'Footer.php'; ?>
