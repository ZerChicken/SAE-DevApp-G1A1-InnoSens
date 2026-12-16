<?php 
require_once(__DIR__ . '/../include/head.php'); 
require_once(__DIR__ . '/../include/header.php'); 
require_once(__DIR__ . '/../include/menu.php'); 


// --- GESTION SELECTION CATEGORIE ---
if (!empty($_GET) && !empty($_GET['id_cat'])){// affichage des produits de cette catégorie et ses enfants  
    $idcategorie = (int)(htmlentities($_GET['id_cat']));

    $categorie = BD_trouver_nom_categorie($conn, $idcategorie);
    $produits = BD_produits_par_categorie($conn, $idcategorie);
    $titre = "$categorie";
} else { // Sinon : on affiche tous les produits
    $idcategorie = -1;
    
    $produits = BD_tous_les_produits($conn);
    $titre = "Tous nos produits";
}

// --- APPLICATION DES FILTRES SUR LES PRODUITS --- 
if (!empty($_GET)){
    if (!empty($_GET['filtreL'])){
        if( htmlentities($_GET['filtreL']) === '1'){ $produits = BD_appliquer_filtre_lots($conn, $produits);}
    }
    if (!empty($_GET['filtreS'])){
        if( htmlentities($_GET['filtreS']) === '1'){ $produits = BD_appliquer_filtre_soldes($conn, $produits);}
    }
    if (!empty($_GET['filtreN'])){
        if( htmlentities($_GET['filtreN']) === '1'){ $produits = BD_appliquer_filtre_nouveautes($conn, $produits);}
    }
}

echo '<main role="main" class="container py-4 flex-grow-1">';

// --- Fil d'Ariane ---
echo '<nav class="fil-ariane"><a class="fil-ariane-lien" href="catalogue.php">Produits</a>';
foreach (BD_fil_ariane($conn , $idcategorie) as $categorie ){
    echo '<a class="fil-ariane-lien" href="catalogue.php?id_cat='.$categorie['id_categorie'].'"> &gt; '.$categorie['nom_categorie'].'</a>'; 
}
echo " </nav>";

// --- SELECTION FILTRES ---
?>
<div class="row g-4">
<aside class="col-md-3">
    <form method="GET" action="catalogue.php" class="panneau-filtres">
        <h3>Filtrer</h3>

        <?php if ($idcategorie > 0) { echo '<input type="hidden" name="id_cat" value="'.$idcategorie.'">'; } ?>

        <p class="filtre-titre">Sélections</p>
        <label><input type="checkbox" name="filtreN" value="1" <?php if (!empty($_GET['filtreN']) && $_GET['filtreN'] === '1') echo 'checked'; ?>> Nouveautés</label>
        <label><input type="checkbox" name="filtreS" value="1" <?php if (!empty($_GET['filtreS']) && $_GET['filtreS'] === '1') echo 'checked'; ?>> Soldes</label>
        <label><input type="checkbox" name="filtreL" value="1" <?php if (!empty($_GET['filtreL']) && $_GET['filtreL'] === '1') echo 'checked'; ?>> Lots</label>

        <button type="submit" class="btn btn-primary">Appliquer</button>
        <a href="<?php echo ($idcategorie > 0) ? 'catalogue.php?id_cat='.$idcategorie : 'catalogue.php'; ?>" class="btn btn-outline-secondary">Réinitialiser</a>
    </form>
</aside>
<?php
// --- CATALOGUE --- 
echo '<div class="col-md-9">';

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
        if ($p['prix_min'] === null) {
            $prix = 'Indisponible';
        } else if ($solde > 0 && !empty($p['prix_initial'])) {
            $prix = '<del class="text-muted small me-1">'.number_format($p['prix_initial'], 2, ",") .' €</del> '
                .'<strong>'.number_format($p['prix_min'], 2, ",").' €</strong>';
        } else {
            $prix = number_format($p['prix_min'], 2, ",").' €';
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
        echo '<a href="ficheProduit.php?id=' . $id . '" class="btn btn-primary btn-sm rounded-0">Voir Plus</a>';
        echo '</div></div></div>'; 

        // --- Fin Carte --- 
    }
    echo '</div>';
}

echo '</div></div>';
echo '</main>';

require_once(__DIR__ . '/../include/footer.php');
?>