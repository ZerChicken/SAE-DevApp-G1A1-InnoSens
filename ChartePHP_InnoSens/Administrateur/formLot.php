<?php require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
      require_once(__DIR__ . '/../include/connectBd.php');
      require_once(__DIR__ . '/../include/interactionBD.php');?>

<?php

// --- LOT À MODIFIER ---
// 0 : nouveau lot
$idLot = (int) ($_GET['id'] ?? 0);

$nom = '';
$prix = '';
$prixSolde = '';
$quantites = [];

if ($idLot > 0){
    $lot = BD_lot($conn, $idLot);
    if (empty($lot)){
        header('Location: gestionLots.php?msgErreur=' . urlencode('Lot introuvable.'));
        exit();
    }
    $nom = $lot['nom_lot'];
    $prix = $lot['prix_vente'];
    $prixSolde = (string) $lot['prix_solde'];
    $quantites = BD_composition_lot($conn, $idLot);
}

$variantes = BD_variantes_pour_lot($conn);
$erreurs = [];

// --- VÉRIFICATION ET ENREGISTREMENT ---
if (!empty($_POST['enregistrer'])){
    $nom = trim($_POST['nom_lot']);
    // On accepte 12,50 et 12.50
    $prix = str_replace(',', '.', trim($_POST['prix_vente']));
    $prixSolde = str_replace(',', '.', trim($_POST['prix_solde']));
    $quantites = $_POST['quantite'] ?? [];

    if ($nom === '' || mb_strlen($nom) > 100){
        $erreurs['nom'] = 'Le nom est obligatoire, 100 caractères maximum.';
    } else if (BD_nom_lot_existe($conn, $nom, $idLot)){
        $erreurs['nom'] = 'Un autre lot porte déjà ce nom.';
    }

    // une case vide veut dire que la variante n'est pas dans le lot
    $composition = [];
    $produits = [];
    foreach ($variantes as $variante){
        $id = $variante['id_article'];
        $quantite = trim($quantites[$id] ?? '');
        if ($quantite === ''){
            continue;
        }
        if (!preg_match('#^[1-9][0-9]{0,3}$#', $quantite)){
            $erreurs['composition'] = 'Chaque quantité doit être un nombre entier supérieur ou égal à 1.';
        }
        $composition[$id] = $quantite;
        $produits[$variante['id_type_produit']] = true;
    }
    if (!isset($erreurs['composition']) && count($produits) < 2){
        $erreurs['composition'] = 'Un lot doit contenir au moins 2 produits distincts.';
    }

    $format = '#^[0-9]{1,6}(\.[0-9]{1,2})?$#';
    if (!preg_match($format, $prix) || $prix <= 0){
        $erreurs['prix'] = 'Le prix doit être un nombre supérieur à 0.';
    }
    if ($prixSolde !== '' && (!preg_match($format, $prixSolde) || $prixSolde <= 0 || $prixSolde >= (float) $prix)){
        $erreurs['solde'] = 'Le prix soldé doit être supérieur à 0 et inférieur au prix.';
    }

    if (empty($erreurs)){
        BD_enregistrer_lot($conn, $idLot, $nom, $prix, $prixSolde === '' ? null : $prixSolde, $composition);
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], $idLot > 0 ? 'Modification' : 'Création', 'lot ' . $nom);
        $message = 'Le lot ' . $nom . ($idLot > 0 ? ' a été modifié.' : ' a été ajouté.');
        header('Location: gestionLots.php?msgSucces=' . urlencode($message));
        exit();
    }
}

// --- PRÉPARATION DE L'AFFICHAGE ---
$titre = ($idLot > 0) ? 'Modifier un lot' : 'Ajouter un lot';
// message d'erreur sous chaque champ, vide s'il n'y en a pas
$msg = [];
foreach (['nom', 'prix', 'solde', 'composition'] as $champ){
    $msg[$champ] = (!empty($erreurs[$champ])) ? '<div class="text-danger">'.$erreurs[$champ].'</div>' : '';
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="gestionLots.php" class="btn btn-primary btn-sm rounded-0">&larr; Gestion des lots</a>
        <h1 class="h3 mt-3 mb-4"><?php echo $titre; ?></h1>

        <form method="post" class="card rounded-0 p-4">
            <div class="mb-3">
                <label for="nom_lot" class="form-label">Nom *</label>
                <input type="text" id="nom_lot" name="nom_lot" class="form-control rounded-0" maxlength="100" required
                       value="<?php echo htmlentities($nom); ?>">
                <?php echo $msg['nom']; ?>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="prix_vente" class="form-label">Prix du lot en € *</label>
                    <input type="text" id="prix_vente" name="prix_vente" class="form-control rounded-0" required
                           value="<?php echo htmlentities($prix); ?>">
                    <?php echo $msg['prix']; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="prix_solde" class="form-label">Prix soldé en € (vide = pas de solde)</label>
                    <input type="text" id="prix_solde" name="prix_solde" class="form-control rounded-0"
                           value="<?php echo htmlentities($prixSolde); ?>">
                    <?php echo $msg['solde']; ?>
                </div>
            </div>

            <p class="mb-1">Produits du lot * (indiquez une quantité pour au moins 2 produits)</p>
            <?php echo $msg['composition']; ?>
            <div class="table-responsive border mb-3" style="max-height: 400px;">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Produit</th><th>Variante</th><th>Quantité</th></tr>
                    </thead>
                    <tbody>
                    <?php
                    foreach ($variantes as $variante){
                        $id = (int) $variante['id_article'];
                        $produit = htmlentities($variante['nom_produit']);
                        $nomvariante = htmlentities($variante['nom_variante'].' '.$variante['contenance_taille']);
                        $quantite = htmlentities($quantites[$id] ?? '');

                        echo '<tr>';
                        echo '<td>'.$produit.'</td>';
                        echo '<td>'.$nomvariante.'</td>';
                        echo '<td><input type="number" name="quantite['.$id.']" value="'.$quantite.'" min="1" class="form-control form-control-sm rounded-0"></td>';
                        echo '</tr>';
                    }
                    ?>
                    </tbody>
                </table>
            </div>

            <button type="submit" name="enregistrer" value="enregistrer" class="btn btn-primary rounded-0">Enregistrer</button>
        </form>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
