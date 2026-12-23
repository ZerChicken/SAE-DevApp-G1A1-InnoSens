<?php
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');
require_once(__DIR__ . '/../include/carteProduit.php');

// Les nouveautés et les soldes
$misEnAvant = BD_produits_accueil($conn);
$nouveautes = $misEnAvant['nouveautes'];
$soldes = $misEnAvant['soldes'];

// Textes et image modifiables par l'administrateur (US43)
$blocs = BD_blocs_page($conn, 'accueil');
$hautDePage = $blocs[1];
$carte = $blocs[2];
$atouts = explode("\n", $blocs[3]['texte']);

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main role="main" class="flex-grow-1">
    <section id="hero" class="container-fluid p-0">
        <div class="row g-0 hero">
            <!-- Colonne texte -->
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center">
                <span class="hero-eyebrow"><?php echo htmlentities($hautDePage['sur_titre']); ?></span>
                <h1><?php echo titre_en_deux_lignes($hautDePage['titre']); ?></h1>
                <p class="hero-desc"><?php echo nl2br(htmlentities($hautDePage['texte'])); ?></p>
                <div class="d-flex align-items-center mb-4">
                    <a href="catalogue.php" class="btn btn-primary rounded-0 px-4 py-3">Découvrir la collection</a>
                    <a href="philosophie.php" class="hero-lien">Notre philosophie →</a>
                </div>
                <small class="hero-note">✻ Des rituels de beauté inspirés par la nature</small>
            </div>
            <!--  image -->
            <div class="col-lg-6 hero-image">
                <img src="<?php echo $racineSite . htmlentities($hautDePage['image']); ?>" alt="<?php echo htmlentities($hautDePage['texte_alternatif']); ?>">
                <div class="hero-carte">
                    <small><?php echo htmlentities($carte['titre']); ?></small>
                    <h3><?php echo nl2br(htmlentities($carte['texte'])); ?></h3>
                </div>
            </div>
        </div>
        <div class="bandeau-atouts d-flex flex-wrap justify-content-center py-3">
            <?php
            foreach ($atouts as $atout) {
                echo '<span class="mx-4">' . htmlentities($atout) . '</span>';
            }
            ?>
        </div>
    </section>

    <?php
    // Nouveautés : affichées seulement s'il y en a
    if (count($nouveautes) > 0) {
        echo '<section class="container py-5" id="nouveautes">';
        echo '<div class="d-flex justify-content-between align-items-baseline mb-4">';
        echo '<h2 class="mb-0">Nouveautés</h2>';
        echo '<a href="catalogue.php" class="hero-lien">Tout le catalogue →</a>';
        echo '</div>';
        echo '<div class="grille-produits">';
        foreach ($nouveautes as $produit) {
            afficher_carte_produit($produit, $racineSite);
        }
        echo '</div>';
        echo '</section>';
    }

    // Soldes : affichés seulement s'il y en a
    if (count($soldes) > 0) {
        echo '<section class="container py-5" id="soldes">';
        echo '<h2 class="mb-4">En ce moment en solde</h2>';
        echo '<div class="grille-produits">';
        foreach ($soldes as $produit) {
            afficher_carte_produit($produit, $racineSite);
        }
        echo '</div>';
        echo '</section>';
    }
    ?>
    
    <section class="text-center pb-5">
        <a href="catalogue.php" class="btn btn-primary rounded-0 px-4 py-3">Voir le catalogue</a>
    </section>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
