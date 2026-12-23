<?php
// Ajout, choix de la photo principale et suppression d'une photo de variante
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');
require_once(__DIR__ . '/../include/envoiPhoto.php');

// L'identifiant est dans l'URL
$idArticle = 0;
if (isset($_GET['id_article'])) {
    $idArticle = (int) $_GET['id_article'];
}

$variante = BD_variante($conn, $idArticle);
if (!$variante) {
    header('Location: gestionProduits.php?msgErreur=' . urlencode('Variante introuvable.'));
    exit();
}

$element = 'photo de la variante ' . $variante['nom_variante'] . ' (article n°' . $idArticle . ')';
$erreur = '';
$message = '';

if (isset($_POST['ajouter'])) {
    $alt = trim($_POST['alt']);
    $erreur = verifier_photo($_FILES['photo']);
    if ($alt == '' || mb_strlen($alt) > 255) {
        $erreur = 'Le texte alternatif est obligatoire (255 caractères maximum).';
    }

    if ($erreur == '') {
        $chemin = enregistrer_photo($_FILES['photo'], 'images/produits/', 'variante' . $idArticle);
        if ($chemin == '') {
            $erreur = "La photo n'a pas pu être enregistrée.";
        } else {
            BD_ajouter_photo($conn, $idArticle, $chemin, $alt, $_POST['type']);
            BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Création', $element);
            $message = 'La photo a été ajoutée.';
        }
    }
} elseif (isset($_POST['principale']) || isset($_POST['supprimer'])) {
    // La photo doit appartenir à cette variante
    $photo = BD_photo($conn, (int) $_POST['id_photo']);
    if (!$photo || $photo['id_variante'] != $idArticle) {
        $erreur = 'Photo introuvable.';
    } elseif (isset($_POST['supprimer'])) {
        BD_supprimer_photo($conn, $photo['id_photo'], $idArticle);
        supprimer_fichier_photo($photo['chemin_photo']);
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Suppression', $element);
        $message = 'La photo a été supprimée.';
    } elseif ($photo['texture']) {
        $erreur = 'Une photo de texture ne peut pas être la photo principale.';
    } else {
        BD_choisir_photo_principale($conn, $photo['id_photo'], $idArticle);
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', $element . ' : nouvelle photo principale');
        $message = 'La photo principale a été changée.';
    }
} else {
    $erreur = "L'envoi a échoué : la photo doit faire 2 Mo au maximum.";
}

if ($erreur != '') {
    $fin = '&msgErreur=' . urlencode($erreur);
} else {
    $fin = '&msgSucces=' . urlencode($message);
}
header('Location: gestionVariantes.php?id=' . $variante['id_type_produit'] . $fin);
exit();
?>
