<?php
// US43.2 : créer une nouvelle page
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');
require_once(__DIR__ . '/../include/envoiPhoto.php');

$titre = '';
$slug = '';
$texte = '';
$alt = '';
$erreur = '';

if (isset($_POST['creer'])) {
    $titre = trim($_POST['titre']);
    $slug = trim($_POST['slug']);
    $texte = trim($_POST['texte']);
    $alt = trim($_POST['texte_alternatif']);
    $avecImage = $_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE;

    if ($titre == '' || mb_strlen($titre) > 100) {
        $erreur = 'Le titre est obligatoire (100 caractères maximum).';
    } elseif (BD_titre_page_existe($conn, $titre, 0)) {
        $erreur = 'Une page a déjà ce titre.';
    } elseif (!preg_match('#^[a-z0-9]+(-[a-z0-9]+)*$#D', $slug) || strlen($slug) > 100) {
        // Le slug est dans l'adresse de la page : pas d'espace, d'accent ni de majuscule
        $erreur = "L'identifiant doit contenir seulement des minuscules sans accent, des chiffres et des tirets (exemple : mentions-legales).";
    } elseif (BD_page_par_slug($conn, $slug)) {
        $erreur = 'Une page a déjà cet identifiant.';
    } elseif ($texte == '' || mb_strlen($texte) > 10000) {
        $erreur = 'Le contenu est obligatoire (10 000 caractères maximum).';
    }

    // L'image est facultative
    $image = null;
    if ($erreur == '' && $avecImage) {
        $erreur = verifier_photo($_FILES['photo']);
        if ($erreur == '') {
            $erreur = verifier_texte_alternatif($alt);
        }
        if ($erreur == '') {
            $image = enregistrer_photo($_FILES['photo'], 'images/pages/', $slug);
            if ($image == '') {
                $erreur = "La photo n'a pas pu être enregistrée.";
            }
        }
    }

    if ($erreur == '') {
        $idPage = BD_ajouter_page($conn, $titre, $slug, $texte, $image, $alt);
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Création', 'page ' . $titre);
        header('Location: formContenu.php?id=' . $idPage . '&msgSucces=' . urlencode('La page a été créée.'));
        exit();
    }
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
        <h1 class="h3 mt-3 mb-4">Créer une page</h1>

        <?php
        if ($erreur != '') {
            echo '<div class="alert alert-danger rounded-0">' . htmlentities($erreur) . '</div>';
        }
        ?>

        <form method="post" enctype="multipart/form-data" class="card rounded-0 p-4">
            <div class="mb-3">
                <label for="titre" class="form-label">Titre *</label>
                <input type="text" id="titre" name="titre" class="form-control rounded-0" maxlength="100" required
                       value="<?php echo htmlentities($titre); ?>">
            </div>
            <div class="mb-3">
                <label for="slug" class="form-label">Identifiant dans l'adresse * (exemple : mentions-legales)</label>
                <input type="text" id="slug" name="slug" class="form-control rounded-0" maxlength="100" required
                       value="<?php echo htmlentities($slug); ?>">
            </div>
            <div class="mb-3">
                <label for="texte" class="form-label">Contenu *</label>
                <textarea id="texte" name="texte" class="form-control rounded-0" rows="10" maxlength="10000" required><?php echo htmlentities($texte); ?></textarea>
            </div>
            <div class="mb-3">
                <label for="photo" class="form-label">Image, facultative (jpg, png ou webp, 2 Mo maximum)</label>
                <input type="file" id="photo" name="photo" class="form-control rounded-0" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <div class="mb-3">
                <label for="texte_alternatif" class="form-label">Texte alternatif, obligatoire s'il y a une image</label>
                <input type="text" id="texte_alternatif" name="texte_alternatif" class="form-control rounded-0" maxlength="255"
                       value="<?php echo htmlentities($alt); ?>">
            </div>
            <div><button type="submit" name="creer" class="btn btn-primary rounded-0">Créer la page</button></div>
        </form>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
