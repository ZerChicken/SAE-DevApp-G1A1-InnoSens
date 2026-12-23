<?php 
require_once(__DIR__ . '/../include/head.php'); 
require_once(__DIR__ . '/../include/header.php'); 
require_once(__DIR__ . '/../include/menu.php'); 


// --- GESTION SELECTION CATEGORIE ---
if (!empty($_GET) && !empty($_GET['id_cat'])){// affichage des produits de cette catégorie et ses enfants  
    $idcategorie = (int)(htmlentities($_GET['id_cat']));

    $categorie = BD_trouver_nom_categorie($conn, $idcategorie);
    $produits = BD_produits_par_categorie($conn, $idcategorie);
    foreach (BD_lots_par_categorie($conn, $idcategorie) as $lot){
        $produits[] = $lot;
    }
    $titre = "$categorie";
} else { // Sinon : on affiche tous les produits
    $idcategorie = -1;
    
    $produits = BD_tous_les_produits($conn);
    $titre = "Tous nos produits";
}

// --- APPLICATION DES FILTRES SUR LES PRODUITS --- 
if (!empty($_POST)){
    if (!empty($_POST['recherche'])) {
        $produits = BD_appliquer_filtre_recherche($conn, $produits, $_POST['recherche'] );
    }
    if (!empty($_POST['filtreL']) && $_POST['filtreL'] === '1'){
        $produits = BD_appliquer_filtre_lots($conn, $produits);
    }
    if (!empty($_POST['filtreS']) && $_POST['filtreS'] === '1'){
        $produits = BD_appliquer_filtre_soldes($conn, $produits);
    }
    if (!empty($_POST['filtreN']) && $_POST['filtreN'] === '1'){
        $produits = BD_appliquer_filtre_nouveautes($conn, $produits);
    }
    if ((isset($_POST['prixMin']) && $_POST['prixMin'] !== '') || (isset($_POST['prixMax']) && $_POST['prixMax'] !== '')) {
        $produits = BD_appliquer_filtre_prix($conn, $produits, $_POST['prixMin'] ?? '', $_POST['prixMax'] ?? '');
    }
    if (!empty($_POST['filtreNote'])) {
        $produits = BD_appliquer_filtre_note($conn, $produits, $_POST['filtreNote']);
    }
}

// --- APPLICATION DES TRIS SUR LES PRODUITS --- 
$tri   = $_POST['tri'] ?? '';
$ordre = (($_POST['ordre'] ?? '') === 'desc') ? 'desc' : 'asc';

switch ($tri) {
    case 'prix':
        $produits = BD_appliquer_tri_prix($conn, $produits, $ordre);
        break;
    case 'note':
        // les lots n'ont pas d'avis
        if (empty($_POST['filtreL'])) {
            $produits = BD_appliquer_tri_note($conn, $produits, $ordre);
        }
        break;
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
    <?php 
    $lienReset =    ($idcategorie > 0)            ? 'catalogue.php?id_cat=' . $idcategorie : 'catalogue.php';
    $checkN    =    (!empty($_POST['filtreN']))   ? 'checked'                              : '';
    $checkS    =    (!empty($_POST['filtreS']))   ? 'checked'                              : '';
    $checkL    =    (!empty($_POST['filtreL']))   ? 'checked'                              : '';
    $prixMin   =    (isset($_POST['prixMin']))    ? htmlentities($_POST['prixMin'])        : '';
    $prixMax   =    (isset($_POST['prixMax']))    ? htmlentities($_POST['prixMax'])        : '';
    $note      =    (isset($_POST['filtreNote'])) ? htmlentities($_POST['filtreNote'])     : '';
    $recherche =    (isset($_POST['recherche']))  ? htmlentities($_POST['recherche'])      : '';
    ?>

    <form method="POST" action="<?php echo $lienReset; ?>" class="panneau-filtres" id="form-filtres">
        <h3>Filtrer</h3>

        <p class="filtre-titre">Recherche</p>
        <input type="text" id="recherche" name="recherche" placeholder="Rechercher..." class="form-control form-control-sm rounded-0 mb-3" value="<?php echo $recherche; ?>">

        <p class="filtre-titre">Sélections</p>
        <label><input type="checkbox" name="filtreN" value="1" <?php echo $checkN; ?>> Nouveautés</label>
        <label><input type="checkbox" name="filtreS" value="1" <?php echo $checkS; ?>> Soldes</label>
        <label><input type="checkbox" name="filtreL" value="1" <?php echo $checkL; ?>> Lots</label>

        <p class="filtre-titre mt-3">Prix (€)</p>
        <div class="d-flex gap-2">
            <input type="number" name="prixMin" min="0" step="0.01" placeholder="Min" class="form-control form-control-sm rounded-0" value="<?php echo $prixMin; ?>">
            <input type="number" name="prixMax" min="0" step="0.01" placeholder="Max" class="form-control form-control-sm rounded-0" value="<?php echo $prixMax; ?>">
        </div>

        <p class="filtre-titre mt-3">Note minimale</p>
        <select name="filtreNote" class="form-select form-select-sm rounded-0">
            <option value="">Toutes les notes</option>
            <option value="4" <?php if ($note === '4') echo 'selected'; ?>>4 / 4</option>
            <option value="3" <?php if ($note === '3') echo 'selected'; ?>>3 / 4 et +</option>
            <option value="2" <?php if ($note === '2') echo 'selected'; ?>>2 / 4 et +</option>
            <option value="1" <?php if ($note === '1') echo 'selected'; ?>>1 / 4 et +</option>
        </select>

        <button type="submit" class="btn btn-primary">Appliquer</button>
        <a href="<?php echo $lienReset; ?>" class="btn btn-outline-secondary">Réinitialiser</a>
    </form>
</aside>
<?php
// --- CATALOGUE --- 
echo '<div class="col-md-9">';

echo '<p class="hero-eyebrow text-muted mb-1">Catalogue</p>';
echo '<h2 class="mb-4">' . $titre . '</h2>';
?>
<div class="d-flex justify-content-end gap-1 mb-3">
    <select name="tri" form="form-filtres" class="form-select form-select-sm rounded-0 w-auto" aria-label="Trier par" onchange="this.form.submit()">
        <option value="">Aucun tri</option>
        <option value="prix" <?php if ($tri === 'prix') echo 'selected'; ?>>Prix</option>
        <option value="note" <?php if ($tri === 'note') echo 'selected'; ?>>Note</option>
    </select>
    <input type="hidden" name="ordre" form="form-filtres" value="<?php echo $ordre; ?>">
    <button type="submit" name="ordre" form="form-filtres" value="<?php echo ($ordre === 'asc') ? 'desc' : 'asc'; ?>" class="btn btn-sm btn-outline-secondary rounded-0" title="<?php echo ($ordre === 'asc') ? 'Croissant' : 'Décroissant'; ?>"><?php echo ($ordre === 'asc') ? '&and;' : '&or;'; ?></button>
</div>
<?php

if (empty($produits)) {
    echo '<div class="p-4 bg-light text-center">';
        echo '<p>Aucun produit disponible pour cette catégorie avec les filtres sélectionnés.</p>';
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
        if (isset($p['stock_restant'])) {
            $stockrestant = (int) $p['stock_restant'];
        } else {
            $stockrestant = 0;
        }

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
        // Les lots viennent du filtre Lots ou de la catégorie
        $page = 'ficheProduit.php';
        if ($checkL !== '' || !empty($p['est_lot'])) {
            $page = 'ficheLot.php';
            $stockrestant = (int) BD_stock_article($conn, $id);
        }

        if ($stockrestant > 0){
             echo '<span>' . $prix . '</span>';
        } else {
             echo '<span> Hors Stock </span>';
        }
        
        echo '<a href="' . $page . '?id=' . $id . '" class="btn btn-primary btn-sm rounded-0">Voir Plus</a>';
        echo '</div></div></div>'; 

        // --- Fin Carte --- 
    }
    echo '</div>';
}

echo '</div></div>';
echo '</main>';

require_once(__DIR__ . '/../include/footer.php');
?>