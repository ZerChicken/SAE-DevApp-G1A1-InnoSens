<?php require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
      require_once(__DIR__ . '/../include/connectBd.php');
      require_once(__DIR__ . '/../include/interactionBD.php');?>

<?php
// liste des catégories par identifiant, dans l'ordre de l'arbre
$categories = [];
foreach (aplatir_categories(BD_trouver_arbre_categories($conn)) as $categorie){
    $categories[$categorie['id_categorie']] = $categorie;
}

// --- SUPPRESSION ---
if (!empty($_POST['supprimer'])){
    $id = (int) $_POST['supprimer'];

    if (empty($categories[$id])){
        $retour = 'msgErreur=' . urlencode("Catégorie introuvable.");
    } else if (!empty($categories[$id]['enfants']) || BD_categorie_a_des_produits($conn, $id)){
        $retour = 'msgErreur=' . urlencode("La catégorie ".$categories[$id]['nom_categorie']." a des produits ou des sous-catégories : elle ne peut pas être supprimée.");
    } else {
        BD_supprimer_categorie($conn, $id);
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Suppression', 'catégorie '.$categories[$id]['nom_categorie']);
        $retour = 'msgSucces=' . urlencode("La catégorie ".$categories[$id]['nom_categorie']." a été supprimée.");
    }
    header('Location: gestionCategories.php?'.$retour);
    exit();
}

// --- CATÉGORIE À MODIFIER ---
// 0 veut dire que c'est une nouvelle catégorie
$idCategorie = (int) ($_GET['id'] ?? 0);
if ($idCategorie > 0 && empty($categories[$idCategorie])){
    header('Location: gestionCategories.php?msgErreur=' . urlencode("Catégorie introuvable."));
    exit();
}
$nom = $categories[$idCategorie]['nom_categorie'] ?? '';
$idParent = (int) ($categories[$idCategorie]['id_categorie_parent'] ?? 0); // 0 : catégorie principale
$message = '';

// --- VÉRIFICATION ET ENREGISTREMENT ---
if (!empty($_POST['enregistrer'])){
    $nom = trim($_POST['nom']);
    $idParent = (int) $_POST['parent'];
    $parent = (!empty($idParent)) ? $idParent : null;

    // nombre de niveaux que prend la catégorie avec ses sous-catégories
    $hauteur = 1;
    // on vérifie que le nouveau parent n'est pas la catégorie elle-même ou l'un de ses descendants
    $descendant = false;
    if ($idCategorie > 0){
        foreach (aplatir_categories($categories[$idCategorie]['enfants']) as $enfant){
            if ($enfant['niveau'] + 1 > $hauteur){
                $hauteur = $enfant['niveau'] + 1;
            }
            if ($enfant['id_categorie'] == $idParent){
                $descendant = true;
            }
        }
        if ($idParent === $idCategorie){
            $descendant = true;
        }
    }

    if (!preg_match('#^.{1,100}$#u', $nom)){
        $message = "Le nom est obligatoire, 100 caractères maximum.";
    } else if (!empty($idParent) && empty($categories[$idParent])){
        $message = "La catégorie parente est introuvable.";
    } else if ($descendant){
        $message = "Une catégorie ne peut pas être placée sous elle-même ou sous l'une de ses sous-catégories.";
    } else if (($categories[$idParent]['niveau'] ?? 0) + $hauteur > 4){
        $message = "Impossible : les catégories sont limitées à 4 niveaux.";
    } else if (BD_nom_categorie_existe($conn, $nom, $parent, $idCategorie)){
        $message = "Ce nom existe déjà dans la même catégorie parente.";
    } else {
        if ($idCategorie > 0){
            BD_modifier_categorie($conn, $idCategorie, $nom, $parent);
            BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', 'catégorie '.$nom);
            $succes = "La catégorie ".$nom." a été modifiée.";
        } else {
            BD_ajouter_categorie($conn, $nom, $parent);
            BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Création', 'catégorie '.$nom);
            $succes = "La catégorie ".$nom." a été ajoutée.";
        }
        header('Location: gestionCategories.php?msgSucces=' . urlencode($succes));
        exit();
    }
}

$titre = ($idCategorie > 0) ? 'Modifier une catégorie' : 'Ajouter une catégorie';

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="tableauBordAdmin.php" class="btn btn-primary btn-sm rounded-0">&larr; Tableau de bord</a>
        <h1 class="h3 mt-3 mb-4">Gestion des catégories</h1>

        <?php
        if (!empty($_GET['msgSucces'])){
            echo '<div class="alert alert-success rounded-0">'.htmlentities($_GET['msgSucces']).'</div>';
        }
        if (!empty($_GET['msgErreur'])){
            echo '<div class="alert alert-danger rounded-0">'.htmlentities($_GET['msgErreur']).'</div>';
        }
        if ($message !== ''){
            echo '<div class="alert alert-danger rounded-0">'.$message.'</div>';
        }
        ?>

        <form method="POST" class="card rounded-0 p-4 mb-4">
            <h2 class="h5"><?php echo $titre; ?></h2>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nom" class="form-label">Nom *</label>
                    <input type="text" id="nom" name="nom" maxlength="100" required class="form-control rounded-0" value="<?php echo htmlentities($nom); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="parent" class="form-label">Catégorie parente</label>
                    <select id="parent" name="parent" class="form-select rounded-0">
                        <option value="0">Aucune (catégorie principale)</option>
                        <?php
                        foreach ($categories as $id => $categorie){
                            $nomcategorie = htmlentities($categorie['nom_categorie']);
                            $choisi = ($id === $idParent) ? 'selected' : '';
                            // un tiret par niveau en dessous du premier
                            $retrait = '';
                            for ($i = 1; $i < $categorie['niveau']; $i++){
                                $retrait .= '- ';
                            }
                            echo '<option value="'.$id.'" '.$choisi.'>'.$retrait.$nomcategorie.'</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div>
                <button type="submit" name="enregistrer" value="enregistrer" class="btn btn-primary rounded-0">Enregistrer</button>
                <?php
                if ($idCategorie > 0){
                    echo '<a href="gestionCategories.php" class="btn btn-outline-secondary rounded-0">Annuler</a>';
                }
                ?>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle bg-white">
                <thead>
                    <tr><th class="text-start">Catégorie</th><th>Niveau</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php
                foreach ($categories as $id => $categorie){
                    $nomcategorie = htmlentities($categorie['nom_categorie']);
                    $marge = ($categorie['niveau'] - 1) * 2;

                    echo '<tr>';
                    echo '<td class="text-start" style="padding-left: '.($marge + 0.5).'rem;">'.$nomcategorie.'</td>';
                    echo '<td>'.$categorie['niveau'].'</td>';
                    echo '<td>';
                    echo '<a href="gestionCategories.php?id='.$id.'" class="btn btn-primary btn-sm rounded-0">Modifier</a> ';
                    echo '<form method="POST" action="gestionCategories.php" class="d-inline" onsubmit="return confirm(\'Supprimer cette catégorie ?\');">';
                    echo '<button type="submit" name="supprimer" value="'.$id.'" class="btn btn-outline-danger btn-sm rounded-0">Supprimer</button>';
                    echo '</form>';
                    echo '</td>';
                    echo '</tr>';
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
