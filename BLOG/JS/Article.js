// JS/Article.js
// Gestisco le interazioni nella pagina di un singolo articolo:
// like, commenti, eliminazione commenti

document.addEventListener('DOMContentLoaded', function () {

    // LIKE ARTICOLO
    // Gestisco il click sul pulsante like nella pagina articolo completo
    var btnLikeCompleto = document.querySelector('.btn-like-completo');
    if (btnLikeCompleto) {
        btnLikeCompleto.addEventListener('click', function (e) {
            e.preventDefault();
            var idArticolo  = this.getAttribute('data-id-articolo');
            var urlApi     = this.getAttribute('data-path-api') || '../API/LikeHandler.php';
            var giaMiaciuto    = this.classList.contains('liked');
            var contatore   = this.querySelector('.conta-like');
            var riferimento        = this;

            // Controllo se l'utente è loggato guardando l'attributo del body
            var utenteLoggato = document.body.getAttribute('data-logged-in') === 'true';
            if (!utenteLoggato) {
                alert('Accedi per mettere like agli articoli!');
                window.location.href = 'Login.php';
                return;
            }

            var fd = new FormData();
            fd.append('id_articolo', idArticolo);
            fd.append('azione', giaMiaciuto ? 'rimuovi_like' : 'aggiungi_like');

            // Invio la richiesta AJAX all'API con fetch
            fetch(urlApi, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.successo) {
                        // Aggiorno la classe e l'icona in base alla nuova azione
                        if (giaMiaciuto) {
                            riferimento.classList.remove('liked');
                            riferimento.querySelector('i').className = 'far fa-heart';
                        } else {
                            riferimento.classList.add('liked');
                            riferimento.querySelector('i').className = 'fas fa-heart';
                        }
                        // Aggiorno il numero di likes mostrato
                        if (contatore) contatore.textContent = d.likes;
                    } else {
                        alert(d.messaggio || 'Errore durante il like');
                    }
                })
                .catch(function () { alert('Errore di connessione'); });
        });
    }

    // INVIO COMMENTO
    // Invio il form del commento tramite AJAX e aggiorno la lista senza ricaricare
    var formCommento = document.getElementById('formCommento');
    if (formCommento) {
        formCommento.addEventListener('submit', function (e) {
            e.preventDefault();

            var idArticolo  = this.getAttribute('data-id-articolo');
            var testoCommento   = this.querySelector('textarea').value.trim();

            if (!testoCommento) {
                alert('Inserisci un commento!');
                return;
            }

            var fd = new FormData();
            fd.append('id_articolo', idArticolo);
            fd.append('commento',    testoCommento);
            fd.append('azione',      'aggiungi_commento');

            var riferimento = this;

            fetch('../API/CommentHandler.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.successo) {
                        // Aggiungo il nuovo commento alla lista senza ricaricare la pagina
                        aggiungiCommentoAllaUI(d.commento);
                        riferimento.querySelector('textarea').value = ''; // Svuoto il campo
                        aggiornaContatoreCommenti(1); // Incremento il contatore
                    } else {
                        alert(d.messaggio || 'Errore durante l\'invio del commento');
                    }
                })
                .catch(function () { alert('Errore di connessione'); });
        });
    }

    // ELIMINAZIONE COMMENTO
    // Uso event delegation: ascolto i click sul documento e filtro per .btn-delete-comment
    document.addEventListener('click', function (e) {
        if (e.target.closest('.btn-delete-comment')) {
            var btn         = e.target.closest('.btn-delete-comment');
            var idCommento  = btn.getAttribute('data-id-commento');

            if (confirm('Sei sicuro di voler eliminare questo commento?')) {
                var fd = new FormData();
                fd.append('id_commento', idCommento);
                fd.append('azione',      'elimina_commento');

                fetch('../API/CommentHandler.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (d.successo) {
                            btn.closest('.comment-item').remove(); // Rimuovo il commento dalla pagina
                            aggiornaContatoreCommenti(-1); // Decremento il contatore
                        } else {
                            alert(d.messaggio || 'Errore durante l\'eliminazione');
                        }
                    })
                    .catch(function () { alert('Errore di connessione'); });
            }
        }
    });
});

// Questa funzione aggiunge un commento alla lista nell'HTML senza ricaricare la pagina
function aggiungiCommentoAllaUI(datiCommento) {
    var listaCommenti = document.getElementById('listaCommenti');

    // Uso escapaHtml per evitare XSS: l'utente potrebbe inserire codice HTML malevolo
    var htmlCommento =
        '<div class="comment-item" data-id-commento="' + escapaHtml(datiCommento.id) + '">' +
        '<div class="comment-author">' +
        '<img src="../IMG/' + escapaHtml(datiCommento.foto_profilo) + '" alt="' + escapaHtml(datiCommento.username) + '" onerror="this.src=\'../IMG/default-avatar.jpg\'">' +
        '<div>' +
        '<span class="comment-author-name">' + escapaHtml(datiCommento.username) + '</span>' +
        '<span class="comment-date">' + new Date().toLocaleDateString('it-IT') + '</span>' +
        '</div></div>' +
        '<div class="comment-content">' + escapaHtml(datiCommento.commento).replace(/\n/g, '<br>') + '</div>' +
        '<div class="comment-actions">' +
        '<button class="btn-delete-comment" data-id-commento="' + escapaHtml(datiCommento.id) + '"><i class="fas fa-trash"></i></button>' +
        '</div></div>';

    // Se c'era il messaggio "nessun commento", lo sostituisco
    if (listaCommenti.querySelector('.no-comments')) {
        listaCommenti.innerHTML = htmlCommento;
    } else {
        // Aggiungo il nuovo commento in cima alla lista
        listaCommenti.insertAdjacentHTML('afterbegin', htmlCommento);
    }
}

// Questa funzione aggiorna il numero di commenti nel titolo della sezione
function aggiornaContatoreCommenti(variazione) {
    var titoloCommenti = document.querySelector('.comments-section h3');
    if (titoloCommenti) {
        var match = titoloCommenti.textContent.match(/\((\d+)\)/);
        if (match) {
            var nuovoNumero = parseInt(match[1]) + variazione;
            titoloCommenti.textContent = titoloCommenti.textContent.replace(/\(\d+\)/, '(' + nuovoNumero + ')');
        }
    }
}

// Funzione di escape HTML: converto i caratteri speciali per prevenire XSS
// Equivalente di htmlspecialchars() di PHP, ma lato JavaScript
function escapaHtml(s) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(String(s)));
    return div.innerHTML;
}
