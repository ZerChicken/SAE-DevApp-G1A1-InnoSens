<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../include/connectBd.php');

if (!isset($_POST['Valider']) || empty($_SESSION['panier'])) {
    header('Location: ../visiteur/panier.php');
    exit();
}

$idLivraison   = (int) ($_POST['adresse_livraison'] ?? 0);
$idFacturation = (int) ($_POST['adresse_facturation'] ?? 0);

try {
    $reqClient = $conn->prepare('SELECT id_client FROM Client WHERE email = :email');
    $reqClient->execute([':email' => $_SESSION['email']]);
    $idClient = $reqClient->fetchColumn();

    $reqAdr = $conn->prepare('SELECT COUNT(*) FROM Client_Adresse WHERE id_client = :c AND id_adresse = :a');
    foreach ([$idLivraison, $idFacturation] as $idAdr) {
        $reqAdr->execute([':c' => $idClient, ':a' => $idAdr]);
        if ($reqAdr->fetchColumn() == 0) {
            header('Location: validationCommande.php?msgErreur=' . urlencode("Adresse invalide."));
            exit();
        }
    }

    $conn->beginTransaction();

    //US24
    $reqImpaye = $conn->prepare("SELECT COUNT(*) FROM Commande WHERE id_client = :id_client AND statut_commande = 'impaye'");    $reqImpaye->execute([':id_client' => $idClient]);
    if ((int) $reqImpaye->fetchColumn() > 0) {
        throw new Exception('Commande refusée : vous avez des impayés en cours.');
    }

    $reqArt = $conn->prepare('SELECT quantite,
                                     ROUND(prix_initial * (1 - pourcentage_solde / 100), 2) AS prix
                              FROM Variante_Produit
                              WHERE id_article = :id
                              FOR UPDATE');
    $lignes = [];
    $total = 0;
    foreach ($_SESSION['panier'] as $idArticle => $qte) {
        $idArticle = (int) $idArticle;
        $qte = (int) $qte;
        $reqArt->execute([':id' => $idArticle]);
        $art = $reqArt->fetch();
        if (!$art || $qte < 1 || $qte > $art['quantite']) {
            $conn->rollBack();
            header('Location: validationCommande.php?msgErreur=' . urlencode("Stock insuffisant pour un des produits."));
            exit();
        }
        $lignes[] = ['id' => $idArticle, 'qte' => $qte, 'prix' => $art['prix']];
        $total += $qte * $art['prix'];
    }

    //US24
    $reqCmd = $conn->prepare("INSERT INTO Commande (id_client, date_commande, statut_commande, montant_total, id_adresse_livraison, id_adresse_facturation)
                      VALUES (:client, NOW(), 'devis', :total, :livraison, :facturation)");
    $reqCmd->execute([
        ':client'      => $idClient,
        ':total'       => round($total, 2),
        ':livraison'   => $idLivraison,
        ':facturation' => $idFacturation
    ]);
    $idCommande = (int) $conn->lastInsertId();

    $reqLigne = $conn->prepare('INSERT INTO Ligne_Commande (id_commande, id_article, quantite_commandee, prix_unitaire)
                        VALUES (:commande, :article, :qte, :prix)');
    $reqStock = $conn->prepare('UPDATE Variante_Produit
                            SET quantite = quantite - :qte
                            WHERE id_article = :article');

    foreach ($lignes as $l) {
        $reqLigne->execute([
            ':commande' => $idCommande,
            ':article'  => $l['id'],
            ':qte'      => $l['qte'],
            ':prix'     => $l['prix']
        ]);

        $reqStock->execute([
            ':qte'     => $l['qte'],
            ':article' => $l['id']
        ]);
    }
    $conn->commit();

    unset($_SESSION['panier']);
    header('Location: paiement.php?id_commande=' . $idCommande);
    exit();

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    header('Location: validationCommande.php?msgErreur=' . urlencode($e->getMessage()));
    exit();
}
?>