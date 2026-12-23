<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

if (empty($_SESSION['email']) || !isset($_POST['payer'])) {
    header('Location: historiqueCommandes.php');
    exit();
}

$idCommande = (int) ($_POST['id_commande'] ?? 0);
$methode = $_POST['methode'] ?? '';
$methodesAutorisees = ['CB', 'PayPal', 'virement'];

if ($idCommande <= 0 || !in_array($methode, $methodesAutorisees, true)) {
    header('Location: paiement.php?id_commande=' . $idCommande . '&msgErreur=' . urlencode('Mode de paiement invalide.'));
    exit();
}

$commande = BD_commande_client($conn, $idCommande, $_SESSION['email']);

if (!$commande) {
    header('Location: historiqueCommandes.php');
    exit();
}

if (!BD_enregistrer_reglement($conn, $idCommande, $methode)) {
    header('Location: paiement.php?id_commande=' . $idCommande . '&msgErreur=' . urlencode("Erreur lors de l'enregistrement du paiement."));
    exit();
}

header('Location: confirmationCommande.php?id_commande=' . $idCommande);
exit();