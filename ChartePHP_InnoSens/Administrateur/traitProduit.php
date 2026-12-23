<?php
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');
require_once(__DIR__ . '/../include/envoiPhoto.php');

$idProduit = 0;
if (isset($_POST['id_produit'])) {
    $idProduit = (int) $_POST['id_produit'];
}

$produit = BD_produit($conn, $idProduit);
if (!$produit) {
    header('Location: gestionProduits.php?msgErreur=' . urlencode('Produit introuvable.'));
    exit();
}

$nom = $produit['nom_produit'];
$element = 'produit ' . $nom . ' (n°' . $idProduit . ')';
$typeMessage = 'msgSucces';
$message = '';

if (isset($_POST['retirer'])) {
    // Le produit reste dans la base, mais il n'est plus en vente
    BD_changer_vente_produit($conn, $idProduit, 0);
    BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', $element . ' retiré de la vente');
    $message = 'Le produit ' . $nom . " n'est plus en vente.";
}

if (isset($_POST['supprimer'])) {
    // On supprime seulement un produit retiré de la vente, jamais commandé et dans aucun lot
    if ($produit['actif'] || BD_produit_utilise($conn, $idProduit)) {
        $typeMessage = 'msgErreur';
        $message = 'Le produit ' . $nom . " ne peut pas être supprimé : il est en vente, a déjà été commandé ou fait partie d'un lot.";
    } else {
        // On garde la liste des photos d'abord puis on effaces leurs fichiers 
        $photos = [];
        foreach (BD_variantes_produit($conn, $idProduit) as $variante) {
            $photos = array_merge($photos, BD_photos_variante($conn, $variante['id_article']));
        }
        BD_supprimer_produit($conn, $idProduit);
        foreach ($photos as $photo) {
            supprimer_fichier_photo($photo['chemin_photo']);
        }
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Suppression', $element);
        $message = 'Le produit ' . $nom . ' a été supprimé.';
    }
}

if (isset($_POST['remettre'])) {
    // Sans variante, le produit ne peut pas être vendu
    if (BD_nb_variantes($conn, $idProduit) > 0) {
        BD_changer_vente_produit($conn, $idProduit, 1);
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', $element . ' mis en vente');
        $message = 'Le produit ' . $nom . ' est en vente.';
    } else {
        $typeMessage = 'msgErreur';
        $message = 'Ajoutez au moins une variante au produit ' . $nom . ' avant de le mettre en vente.';
    }
}

header('Location: gestionProduits.php?' . $typeMessage . '=' . urlencode($message));
exit();
?>
