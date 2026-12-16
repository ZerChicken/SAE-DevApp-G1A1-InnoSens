<?php 
    require_once(__DIR__ . '/../include/head.php'); 
    require_once(__DIR__ . '/../include/header.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    $categorie = htmlentities($_GET['categorie'] ?? '');

    if ($categorie !== '') {
        $produits = BD_produits_par_categorie($conn, $categorie);
        $titre = htmlentities("$categorie");
    } else {
        $produits = BDtous_les_produits($conn);
        $titre = htmlentities("Tous nos produits");
    }

$titre = htmlentities($categorie !== '' ? $categorie : 'Tous nos produits');

echo '<main role="main" class="container py-4 flex-grow-1">';
echo '<p class="hero-eyebrow text-muted mb-1">Catalogue</p>';
echo '<h2 class="mb-4">' . $titre . '</h2>';

if (empty($produits)) {
    echo '<div class="p-4 bg-light text-center">';
        echo '<p>Aucun produit disponible dans cette catégorie.</p>';
        echo '<a href="catalogue.php" class="btn btn-primary rounded-0">Voir tout le catalogue</a>';
    echo '</div>';
} else {
    echo '<div class="grille-produits">';

    foreach ($produits as $p) {
        // champs protégés avec htmlentities, casts et vérifications
        $id = (int) $p['id_type_produit'];
        $nom = htmlentities($p['nom_produit']);
        $photo = htmlentities(ltrim($p['chemin_photo'] ?? '', '/'));
        $alt = htmlentities($p['alt_photo'] ?? $p['nom_produit']);
        $type = htmlentities($p['type_peau_cheveux'] ?? '');
        $desc = htmlentities(substr($p['description_generale'] ?? '', 0, 90)) . '...';
        $solde = (int) $p['solde_max'];
        if ($p['prix_min'] === null){
            $prix = 'Indisponible';
        } else {
            $prix = number_format($p['prix_min'], 2, ",") . ' €';
        }

        // --- Début carte --- 
        echo '<div class="card rounded-0 carte-produit"> <div class="position-relative">';

        // Zone Photo et solde
        if ($photo !== '') {echo '<img src="../' . $photo . '" alt="' . $alt . '" class="card-img-top rounded-0">';}
        if ($solde > 0) { echo '<span class="badge-solde">-' . $solde . '%</span>';}
        echo '</div><div class="card-body d-flex flex-column">';
        
        if ($type !== '') { echo '<small class="text-muted text-uppercase">'.$type.'</small>'; }

        // Partie inférieure (nom produit, description, prix et voir plus)
        echo '<h3 class="h5 mt-1">' . $nom . '</h3>';
        echo '<p class="small text-muted flex-grow-1">' . $desc . '</p>';
        echo '<div class="d-flex justify-content-between align-items-center pt-2 border-top">';
        echo '<span>' . $prix . '</span>';
        echo '<a href="produit.php?id=' . $id . '" class="btn btn-primary btn-sm rounded-0">Voir Plus</a>';
        echo '</div></div></div>'; 

        // --- Fin Carte --- 
    }
}

echo '</div>';
echo '</main>';

require_once(__DIR__ . '/../include/footer.php');
?>