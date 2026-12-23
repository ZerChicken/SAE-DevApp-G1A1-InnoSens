<?php
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');
require_once(__DIR__ . '/../include/champsProduit.php');

// 0 veut dire que c'est un nouveau produit
$idProduit = 0;
if (isset($_GET['id'])) {
    $idProduit = (int) $_GET['id'];
}

$erreur = '';

if ($idProduit > 0) {
    // Modification
    $produit = BD_produit($conn, $idProduit);
    if (!$produit) {
        header('Location: gestionProduits.php?msgErreur=' . urlencode('Produit introuvable.'));
        exit();
    }
    $idsCoches = BD_regroupements_produit($conn, $idProduit);
    $titre = 'Modifier un produit';
} else {
    // Nouveau produit : tous les champs sont vides
    $produit = ['nom_produit' => '', 'description_generale' => '', 'id_categorie' => 0, 'vendable_seul' => 1];
    foreach ($champsLongs as $colonne => $texte) {
        $produit[$colonne] = '';
    }
    foreach ($champsCourts as $colonne => $texte) {
        $produit[$colonne] = '';
    }
    $idsCoches = [];
    $titre = 'Ajouter un produit';
}

// Le formulaire a été envoyé
if (isset($_POST['enregistrer'])) {
    $infos = [];
    $infos['nom_produit'] = trim($_POST['nom_produit']);
    $infos['description_generale'] = trim($_POST['description_generale']);
    $idCategorie = (int) $_POST['id_categorie'];

    $infos['vendable_seul'] = 0;
    if (isset($_POST['vendable_seul'])) {
        $infos['vendable_seul'] = 1;
    }

    // Les regroupements cochés, le tableau est vide si aucun regroupement a été coché
    $idsCoches = [];
    if (isset($_POST['regroupements'])) {
        $idsCoches = $_POST['regroupements'];
    }

    foreach ($champsLongs as $colonne => $texte) {
        $infos[$colonne] = trim($_POST[$colonne]);
    }
    foreach ($champsCourts as $colonne => $texte) {
        $infos[$colonne] = trim($_POST[$colonne]);
        if (mb_strlen($infos[$colonne]) > $taillesMax[$colonne]) {
            $erreur = 'Le champ ' . $texte . ' doit contenir au maximum ' . $taillesMax[$colonne] . ' caractères.';
        }
    }

    // Les champs obligatoires
    if ($infos['nom_produit'] == '' || $infos['description_generale'] == '') {
        $erreur = 'Le nom et la description sont obligatoires.';
    } elseif (mb_strlen($infos['nom_produit']) > 100) {
        $erreur = 'Le nom doit contenir au maximum 100 caractères.';
    } elseif (!BD_categorie_existe($conn, $idCategorie)) {
        $erreur = 'Choisissez une catégorie.';
    } elseif (BD_nom_produit_existe($conn, $infos['nom_produit'], $idProduit)) {
        $erreur = 'Un autre produit porte déjà ce nom.';
    }

    if ($erreur == '') {
        if ($idProduit > 0) {
            BD_modifier_produit($conn, $idProduit, $infos, $idCategorie);
            BD_modifier_regroupements($conn, $idProduit, $idsCoches);
            BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', 'produit ' . $infos['nom_produit'] . ' (n°' . $idProduit . ')');
            $message = 'Le produit ' . $infos['nom_produit'] . ' a été modifié.';
            $page = 'gestionProduits.php?';
        } else {
            $idProduit = BD_ajouter_produit($conn, $infos, $idCategorie);
            BD_modifier_regroupements($conn, $idProduit, $idsCoches);
            BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Création', 'produit ' . $infos['nom_produit'] . ' (n°' . $idProduit . ')');
            $message = 'Le produit ' . $infos['nom_produit'] . " a été créé. Il n'est pas encore en vente : ajoutez une variante.";
            $page = 'gestionVariantes.php?id=' . $idProduit . '&';
        }
        header('Location: ' . $page . 'msgSucces=' . urlencode($message));
        exit();
    }

    // on réaffiche ce qui a été saisi en cas d'erreur
    $produit = $infos;
    $produit['id_categorie'] = $idCategorie;
}

$categories = BD_trouver_arbre_categories($conn);

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="gestionProduits.php" class="btn btn-primary btn-sm rounded-0">&larr; Gestion des produits</a>
        <h1 class="h3 mt-3 mb-4"><?php echo $titre; ?></h1>

        <?php
        if ($erreur != '') {
            echo '<div class="alert alert-danger rounded-0">' . htmlentities($erreur) . '</div>';
        }
        ?>

        <form method="post" class="card rounded-0 p-4">
            <div class="mb-3">
                <label for="nom_produit" class="form-label">Nom *</label>
                <input type="text" id="nom_produit" name="nom_produit" class="form-control rounded-0" maxlength="100" required
                       value="<?php echo htmlentities($produit['nom_produit']); ?>">
            </div>

            <div class="mb-3">
                <label for="id_categorie" class="form-label">Catégorie *</label>
                <select id="id_categorie" name="id_categorie" class="form-select rounded-0" required>
                    <option value="">Choisir une catégorie</option>
                    <?php afficher_options_categories($categories, $produit['id_categorie'], ''); ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="description_generale" class="form-label">Description *</label>
                <textarea id="description_generale" name="description_generale" class="form-control rounded-0" rows="3" required><?php echo htmlentities($produit['description_generale']); ?></textarea>
            </div>

            <?php
            // Les champs longs
            foreach ($champsLongs as $colonne => $texte) {
                echo '<div class="mb-3">';
                echo '<label for="' . $colonne . '" class="form-label">' . $texte . '</label>';
                echo '<textarea id="' . $colonne . '" name="' . $colonne . '" class="form-control rounded-0" rows="2">';
                echo htmlentities((string) $produit[$colonne]);
                echo '</textarea>';
                echo '</div>';
            }

            // Les champs courts, deux par ligne
            echo '<div class="row">';
            foreach ($champsCourts as $colonne => $texte) {
                echo '<div class="col-md-6 mb-3">';
                echo '<label for="' . $colonne . '" class="form-label">' . $texte . '</label>';
                echo '<input type="text" id="' . $colonne . '" name="' . $colonne . '" class="form-control rounded-0"';
                echo ' maxlength="' . $taillesMax[$colonne] . '" value="' . htmlentities((string) $produit[$colonne]) . '">';
                echo '</div>';
            }
            echo '</div>';

            // La case est cochée si le produit peut être vendu seul
            $coche = '';
            if ($produit['vendable_seul']) {
                $coche = ' checked';
            }
            echo '<div class="form-check mb-3">';
            echo '<input type="checkbox" id="vendable_seul" name="vendable_seul" class="form-check-input"' . $coche . '>';
            echo '<label for="vendable_seul" class="form-check-label">Vendu seul (sinon, seulement dans un lot)</label>';
            echo '</div>';

            // Les regroupements 
            echo '<p class="mb-1">Regroupements</p>';
            echo '<div class="mb-3">';
            foreach (BD_regroupements($conn) as $regroupement) {
                $idRegroupement = $regroupement['id_regroupement'];
                $coche = '';
                if (in_array($idRegroupement, $idsCoches)) {
                    $coche = ' checked';
                }
                echo '<div class="form-check form-check-inline">';
                echo '<input type="checkbox" id="regroupement' . $idRegroupement . '" name="regroupements[]" value="' . $idRegroupement . '" class="form-check-input"' . $coche . '>';
                echo '<label for="regroupement' . $idRegroupement . '" class="form-check-label">' . htmlentities($regroupement['nom_regroupement']) . '</label>';
                echo '</div>';
            }
            echo '</div>';
            ?>

            <button type="submit" name="enregistrer" class="btn btn-primary rounded-0">Enregistrer</button>
        </form>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
