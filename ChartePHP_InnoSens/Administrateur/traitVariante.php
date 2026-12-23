<?php
// Suppression d'une variante
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');
require_once(__DIR__ . '/../include/envoiPhoto.php');

$idArticle = 0;
if (isset($_POST['id_article'])) {
    $idArticle = (int) $_POST['id_article'];
}

$variante = BD_variante($conn, $idArticle);
if (!$variante) {
    header('Location: gestionProduits.php?msgErreur=' . urlencode('Variante introuvable.'));
    exit();
}

$idProduit = $variante['id_type_produit'];
$produit = BD_produit($conn, $idProduit);
$typeMessage = 'msgSucces';
$message = '';

if (isset($_POST['supprimer'])) {
    if (BD_variante_utilisee($conn, $idArticle)) {
        $typeMessage = 'msgErreur';
        $message = "Cette variante a déjà été commandée ou fait partie d'un lot : mettez son stock à 0 pour ne plus la vendre.";
    } elseif ($produit['actif'] && BD_nb_variantes($conn, $idProduit) == 1) {
        // Un produit en vente doit garder au moins une variante
        $typeMessage = 'msgErreur';
        $message = "C'est la seule variante du produit : retirez d'abord le produit de la vente.";
    } else {
        // On lit les photos avant, pour pouvoir supprimer aussi leurs fichiers
        $photos = BD_photos_variante($conn, $idArticle);
        BD_supprimer_variante($conn, $idArticle);
        foreach ($photos as $photo) {
            supprimer_fichier_photo($photo['chemin_photo']);
        }
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Suppression', 'variante ' . $variante['nom_variante'] . ' du produit ' . $produit['nom_produit']);
        $message = 'La variante ' . $variante['nom_variante'] . ' a été supprimée.';
    }
}

header('Location: gestionVariantes.php?id=' . $idProduit . '&' . $typeMessage . '=' . urlencode($message));
exit();
?>
