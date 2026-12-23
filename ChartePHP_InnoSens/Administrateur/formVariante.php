<?php
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

$idProduit = 0;
if (isset($_GET['id_produit'])) {
    $idProduit = (int) $_GET['id_produit'];
}

// 0 veut dire que c'est une nouvelle variante
$idArticle = 0;
if (isset($_GET['id'])) {
    $idArticle = (int) $_GET['id'];
}

$produit = BD_produit($conn, $idProduit);
if (!$produit) {
    header('Location: gestionProduits.php?msgErreur=' . urlencode('Produit introuvable.'));
    exit();
}

if ($idArticle > 0) {
    // Modification 
    $variante = BD_variante($conn, $idArticle);
    if (!$variante || $variante['id_type_produit'] != $idProduit) {
        header('Location: gestionVariantes.php?id=' . $idProduit . '&msgErreur=' . urlencode('Variante introuvable.'));
        exit();
    }
    $titre = 'Modifier une variante';
} else {
    $variante = [
        'nom_variante' => '',
        'description' => '',
        'contenance_taille' => '',
        'prix_initial' => '',
        'pourcentage_solde' => 0,
        'quantite' => 0,
        'seuil_alerte_stock' => 0
    ];
    $titre = 'Ajouter une variante';
}

$erreur = '';

// Le formulaire a été envoyé
if (isset($_POST['enregistrer'])) {
    $infos = [];
    $infos['nom_variante'] = trim($_POST['nom_variante']);
    $infos['description'] = trim($_POST['description']);
    $infos['contenance_taille'] = trim($_POST['contenance_taille']);
    // On accepte 12,50 et 12.50
    $infos['prix_initial'] = str_replace(',', '.', trim($_POST['prix_initial']));
    $infos['pourcentage_solde'] = trim($_POST['pourcentage_solde']);
    $infos['quantite'] = trim($_POST['quantite']);
    $infos['seuil_alerte_stock'] = trim($_POST['seuil_alerte_stock']);

    if ($infos['nom_variante'] == '' || $infos['contenance_taille'] == '') {
        $erreur = 'Le nom et la contenance sont obligatoires.';
    } elseif (mb_strlen($infos['nom_variante']) > 100) {
        $erreur = 'Le nom doit contenir au maximum 100 caractères.';
    } elseif (mb_strlen($infos['contenance_taille']) > 30) {
        $erreur = 'La contenance doit contenir au maximum 30 caractères.';
    } elseif (!preg_match('#^[0-9]{1,6}(\.[0-9]{1,2})?$#', $infos['prix_initial']) || $infos['prix_initial'] <= 0) {
        $erreur = 'Le prix doit être un nombre supérieur à 0, avec 2 chiffres maximum après la virgule.';
    } elseif (!preg_match('#^[0-9]{1,2}$#', $infos['pourcentage_solde'])) {
        $erreur = 'La solde doit être un nombre entier entre 0 et 99.';
    } elseif (!preg_match('#^[0-9]{1,9}$#', $infos['quantite']) || !preg_match('#^[0-9]{1,9}$#', $infos['seuil_alerte_stock'])) {
        $erreur = "Le stock et le seuil d'alerte doivent être des nombres entiers supérieurs ou égaux à 0.";
    } elseif (BD_variante_existe($conn, $idProduit, $infos['nom_variante'], $infos['contenance_taille'], $idArticle)) {
        $erreur = 'Ce produit a déjà une variante avec ce nom et cette contenance.';
    }

    if ($erreur == '') {
        $element = 'variante ' . $infos['nom_variante'] . ' du produit ' . $produit['nom_produit'];
        if ($idArticle > 0) {
            BD_modifier_variante($conn, $idArticle, $infos);
            BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', $element);
            $message = 'La variante ' . $infos['nom_variante'] . ' a été modifiée.';
        } else {
            BD_ajouter_variante($conn, $idProduit, $infos);
            BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Création', $element);
            $message = 'La variante ' . $infos['nom_variante'] . ' a été ajoutée.';
        }
        header('Location: gestionVariantes.php?id=' . $idProduit . '&msgSucces=' . urlencode($message));
        exit();
    }

    // On réaffiche ce qui a été saisi en cas d'erreur
    $variante = $infos;
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="gestionVariantes.php?id=<?php echo $idProduit; ?>" class="btn btn-primary btn-sm rounded-0">&larr; Variantes du produit</a>
        <h1 class="h3 mt-3 mb-4"><?php echo $titre . ' : ' . htmlentities($produit['nom_produit']); ?></h1>

        <?php
        if ($erreur != '') {
            echo '<div class="alert alert-danger rounded-0">' . htmlentities($erreur) . '</div>';
        }
        ?>

        <form method="post" class="card rounded-0 p-4">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nom_variante" class="form-label">Nom * (exemple : Noir)</label>
                    <input type="text" id="nom_variante" name="nom_variante" class="form-control rounded-0" maxlength="100" required
                           value="<?php echo htmlentities($variante['nom_variante']); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="contenance_taille" class="form-label">Contenance ou taille * (exemple : 50 ml)</label>
                    <input type="text" id="contenance_taille" name="contenance_taille" class="form-control rounded-0" maxlength="30" required
                           value="<?php echo htmlentities((string) $variante['contenance_taille']); ?>">
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea id="description" name="description" class="form-control rounded-0" rows="2"><?php echo htmlentities((string) $variante['description']); ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="prix_initial" class="form-label">Prix en € *</label>
                    <input type="text" id="prix_initial" name="prix_initial" class="form-control rounded-0" required
                           value="<?php echo htmlentities($variante['prix_initial']); ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="pourcentage_solde" class="form-label">Solde en % (0 = pas de solde)</label>
                    <input type="number" id="pourcentage_solde" name="pourcentage_solde" class="form-control rounded-0" min="0" max="99" required
                           value="<?php echo htmlentities($variante['pourcentage_solde']); ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="quantite" class="form-label">Stock *</label>
                    <input type="number" id="quantite" name="quantite" class="form-control rounded-0" min="0" required
                           value="<?php echo htmlentities($variante['quantite']); ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="seuil_alerte_stock" class="form-label">Seuil d'alerte *</label>
                    <input type="number" id="seuil_alerte_stock" name="seuil_alerte_stock" class="form-control rounded-0" min="0" required
                           value="<?php echo htmlentities($variante['seuil_alerte_stock']); ?>">
                </div>
            </div>

            <button type="submit" name="enregistrer" class="btn btn-primary rounded-0">Enregistrer</button>
        </form>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
