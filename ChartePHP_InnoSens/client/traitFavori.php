<?php
// Ajoute ou retire un produit des favoris
// verifConnexion renvoie vers la page de connexion si le client n'est pas connecté
require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

$idProduit = 0;
if (isset($_POST['id_produit'])) {
    $idProduit = (int) $_POST['id_produit'];
}

$idClient = BD_id_client($conn, $_SESSION['email']);

// Le nom du bouton cliqué indique l'action à faire
if (isset($_POST['ajouter'])) {
    BD_ajouter_favori($conn, $idClient, $idProduit);
}
if (isset($_POST['retirer'])) {
    BD_supprimer_favori($conn, $idClient, $idProduit);
}

// La fiche produit envoie la variante affichée : on retourne sur cette fiche
// Sinon, le clic vient de la page Mes favoris
if (isset($_POST['variante'])) {
    $idVariante = (int) $_POST['variante'];
    header('Location: ../visiteur/ficheProduit.php?id=' . $idProduit . '&variante=' . $idVariante);
} else {
    header('Location: favoris.php');
}
exit();
?>
