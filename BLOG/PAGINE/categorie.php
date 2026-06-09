<?php
// PAGINE/categorie.php - Pagina con tutte le categorie del blog

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'Header.php';
require_once __DIR__ . '/../CONFIG/Database.php';

$connessione = ottieni_connessione();

// Definisco le categorie con le loro icone e paesi di riferimento
$categorie = [
    ['nome' => 'Serie A',         'icona' => 'fas fa-futbol',       'paese' => 'Italia'],
    ['nome' => 'Premier League',  'icona' => 'fas fa-shield-alt',   'paese' => 'Inghilterra'],
    ['nome' => 'La Liga',         'icona' => 'fas fa-star',         'paese' => 'Spagna'],
    ['nome' => 'Bundesliga',      'icona' => 'fas fa-globe',        'paese' => 'Germania'],
    ['nome' => 'Ligue 1',         'icona' => 'fas fa-flag',         'paese' => 'Francia'],
    ['nome' => 'Champions League','icona' => 'fas fa-trophy',       'paese' => 'Europa'],
    ['nome' => 'Europa League',   'icona' => 'fas fa-globe-europe', 'paese' => 'Europa'],
    ['nome' => 'Nazionale',       'icona' => 'fas fa-flag',         'paese' => 'Italia'],
    ['nome' => 'Serie B',         'icona' => 'fas fa-layer-group',  'paese' => 'Italia'],
];

// Conto quanti articoli ci sono per categoria con una singola query
// Poi li metto in un array associativo $conteggi['Serie A'] = 5
$conteggi = [];
$res = $connessione->query("SELECT categoria, COUNT(*) as conteggio FROM articoli WHERE is_approvato = TRUE GROUP BY categoria");
while ($riga = $res->fetch_assoc()) {
    $conteggi[$riga['categoria']] = $riga['conteggio'];
}

$connessione->close();
?>
<div class="container">
    <h1 class="section-title"><i class="fas fa-layer-group"></i> Categorie</h1>
    <p style="color:var(--accent-mint);margin-bottom:40px;">Sfoglia gli articoli per campionato e competizione</p>
    <div class="categories-full-grid">
        <?php foreach ($categorie as $cat):
            // Se la categoria non ha articoli, il valore di default è 0
            $n = $conteggi[$cat['nome']] ?? 0; ?>
            <a href="Articoli.php?cat=<?php echo urlencode($cat['nome']); ?>" class="category-full-card">
                <div class="cat-icon"><i class="<?php echo $cat['icona']; ?>"></i></div>
                <div class="cat-info">
                    <h3><?php echo htmlspecialchars($cat['nome']); ?></h3>
                    <p><?php echo htmlspecialchars($cat['paese']); ?></p>
                    <!-- Uso l'operatore ternario per la forma singolare/plurale -->
                    <span class="cat-count"><?php echo $n; ?> articol<?php echo $n == 1 ? 'o' : 'i'; ?></span>
                </div>
                <i class="fas fa-chevron-right cat-arrow"></i>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once 'Footer.php'; ?>
