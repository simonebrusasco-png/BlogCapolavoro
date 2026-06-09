// JS/Main.js
// Questo è il file JavaScript principale del blog
// Uso una IIFE (funzione che si chiama da sola) per non sporcare il namespace globale

(function () {
    'use strict';

    // MENU LATERALE (SIDEBAR)
    // Gestisco l'apertura e chiusura del menu hamburger
    function avviaMenuLaterale() {
        var btnApri    = document.getElementById('btnHamburger');
        var btnChiudi  = document.getElementById('btnChiudiMenu');
        var menuLatera = document.getElementById('menuLaterale');
        var sfondo     = document.getElementById('sfondoMenu');

        // Funzione per aprire il menu
        function apriMenu() {
            if (!menuLatera || !sfondo) return;
            menuLatera.classList.add('active');
            sfondo.classList.add('active');
            document.body.style.overflow = 'hidden'; // blocco lo scroll della pagina
        }

        // Funzione per chiudere il menu
        function chiudiMenu() {
            if (!menuLatera || !sfondo) return;
            menuLatera.classList.remove('active');
            sfondo.classList.remove('active');
            document.body.style.overflow = ''; // riabilito lo scroll
        }

        if (btnApri)    btnApri.addEventListener('click', apriMenu);
        if (btnChiudi)  btnChiudi.addEventListener('click', chiudiMenu);
        if (sfondo)     sfondo.addEventListener('click', chiudiMenu);

        // Chiudo il menu anche premendo Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menuLatera && menuLatera.classList.contains('active')) chiudiMenu();
        });

        // Quando clicco su una categoria nel menu, navigo alla pagina articoli con il filtro
        document.querySelectorAll('.voce-categoria').forEach(function (elem) {
            elem.addEventListener('click', function () {
                var categoria = this.getAttribute('data-category');
                var paese     = this.getAttribute('data-country');
                var base      = document.body.dataset.navBase || '';
                if (categoria)  window.location.href = base + 'Articoli.php?cat='    + encodeURIComponent(categoria);
                else if (paese) window.location.href = base + 'Articoli.php?country=' + encodeURIComponent(paese);
            });
        });
    }

    // RICERCA NELL'HEADER
    // Gestisco la barra di ricerca sempre visibile in cima
    function avviaRicercaHeader() {
        var campoRicerca = document.querySelector('.campo-ricerca');
        var btnRicerca   = document.querySelector('.btn-ricerca');

        // Funzione che esegue la ricerca navigando alla pagina ricerca.php
        function eseguiRicerca() {
            if (!campoRicerca) return;
            var testo = campoRicerca.value.trim();
            if (testo) {
                window.location.href = (document.body.dataset.navBase || '') + 'ricerca.php?q=' + encodeURIComponent(testo);
            } else {
                alert('Inserisci un termine di ricerca');
            }
        }

        if (btnRicerca)   btnRicerca.addEventListener('click', eseguiRicerca);
        if (campoRicerca) campoRicerca.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') eseguiRicerca();
        });
    }

    // RICERCA — funzione globale per azzerare i filtri
    window.clearSearch = function() {
        // Torno alla pagina ricerca senza nessun filtro
        var basePath = window.location.pathname;
        window.location.href = basePath;
    };

    // GESTIONE COOKIE
    function avviaCookie() {
        var overlay  = document.getElementById('overlayConsenso');
        var btnPrefs = document.getElementById('btnPreferenzeCookie');
        if (!overlay) return;

        var NOME_COOKIE = 'blog_consenso_cookie';

        // Leggo il cookie del consenso dal browser
        // document.cookie è una stringa con tutti i cookie: "nome1=val1; nome2=val2"
        function leggiConsenso() {
            try {
                // Cerco il cookie con il nome corretto usando una regex
                var match = document.cookie.match(/(?:^|;\s*)blog_consenso_cookie=([^;]+)/);
                if (match) {
                    // JSON.parse converte la stringa JSON salvata nel cookie in un oggetto
                    var dati = JSON.parse(decodeURIComponent(match[1]));
                    // Verifico che i dati siano validi controllando la data di salvataggio
                    if (dati && dati.salvato_il) return dati;
                }
            } catch(e) {}
            return null; // se non trovo il cookie restituisco null
        }

        // Scrivo il cookie del consenso nel browser
        // Uso document.cookie perché il cookie deve essere lato client (httponly:false)
        function scriviConsenso(dati) {
            try {
                var valore  = encodeURIComponent(JSON.stringify(dati));
                // Calcolo la data di scadenza: 365 giorni da adesso
                var scadenza = new Date(Date.now() + 365 * 24 * 3600 * 1000).toUTCString();
                // https → aggiungo Secure per inviare il cookie solo su connessioni cifrate
                var sicuro   = location.protocol === 'https:' ? '; Secure' : '';
                // Scrivo il cookie: nome=valore; expires=data; path=/; SameSite=Lax
                // path=/ significa che il cookie è valido in tutte le pagine del sito
                document.cookie = NOME_COOKIE + '=' + valore + '; expires=' + scadenza + '; path=/; SameSite=Lax' + sicuro;
            } catch(e) {}
        }

        // Aggiorno visivamente uno switch toggle (on/off)
        function impostaToggle(idInput, idSlider, idManopola, attivo) {
            var inp      = document.getElementById(idInput);
            var slider   = document.getElementById(idSlider);
            var manopola = document.getElementById(idManopola);
            if (inp)      inp.checked = attivo;
            if (slider)   slider.style.background = attivo ? '#C934F2' : 'rgba(255,255,255,0.15)';
            if (manopola) manopola.style.transform = attivo ? 'translateX(20px)' : 'translateX(0)';
        }

        // Leggo se uno switch toggle è attivo
        function leggiToggle(idInput) {
            var el = document.getElementById(idInput);
            return !!(el && el.checked);
        }

        // Aggiungo il listener "change" ad ogni toggle per aggiornare la grafica
        ['Analitici', 'Preferenze', 'Marketing'].forEach(function(nome) {
            var id  = 'ck_' + nome.toLowerCase();
            var inp = document.getElementById(id);
            if (inp) inp.addEventListener('change', function() {
                impostaToggle(id, 'slider' + nome, 'manopola' + nome, this.checked);
            });
        });

        // Elementi dei due passi del modale
        var passo1      = document.getElementById('ckPasso1');
        var passo2      = document.getElementById('ckPasso2');
        var boxPrivacy  = document.getElementById('ckBoxPrivacy');
        var sugg_scroll = document.getElementById('ckSuggerimentoScroll');
        var btnAvanti   = document.getElementById('ckPasso1Avanti');

        // Mostro il passo 1: lettura della privacy policy
        function mostraPasso1() {
            if (passo1) passo1.style.display = 'block';
            if (passo2) passo2.style.display = 'none';
            if (boxPrivacy) boxPrivacy.scrollTop = 0; // porto in cima il testo
            // Il bottone è disabilitato finché non si arriva in fondo
            if (btnAvanti) {
                btnAvanti.disabled = true;
                btnAvanti.style.opacity = '0.4';
                btnAvanti.style.cursor  = 'not-allowed';
            }
            if (sugg_scroll) sugg_scroll.style.display = 'flex';
        }

        // Mostro il passo 2: scelta delle preferenze cookie
        function mostraPasso2(preferenze) {
            if (passo1) passo1.style.display = 'none';
            if (passo2) passo2.style.display = 'flex';
            var salvato = document.getElementById('ckConferma');
            if (salvato) salvato.style.display = 'none';
            // Imposto i toggle in base alle preferenze già salvate
            impostaToggle('ck_analitici',   'sliderAnalitici',   'manopolaAnalitici',   !!(preferenze && preferenze.analitici));
            impostaToggle('ck_preferenze',  'sliderPreferenze',  'manopolaPreferenze',  !!(preferenze && preferenze.preferenze));
            impostaToggle('ck_marketing',   'sliderMarketing',   'manopolaMarketing',   !!(preferenze && preferenze.marketing));
        }

        // Apro il modale
        function apriModale(daFab) {
            overlay.style.display = 'flex';
            if (daFab) {
                // Se apro dal bottone FAB, mostro direttamente il passo 2 con le preferenze salvate
                mostraPasso2(leggiConsenso());
            } else {
                // Se è la prima visita, mostro il passo 1 con la privacy policy
                mostraPasso1();
            }
        }

        function chiudiModale() { overlay.style.display = 'none'; }

        // Sblocco il bottone "Continua" solo quando l'utente ha scorso fino in fondo
        if (boxPrivacy) {
            boxPrivacy.addEventListener('scroll', function() {
                // Verifico se l'utente è arrivato in fondo al testo (-8px di margine)
                var arrivatoInFondo = boxPrivacy.scrollTop + boxPrivacy.clientHeight >= boxPrivacy.scrollHeight - 8;
                if (arrivatoInFondo && btnAvanti && btnAvanti.disabled) {
                    // Abilito il bottone
                    btnAvanti.disabled = false;
                    btnAvanti.style.opacity = '1';
                    btnAvanti.style.cursor  = 'pointer';
                    if (sugg_scroll) sugg_scroll.style.display = 'none';
                }
            });
        }

        // Passo 1 → Passo 2: clicco "Ho letto la Privacy Policy"
        if (btnAvanti) {
            btnAvanti.addEventListener('click', function() {
                if (!this.disabled) mostraPasso2(leggiConsenso());
            });
        }

        // Salvo le preferenze cookie e chiudo il modale dopo 1.3 secondi
        function salvaPreferenze(analitici, preferenze, marketing) {
            scriviConsenso({
                necessari:  true,      // i cookie necessari sono sempre attivi
                analitici:  analitici,
                marketing:  marketing,
                preferenze: preferenze,
                salvato_il: new Date().toISOString(), // salvo la data di consenso
                versione:   1
            });
            // Mostro il messaggio di conferma
            var conferma = document.getElementById('ckConferma');
            if (conferma) conferma.style.display = 'flex';
            setTimeout(chiudiModale, 1300); // chiudo automaticamente dopo 1.3s
        }

        // Pulsanti di azione nel passo 2
        var btnAccetta = document.getElementById('ckAccettaTutti');
        var btnRifiuta = document.getElementById('ckRifiutaTutti');
        var btnSalva   = document.getElementById('ckSalvaScelte');

        if (btnAccetta) btnAccetta.addEventListener('click', function() { salvaPreferenze(true,  true,  true);  });
        if (btnRifiuta) btnRifiuta.addEventListener('click', function() { salvaPreferenze(false, false, false); });
        if (btnSalva)   btnSalva.addEventListener('click',   function() {
            salvaPreferenze(leggiToggle('ck_analitici'), leggiToggle('ck_preferenze'), leggiToggle('ck_marketing'));
        });

        // Bottone FAB (il piccolo bottone cookie in basso a destra)
        if (btnPrefs) {
            btnPrefs.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                apriModale(true); // true = apro dal FAB, vado direttamente al passo 2
            });
        }

        // Banner di benvenuto dopo la registrazione
        var btnApriDaBanner  = document.getElementById('btnApriPreferenzeCookie');
        var btnChiudiBanner  = document.getElementById('btnChiudiBenvenuto');
        var bannerBenvenuto  = document.getElementById('bannerBenvenuto');

        if (btnApriDaBanner) {
            btnApriDaBanner.addEventListener('click', function() {
                if (bannerBenvenuto) bannerBenvenuto.style.display = 'none';
                apriModale(false); // mostro dal passo 1
            });
        }
        if (btnChiudiBanner) {
            btnChiudiBanner.addEventListener('click', function() {
                if (bannerBenvenuto) bannerBenvenuto.style.display = 'none';
                // Se non ha mai salvato, salvo solo i necessari
                if (!leggiConsenso()) salvaPreferenze(false, false, false);
            });
        }

        // Chiudo il modale cliccando fuori o premendo ESC, ma solo se il consenso è già stato dato
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay && leggiConsenso()) chiudiModale();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && overlay.style.display === 'flex' && leggiConsenso()) chiudiModale();
        });

        var utenteLoggato = document.body.dataset.loggedIn === 'true';
        if (!utenteLoggato) {
            document.cookie = NOME_COOKIE + '=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
            var flagChiave = 'cookieModalShown';
            if (!sessionStorage.getItem(flagChiave)) {
                sessionStorage.setItem(flagChiave, '1');
                apriModale(false);
            }
        } else if (!leggiConsenso()) {
            apriModale(false);
        }
    }

    // FORM DI REGISTRAZIONE
    // Gestisco la barra della forza password e la conferma password
    function avviaFormRegistrazione() {
        var inputPassword = document.getElementById('password');
        var inputConferma = document.getElementById('confirm_password');
        var barraForza    = document.querySelector('.barra-forza');
        var testoForza    = document.getElementById('testoForza');
        var inputUsername = document.getElementById('username');

        // Calcolo la forza della password mentre l'utente scrive
        if (inputPassword && barraForza && testoForza) {
            inputPassword.addEventListener('input', function () {
                var p = this.value, punteggio = 0;
                // Ogni criterio aggiunge un punto al punteggio
                if (p.length >= 8)            punteggio++;
                if (p.length >= 12)           punteggio++;
                if (/[A-Z]/.test(p))          punteggio++;
                if (/[0-9]/.test(p))          punteggio++;
                if (/[^A-Za-z0-9]/.test(p))   punteggio++;
                var colori = ['#ff4757','#ffa502','#ffd32a','#7bed9f','#2ed573'];
                var etichette = ['Molto debole','Debole','Discreta','Buona','Eccellente'];
                var i = Math.min(punteggio, 4);
                barraForza.style.width           = ((i+1)*20) + '%';
                barraForza.style.backgroundColor = colori[i];
                testoForza.textContent           = etichette[i];
                testoForza.style.color           = colori[i];
            });
        }

        // Mostro se le due password coincidono
        if (inputConferma && inputPassword) {
            inputConferma.addEventListener('input', function () {
                var coincidono = inputPassword.value === this.value;
                this.style.borderColor = coincidono ? '#A7FCDD' : '#ff4757';
                this.style.boxShadow   = coincidono ? '0 0 0 3px rgba(167,252,221,0.2)' : '0 0 0 3px rgba(255,71,87,0.2)';
            });
        }

        // Controllo in tempo reale se lo username è disponibile (chiamata AJAX all'API)
        if (inputUsername) {
            var timer;
            inputUsername.addEventListener('input', function () {
                clearTimeout(timer);
                var valore = this.value.trim();
                var elem   = this;
                if (valore.length >= 3) {
                    // Aspetto 500ms prima di fare la chiamata, per non spammare il server
                    timer = setTimeout(function () {
                        fetch('../API/UserHandler.php?azione=controlla_username&username=' + encodeURIComponent(valore))
                            .then(function (r) { return r.json(); })
                            .then(function (d) {
                                elem.style.borderColor = d.disponibile ? '#2ed573' : '#ff4757';
                                elem.style.boxShadow   = d.disponibile ? '0 0 0 3px rgba(46,213,115,0.2)' : '0 0 0 3px rgba(255,71,87,0.2)';
                            }).catch(function () {});
                    }, 500);
                }
            });
        }
    }

    // FORM IMPOSTAZIONI PROFILO
    // Gestisco l'aggiornamento del profilo e cambio password via AJAX
    function avviaFormImpostazioni() {
        // Mostra un messaggio di successo o errore
        function mostraMessaggio(successo, testo) {
            var elSuccesso = document.getElementById('messaggioSuccesso');
            var elErrore   = document.getElementById('messaggioErrore');
            if (!elSuccesso || !elErrore) return;
            elSuccesso.style.display = elErrore.style.display = 'none';
            var el = successo ? elSuccesso : elErrore;
            el.innerHTML     = '<i class="fas fa-' + (successo ? 'check' : 'exclamation') + '-circle"></i> ' + testo;
            el.style.display = 'block';
            el.scrollIntoView({ behavior: 'smooth' });
        }

        // Form aggiornamento dati profilo
        var formProfilo = document.getElementById('formProfilo');
        if (formProfilo) {
            formProfilo.addEventListener('submit', function (e) {
                e.preventDefault();
                var fd = new FormData();
                fd.append('azione',   'aggiorna_profilo');
                fd.append('nome',     document.getElementById('sNome').value);
                fd.append('cognome',  document.getElementById('sCognome').value);
                fd.append('username', document.getElementById('sUsername').value);
                fd.append('email',    document.getElementById('sEmail').value);
                // Invio i dati all'API con fetch (AJAX)
                fetch('../API/UserHandler.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) { mostraMessaggio(d.successo, d.messaggio); })
                    .catch(function () { mostraMessaggio(false, 'Errore di connessione'); });
            });
        }

        // Form cambio password
        var formPassword = document.getElementById('formPassword');
        if (formPassword) {
            formPassword.addEventListener('submit', function (e) {
                e.preventDefault();
                var nuovaPass    = document.getElementById('nuovaPass');
                var confermaPass = document.getElementById('confermaPass');
                if (nuovaPass && confermaPass && nuovaPass.value !== confermaPass.value) {
                    return mostraMessaggio(false, 'Le password non coincidono');
                }
                var fd   = new FormData();
                var form = this;
                fd.append('azione',            'cambia_password');
                fd.append('password_corrente', document.getElementById('passCorrente').value);
                fd.append('nuova_password',    nuovaPass ? nuovaPass.value : '');
                fd.append('conferma_password', confermaPass ? confermaPass.value : '');
                fetch('../API/UserHandler.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) { mostraMessaggio(d.successo, d.messaggio); if (d.successo) form.reset(); })
                    .catch(function () { mostraMessaggio(false, 'Errore'); });
            });
        }
    }

    // PULSANTI LIKE
    // Gestisco il like/unlike degli articoli via AJAX
    function avviaLike() {
        document.querySelectorAll('.btn-like[data-id-articolo]').forEach(function (btn) {
            if (btn.classList.contains('btn-like-completo')) return;
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var id       = this.dataset.idArticolo;
                var apiPath  = this.dataset.pathApi || '../API/LikeHandler.php';
                var giaLiked = this.classList.contains('liked');
                var contaEl  = this.closest('.likes-articolo') && this.closest('.likes-articolo').querySelector('.conta-like');
                var self     = this;
                self.classList.add('loading');
                var fd = new FormData();
                fd.append('id_articolo', id);
                fd.append('azione', giaLiked ? 'rimuovi_like' : 'aggiungi_like');
                fetch(apiPath, { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        self.classList.remove('loading');
                        if (d.successo) {
                            if (giaLiked) { self.classList.remove('liked'); self.querySelector('i').className = 'far fa-heart'; }
                            else          { self.classList.add('liked');    self.querySelector('i').className = 'fas fa-heart'; }
                            if (contaEl) contaEl.textContent = d.likes;
                        } else { alert(d.messaggio || 'Errore'); }
                    })
                    .catch(function () { self.classList.remove('loading'); alert('Errore di connessione'); });
            });
        });
    }

    // UPLOAD AVATAR
    // Permetto all'utente di cambiare la sua foto profilo
    window.cambiaAvatar = function () {
        var input    = document.createElement('input');
        input.type   = 'file';
        input.accept = 'image/jpeg,image/png,image/gif';

        input.onchange = function (e) {
            var file = e.target.files[0];
            if (!file) return;
            // Valido lato client la dimensione massima (5MB)
            if (file.size > 5 * 1024 * 1024) { alert("L'immagine non deve superare 5MB"); return; }
            if (['image/jpeg','image/png','image/gif'].indexOf(file.type) === -1) { alert('Usa JPG, PNG o GIF'); return; }

            // Uso FileReader per mostrare un'anteprima prima dell'upload
            var reader = new FileReader();
            reader.onload = function (ev) {
                var vecchio = document.getElementById('modaleAnteprimaAvatar');
                if (vecchio) vecchio.remove();

                var modale = document.createElement('div');
                modale.id        = 'modaleAnteprimaAvatar';
                modale.className = 'avatar-preview-modal';
                modale.innerHTML =
                    '<div class="preview-content">' +
                    '<h3>Anteprima avatar</h3>' +
                    '<img src="' + ev.target.result + '" class="preview-image" alt="Anteprima">' +
                    '<div class="preview-actions">' +
                    '<button id="btnConfermaAvatar" class="btn-confirm"><i class="fas fa-check"></i> Conferma</button>' +
                    '<button id="btnAnnullaAvatar"  class="btn-cancel"><i class="fas fa-times"></i> Annulla</button>' +
                    '</div></div>';
                document.body.appendChild(modale);

                document.getElementById('btnConfermaAvatar').addEventListener('click', function () {
                    caricaAvatar(this, file, modale);
                });
                document.getElementById('btnAnnullaAvatar').addEventListener('click', function () {
                    modale.remove();
                });
            };
            reader.readAsDataURL(file);
        };
        input.click();
    };

    // Esegue l'upload dell'avatar al server tramite fetch (AJAX con FormData)
    function caricaAvatar(btn, file, modale) {
        var btnAvatar  = document.querySelector('.btn-cambia-avatar');
        var vecchioAv  = btnAvatar ? (btnAvatar.dataset.vecchioAvatar || '') : '';
        var baseApi    = btnAvatar ? (btnAvatar.dataset.baseApi || '../') : '../';
        var urlApi     = baseApi + 'API/UserHandler.php';

        var fd = new FormData();
        fd.append('avatar',          file);
        fd.append('azione',          'aggiorna_avatar');
        fd.append('vecchio_avatar',  vecchioAv);

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Caricamento...';
        btn.disabled  = true;

        fetch(urlApi, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (dati) {
                if (dati.successo) {
                    var imgProfilo = document.querySelector('.img-avatar-profilo');
                    if (imgProfilo) imgProfilo.src = baseApi + 'IMG/' + dati.avatar + '?t=' + Date.now();
                    modale.remove();
                    setTimeout(function () { location.reload(); }, 800);
                } else {
                    alert('Errore: ' + dati.messaggio);
                    btn.innerHTML = '<i class="fas fa-check"></i> Conferma';
                    btn.disabled  = false;
                }
            })
            .catch(function () {
                alert('Errore di connessione. Riprova.');
                btn.innerHTML = '<i class="fas fa-check"></i> Conferma';
                btn.disabled  = false;
            });
    }

    // FORM CONTATTI
    // Simulo l'invio del form di contatto
    function avviaFormContatti() {
        var form = document.getElementById('formContatti');
        if (!form) return;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = this.querySelector('button[type=submit]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Invio...';
            btn.disabled  = true;
            var f = this;
            setTimeout(function () {
                var ok = document.getElementById('confermaContatto');
                if (ok) { ok.style.display = 'block'; ok.scrollIntoView({ behavior: 'smooth' }); }
                f.reset();
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Invia messaggio';
                btn.disabled  = false;
            }, 1200);
        });
    }

    // FUNZIONE GLOBALE: escape HTML

    window.escapaHtml = function (s) {
        return String(s)
            .replace(/&/g,'&amp;')
            .replace(/</g,'&lt;')
            .replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;')
            .replace(/'/g,'&#039;');
    };

    // AVVIO — chiamo tutte le funzioni quando la pagina è pronta
    // DOMContentLoaded si attiva quando il browser ha finito di caricare l'HTML
    document.addEventListener('DOMContentLoaded', function () {
        avviaMenuLaterale();
        avviaRicercaHeader();
        avviaFormRegistrazione();
        avviaFormImpostazioni();
        avviaFormContatti();
        avviaLike();
        avviaCookie(); // avvio la gestione cookie per ultima così tutti gli elementi esistono
    });

}());
