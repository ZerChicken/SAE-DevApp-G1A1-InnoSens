<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

if (empty($_SESSION['email'])) {
    header('Location: ../formConnexion.php?msgErreur=' . urlencode("Veuillez vous connecter."));
    exit();
}

if (!isset($_POST['Valider']) || empty($_SESSION['panier'])) {
    header('Location: ../visiteur/panier.php');
    exit();
}

$idLivraison = filter_input(INPUT_POST, 'adresse_livraison', FILTER_VALIDATE_INT);
$idFacturation = filter_input(INPUT_POST, 'adresse_facturation', FILTER_VALIDATE_INT);

if (!$idLivraison || !$idFacturation) {
    header('Location: validationCommande.php?msgErreur=' . urlencode("Veuillez sélectionner des adresses de livraison et de facturation valides."));
    exit();
}

try {
    $idCommande = BD_creer_commande($conn, $_SESSION['email'], $_SESSION['panier'], $idLivraison, $idFacturation);

    unset($_SESSION['panier']);
    $_SESSION['id_derniere_commande'] = $idCommande;

    header('Location: confirmationCommande.php?id_commande=' . $idCommande);
    exit();

} catch (Exception $e) {
    $message = $e->getMessage();
    if ($e instanceof PDOException) {
        $message = "La commande n'a pas pu être enregistrée. Vérifiez votre panier et réessayez.";
        if ($e->errorInfo[1] == 20010) {
            $message = 'Commande refusée : vous avez un ou plusieurs impayés en cours.';
        }
    }
    header('Location: validationCommande.php?msgErreur=' . urlencode($message));
    exit();
}