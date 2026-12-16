<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../include/connectBd.php');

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

try {
    $reqCmd = $conn->prepare("SELECT c.id_commande, c.statut_commande
                              FROM Commande c
                              JOIN Client cl ON cl.id_client = c.id_client
                              WHERE c.id_commande = :id_commande AND cl.email = :email");
    $reqCmd->execute([
        ':id_commande' => $idCommande,
        ':email'       => $_SESSION['email']
    ]);
    $commande = $reqCmd->fetch(PDO::FETCH_ASSOC);

    if (!$commande) {
        header('Location: historiqueCommandes.php');
        exit();
    }

    $conn->beginTransaction();

    $estImmediat = ($methode === 'CB' || $methode === 'PayPal');
    $etatReglement = $estImmediat ? 'validé' : 'en attente';
    $reference = $estImmediat ? ('TRX-' . strtoupper(bin2hex(random_bytes(5)))) : null;
    $dateReglement = $estImmediat ? date('Y-m-d H:i:s') : null;

    $reqReg = $conn->prepare("INSERT INTO Reglement (etat, methode, reference_transaction, date_reglement, id_commande)
                              VALUES (:etat, :methode, :ref, :date_reg, :id_commande)");
    $reqReg->execute([
        ':etat'        => $etatReglement,
        ':methode'     => $methode,
        ':ref'         => $reference,
        ':date_reg'    => $dateReglement,
        ':id_commande' => $idCommande
    ]);

    if ($estImmediat) {
        $reqMaj = $conn->prepare("UPDATE Commande
                                  SET statut_commande = 'réglée'
                                  WHERE id_commande = :id_commande");
        $reqMaj->execute([':id_commande' => $idCommande]);
    }

    $conn->commit();

    header('Location: confirmationCommande.php?id_commande=' . $idCommande);
    exit();

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    header('Location: paiement.php?id_commande=' . $idCommande . '&msgErreur=' . urlencode("Erreur lors de l'enregistrement du paiement."));
    exit();
}