// JS/Admin.js — Script pannello amministrazione: gestione utenti, dashboard, moderazione

document.addEventListener('DOMContentLoaded', function() {

    // Pulsanti approva/elimina commento (dashboard e moderazione)
    // Aggiungo il listener su ogni pulsante di approvazione commento
    document.querySelectorAll('.btn-approve-comment').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var idCommento = this.dataset.idCommento;
            var elemento   = this.closest('.comment-item');
            // Chiamo la funzione centrale di azione che fa la fetch all'API
            azioneCommento('approva_commento', idCommento, function() {
                if (elemento) elemento.style.opacity = '0.4';
                btn.textContent = 'Approvato';
                btn.disabled    = true;
            });
        });
    });

    // Aggiungo il listener su ogni pulsante di eliminazione commento
    document.querySelectorAll('.btn-delete-comment[data-id-commento]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!confirm('Eliminare questo commento?')) return;
            var idCommento = this.dataset.idCommento;
            var elemento   = this.closest('.comment-item');
            azioneCommento('elimina_commento', idCommento, function() {
                if (elemento) elemento.remove();
            });
        });
    });

    // Invio la richiesta di azione sul commento all'API e chiamo il callback in caso di successo
    function azioneCommento(azione, idCommento, alSuccesso) {
        var fd = new FormData();
        fd.append('id_commento', idCommento);
        fd.append('azione',      azione);
        fetch('../../API/CommentHandler.php', {method:'POST', body:fd, credentials:'same-origin'})
            .then(function(r) { return r.json(); })
            .then(function(d) { if (d.successo && alSuccesso) alSuccesso(); else if (!d.successo) alert(d.messaggio || 'Errore'); })
            .catch(function() { alert('Errore di connessione'); });
    }

    // Pulsanti banna/sbanna utente (dashboard)
    // Leggo l'azione dal dataset del bottone (ban_user o unban_user)
    document.querySelectorAll('.btn-ban-user').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var idUtente  = this.dataset.userId;
            var azione    = this.dataset.action || 'ban_user';
            var messaggio = azione === 'unban_user' ? 'Sbannare questo utente?' : 'Bannare questo utente?';
            if (!confirm(messaggio)) return;
            var fd = new FormData();
            fd.append('azione',  azione);
            fd.append('user_id', idUtente);
            fetch('../../API/UserHandler.php', {method:'POST', body:fd, credentials:'same-origin'})
                .then(function(r) { return r.json(); })
                .then(function(d) { if (d.successo || d.success) location.reload(); else alert(d.messaggio || d.message || 'Errore'); })
                .catch(function() { alert('Errore di connessione'); });
        });
    });

    // Pulsanti elimina utente (dashboard)
    document.querySelectorAll('.btn-delete-user-dash').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var idUtente = this.dataset.userId;
            if (!confirm('Eliminare definitivamente questo utente? Operazione irreversibile.')) return;
            var fd = new FormData();
            fd.append('azione',  'delete_user');
            fd.append('user_id', idUtente);
            fetch('../../API/UserHandler.php', {method:'POST', body:fd, credentials:'same-origin'})
                .then(function(r) { return r.json(); })
                .then(function(d) { if (d.successo || d.success) location.reload(); else alert(d.messaggio || d.message || 'Errore'); })
                .catch(function() { alert('Errore di connessione'); });
        });
    });

    // Checkbox "seleziona tutti" nella tabella utenti
    var selezionaTutto        = document.getElementById('selectAll');
    var selezionaTuttoTabella = document.getElementById('selectAllTable');

    // Sincronizzo tutti i checkbox utente con lo stato del "seleziona tutto"
    function sincronizzaSelezionaTutto(sorgente) {
        var spuntato = sorgente.checked;
        document.querySelectorAll('.user-checkbox').forEach(function(cb) { cb.checked = spuntato; });
        if (selezionaTutto)        selezionaTutto.checked        = spuntato;
        if (selezionaTuttoTabella) selezionaTuttoTabella.checked = spuntato;
    }

    if (selezionaTutto)        selezionaTutto.addEventListener('change',        function() { sincronizzaSelezionaTutto(this); });
    if (selezionaTuttoTabella) selezionaTuttoTabella.addEventListener('change', function() { sincronizzaSelezionaTutto(this); });

    // Azioni di gruppo (bulk)
    // Raccolgo gli ID selezionati e invio l'azione di gruppo all'API
    window.applicaAzioneGruppo = function() {
        var azione = document.getElementById('bulkAction') ? document.getElementById('bulkAction').value : '';
        if (!azione) { alert('Seleziona un\'azione'); return; }

        var spuntati = document.querySelectorAll('.user-checkbox:checked');
        if (spuntati.length === 0) { alert('Seleziona almeno un utente'); return; }

        var ids = Array.from(spuntati).map(function(cb) { return cb.value; });
        if (!confirm('Applicare "' + azione + '" a ' + ids.length + ' utenti?')) return;

        var fd = new FormData();
        fd.append('azione', 'bulk_action');
        fd.append('bulk_action', azione);
        ids.forEach(function(id) { fd.append('user_ids[]', id); });

        fetch('../../API/UserHandler.php', {method:'POST', body:fd, credentials:'same-origin'})
            .then(function(r) { return r.json(); })
            .then(function(d) { if (d.successo || d.success) location.reload(); else alert(d.messaggio || d.message || 'Errore'); })
            .catch(function() { alert('Errore di connessione'); });
    };
    // Alias retrocompatibilità per nome inglese usato nell'HTML esistente
    window.applyBulkAction = window.applicaAzioneGruppo;

    // Esporta utenti
    // Scarico il file di export navigando all'URL dell'API con i parametri giusti
    window.esportaUtenti = function(formato) {
        window.location.href = '../../API/UserHandler.php?action=export&format=' + formato;
    };
    window.exportUsers = window.esportaUtenti; // alias retrocompatibilità

    // Modale dettagli utente
    // Apro il modale e carico i dati dell'utente via AJAX
    window.vediDettagliUtente = function(idUtente) {
        var modale    = document.getElementById('userDetailsModal');
        var contenuto = document.getElementById('userDetailsContent');
        if (!modale || !contenuto) return;

        contenuto.innerHTML = '<p style="color:var(--accent-mint);text-align:center;padding:30px;"><i class="fas fa-spinner fa-spin"></i> Caricamento...</p>';
        modale.classList.add('active');

        fetch('../../API/UserHandler.php?azione=get_user&id=' + idUtente, {credentials:'same-origin'})
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.successo && d.user) {
                    var u = d.user;
                    // Uso window.escapaHtml definita in Main.js per proteggere da XSS i dati utente
                    var esc = window.escapaHtml || function(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); };
                    contenuto.innerHTML =
                        '<div style="text-align:center;margin-bottom:20px;">' +
                        '<img src="../../IMG/' + esc(u.foto_profilo) + '" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--primary-purple);" onerror="this.src=\'../../IMG/default-avatar.jpg\'">' +
                        '<h3 style="color:var(--white);margin:12px 0 4px;">' + esc(u.username) + '</h3>' +
                        '<span class="user-status status-' + esc(u.ruolo) + '">' + esc(u.ruolo) + '</span>' +
                        '</div>' +
                        '<div style="display:flex;flex-direction:column;gap:10px;">' +
                        '<div class="info-row"><span class="info-label">Email</span><span class="info-value">' + esc(u.email) + '</span></div>' +
                        '<div class="info-row"><span class="info-label">Nome</span><span class="info-value">' + esc((u.nome || '') + ' ' + (u.cognome || '')) + '</span></div>' +
                        '<div class="info-row"><span class="info-label">Registrato</span><span class="info-value">' + esc(u.data_registrazione ? u.data_registrazione.substring(0,10) : '-') + '</span></div>' +
                        '<div class="info-row"><span class="info-label">Stato</span><span class="info-value">' + (u.is_banned ? '<span style="color:#ff4757;">BANNATO</span>' : '<span style="color:#2ed573;">ATTIVO</span>') + '</span></div>' +
                        '</div>';
                } else {
                    contenuto.innerHTML = '<p style="color:#ff4757;text-align:center;">Utente non trovato</p>';
                }
            })
            .catch(function() { contenuto.innerHTML = '<p style="color:#ff4757;text-align:center;">Errore di connessione</p>'; });
    };
    window.viewUserDetails = window.vediDettagliUtente; // alias retrocompatibilità

    // Chiudo il modale rimuovendo la classe 'active'
    window.chiudiDettagliUtente = function() {
        var modale = document.getElementById('userDetailsModal');
        if (modale) modale.classList.remove('active');
    };
    window.closeUserDetails = window.chiudiDettagliUtente; // alias retrocompatibilità

    // Azioni su singolo utente dalla tabella (gestione-utenti)
    window.bannaUtente = function(idUtente) {
        if (!confirm('Bannare questo utente?')) return;
        inviaAzioneUtente('ban_user', idUtente);
    };
    window.sbannaUtente = function(idUtente) {
        if (!confirm('Sbannare questo utente?')) return;
        inviaAzioneUtente('unban_user', idUtente);
    };

    // Cambio ruolo: l'azione è gestita da gestione-utenti.php stessa
    window.cambiaRuolo = function(idUtente, nuovoRuolo) {
        if (!confirm('Cambiare il ruolo in "' + nuovoRuolo + '"?')) return;
        var fd = new FormData();
        fd.append('action',  'change_role');
        fd.append('user_id', idUtente);
        fd.append('role',    nuovoRuolo);
        // change_role è gestito dalla pagina PHP corrente, non da UserHandler
        fetch(window.location.href, {method:'POST', body:fd, credentials:'same-origin'})
            .then(function() { location.reload(); })
            .catch(function() { location.reload(); });
    };

    window.eliminaUtente = function(idUtente) {
        if (!confirm('Eliminare definitivamente questo utente? Operazione irreversibile.')) return;
        inviaAzioneUtente('delete_user', idUtente);
    };

    window.resetPassword = function(idUtente) {
        alert('Funzione reset password: inviare link di reset per email. (Da implementare lato server.)');
    };

    // Alias retrocompatibilità per i nomi inglesi usati nell'HTML esistente
    window.banUser    = window.bannaUtente;
    window.unbanUser  = window.sbannaUtente;
    window.changeRole = window.cambiaRuolo;
    window.deleteUser = window.eliminaUtente;

    // Invio un'azione utente (ban/unban/delete) all'API UserHandler e ricarico la pagina
    function inviaAzioneUtente(azione, idUtente) {
        var fd = new FormData();
        fd.append('azione',  azione);
        fd.append('user_id', idUtente);
        fetch('../../API/UserHandler.php', {method:'POST', body:fd, credentials:'same-origin'})
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.successo || d.success) {
                    location.reload();
                } else {
                    alert(d.messaggio || d.message || 'Errore');
                }
            })
            .catch(function() { location.reload(); });
    }

    // Dropdown "altro" nella tabella utenti
    // Gestisco apertura/chiusura dei menu a tendina riga per riga.
    // Clicco su .btn-more → apro il dropdown del genitore; clicco altrove → li chiudo tutti.
    document.addEventListener('click', function(e) {
        var btnAltro = e.target.closest('.btn-more');
        if (btnAltro) {
            e.stopPropagation();
            var dropdown  = btnAltro.closest('.dropdown');
            var eraAperto = dropdown.classList.contains('open');
            // Chiudo tutti i dropdown aperti prima di aprire il nuovo
            document.querySelectorAll('.dropdown.open').forEach(function(d) {
                d.classList.remove('open');
            });
            if (!eraAperto) dropdown.classList.add('open');
            return;
        }
        // Clicco fuori: chiudo tutti i dropdown aperti
        document.querySelectorAll('.dropdown.open').forEach(function(d) {
            d.classList.remove('open');
        });

        // Chiudo il modale utente se l'utente clicca sullo sfondo (overlay)
        var modale = document.getElementById('userDetailsModal');
        if (modale && e.target === modale) modale.classList.remove('active');
    });

    // Chiudo il modale utente anche premendo il tasto Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var modale = document.getElementById('userDetailsModal');
            if (modale) modale.classList.remove('active');
        }
    });

});
