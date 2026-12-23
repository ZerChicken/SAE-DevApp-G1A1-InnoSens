<?php
// US43.1 : modifier les textes et les images d'une page
// Chaque bloc de la page a son propre formulaire
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');
require_once(__DIR__ . '/../include/envoiPhoto.php');

$idPage = 0;
if (isset($_GET['id'])) {
    $idPage = (int) $_GET['id'];
}

$page = BD_page($conn, $idPage);
if (!$page) {
    header('Location: gestionContenu.php?msgErreur=' . urlencode('Page introuvable.'));
    exit();
}

$blocs = BD_blocs_page($conn, $page['slug']);
$erreur = '';

// Pour une page créée par l'administrateur, le titre à modifier est celui de la page
if (!$page['page_fixe']) {
    $blocs[1]['titre'] = $page['titre'];
}

if (isset($_POST['enregistrer'])) {
    // Le bloc doit appartenir à cette page
    $numero = (int) $_POST['numero'];
    if (!isset($blocs[$numero])) {
        header('Location: gestionContenu.php?msgErreur=' . urlencode('Bloc introuvable.'));
        exit();
    }
    $bloc = $blocs[$numero];

    // On change seulement les champs que ce bloc possède
    $bloc['texte'] = trim($_POST['texte']);
    if ($bloc['sur_titre'] !== null) {
        $bloc['sur_titre'] = trim($_POST['sur_titre']);
    }
    if ($bloc['titre'] !== null) {
        $bloc['titre'] = trim($_POST['titre']);
    }

    if ($bloc['texte'] == '' || $bloc['titre'] === '' || $bloc['sur_titre'] === '') {
        $erreur = 'Les textes ne peuvent pas être vides.';
    } elseif (mb_strlen((string) $bloc['sur_titre']) > 100) {
        $erreur = 'Le sur-titre doit contenir au maximum 100 caractères.';
    } elseif (mb_strlen((string) $bloc['titre']) > 150) {
        $erreur = 'Le titre doit contenir au maximum 150 caractères.';
    } elseif (mb_strlen($bloc['texte']) > 10000) {
        $erreur = 'Le texte doit contenir au maximum 10 000 caractères.';
    } elseif (!$page['page_fixe'] && mb_strlen($bloc['titre']) > 100) {
        $erreur = 'Le titre de la page doit contenir au maximum 100 caractères.';
    } elseif (!$page['page_fixe'] && BD_titre_page_existe($conn, $bloc['titre'], $idPage)) {
        $erreur = 'Une page a déjà ce titre.';
    }

    // L'image : si aucun fichier n'est choisi, on garde l'image actuelle
    $ancienneImage = $bloc['image'];
    $nouvelleImage = false;
    if (isset($_FILES['photo'])) {
        $bloc['texte_alternatif'] = trim($_POST['texte_alternatif']);
        $nouvelleImage = $_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE;

        if ($erreur == '' && $nouvelleImage) {
            $erreur = verifier_photo($_FILES['photo']);
        }
        if ($erreur == '' && ($nouvelleImage || $ancienneImage !== null)) {
            $erreur = verifier_texte_alternatif($bloc['texte_alternatif']);
        }
    }

    if ($erreur == '' && $nouvelleImage) {
        $bloc['image'] = enregistrer_photo($_FILES['photo'], 'images/pages/', 'page' . $idPage);
        if ($bloc['image'] == '') {
            $bloc['image'] = $ancienneImage;
            $erreur = "La photo n'a pas pu être enregistrée.";
        }
    }

    if ($erreur == '') {
        if (!$page['page_fixe']) {
            BD_modifier_titre_page($conn, $idPage, $bloc['titre']);
            $bloc['titre'] = null; // déjà enregistré dans la page
        }
        BD_modifier_bloc($conn, $bloc);
        if ($nouvelleImage && $ancienneImage !== null) {
            supprimer_fichier_photo($ancienneImage);
        }
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', 'page ' . $page['titre'] . ' (' . $bloc['emplacement'] . ')');
        header('Location: formContenu.php?id=' . $idPage . '&msgSucces=' . urlencode('Le contenu a été modifié.'));
        exit();
    }

    // On réaffiche ce qui a été saisi en cas d'erreur
    $blocs[$numero] = $bloc;
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Si le fichier est vraiment trop gros, PHP vide tout le formulaire
    $erreur = "L'envoi a échoué : la photo doit faire 2 Mo au maximum.";
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="gestionContenu.php" class="btn btn-primary btn-sm rounded-0">&larr; Liste des pages</a>
        <a href="<?php echo $racineSite . lien_page($page); ?>" class="btn btn-outline-secondary btn-sm rounded-0">Voir la page</a>
        <h1 class="h3 mt-3 mb-4">Modifier la page : <?php echo htmlentities($page['titre']); ?></h1>

        <?php
        if ($erreur != '') {
            echo '<div class="alert alert-danger rounded-0">' . htmlentities($erreur) . '</div>';
        } elseif (isset($_GET['msgSucces'])) {
            echo '<div class="alert alert-success rounded-0">' . htmlentities($_GET['msgSucces']) . '</div>';
        }

        foreach ($blocs as $numero => $bloc) {
            echo '<form method="post" enctype="multipart/form-data" action="formContenu.php?id=' . $idPage . '" class="card rounded-0 p-4 mb-4">';
            echo '<h2 class="h5">' . htmlentities($bloc['emplacement']) . '</h2>';
            echo '<input type="hidden" name="numero" value="' . $numero . '">';

            if ($bloc['sur_titre'] !== null) {
                echo '<label for="sur_titre' . $numero . '" class="form-label">Sur-titre *</label>';
                echo '<input type="text" id="sur_titre' . $numero . '" name="sur_titre" class="form-control rounded-0 mb-3" maxlength="100" required value="' . htmlentities($bloc['sur_titre']) . '">';
            }
            if ($bloc['titre'] !== null) {
                echo '<label for="titre' . $numero . '" class="form-label">Titre *</label>';
                echo '<textarea id="titre' . $numero . '" name="titre" class="form-control rounded-0 mb-3" rows="2" maxlength="150" required>' . htmlentities($bloc['titre']) . '</textarea>';
            }
            echo '<label for="texte' . $numero . '" class="form-label">Texte *</label>';
            echo '<textarea id="texte' . $numero . '" name="texte" class="form-control rounded-0 mb-3" rows="4" maxlength="10000" required>' . htmlentities($bloc['texte']) . '</textarea>';

            // Une page créée par l'administrateur peut toujours recevoir une image
            if ($bloc['image'] !== null || !$page['page_fixe']) {
                if ($bloc['image'] !== null) {
                    echo '<p><img src="' . $racineSite . htmlentities($bloc['image']) . '" alt="' . htmlentities((string) $bloc['texte_alternatif']) . '" height="120"></p>';
                }
                echo '<label for="photo' . $numero . '" class="form-label">Nouvelle image (jpg, png ou webp, 2 Mo maximum)</label>';
                echo '<input type="file" id="photo' . $numero . '" name="photo" class="form-control rounded-0 mb-3" accept=".jpg,.jpeg,.png,.webp">';
                echo '<label for="texte_alternatif' . $numero . '" class="form-label">Texte alternatif (décrit l\'image pour les personnes malvoyantes)</label>';
                echo '<input type="text" id="texte_alternatif' . $numero . '" name="texte_alternatif" class="form-control rounded-0 mb-3" maxlength="255" value="' . htmlentities((string) $bloc['texte_alternatif']) . '">';
            }
            echo '<div><button type="submit" name="enregistrer" class="btn btn-primary rounded-0">Enregistrer</button></div>';
            echo '</form>';
        }
        ?>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
