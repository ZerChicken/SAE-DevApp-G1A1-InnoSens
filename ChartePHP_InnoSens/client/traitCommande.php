<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../include/connectBd.php');

if (!isset($_POST['Valider']) || empty($_SESSION['panier'])) {
    header('Location: ../visiteur/panier.php');
    exit();
}

$ids = array_map('intval', array_keys($_SESSION['panier']));
$marques = implode(',', array_fill(0, count($ids), '?'));

try {
    $conn->beginTransaction();

    // 1. Récupérer les articles et stocks actuels en base
    $reqArt = $conn->prepare('SELECT v.id_article, v.quantite AS stock,
                                   ROUND(v.prix_initial * (1 - v.pourcentage_solde / 100), 2) AS prix
                            FROM Variante_Produit v
                            WHERE v.id_article IN (' . $marques . ')
                            FOR UPDATE');
    $reqArt->execute($ids);
    $variantesDb = $reqArt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($variantesDb)) {
        throw new Exception("Aucun article valide dans le panier.");
    }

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
    $lignesAInserer = [];

    foreach ($variantesDb as $row) {
        $idArt = (int) $row['id_article'];
        $qteDemandee = (int) $_SESSION['panier'][$idArt];
        $stockDispo = (int) $row['stock'];

        if ($qteDemandee <= 0) {
            continue;
        }

        if ($stockDispo < $qteDemandee) {
            throw new Exception("Stock insuffisant pour l'article #" . $idArt . " (disponible : " . $stockDispo . ").");
        }

        $prixUnitaire = (float) $row['prix'];
        $total += $prixUnitaire * $qteDemandee;

        $lignesAInserer[] = [
            'id_article'    => $idArt,
            'quantite'      => $qteDemandee,
            'prix_unitaire' => $prixUnitaire
        ];
    }

    if (empty($lignesAInserer)) {
        throw new Exception("Votre panier ne contient aucune quantité valide.");
    }

    // 2. Récupérer l'identifiant du client connecté
    // Adapte le nom de la table/colonne si besoin (ex. Utilisateur ou Client)
    $reqClient = $conn->prepare('SELECT id_client FROM Client WHERE email = :email');
    $reqClient->execute([':email' => $_SESSION['email']]);
    $idClient = $reqClient->fetchColumn();

    if (!$idClient) {
        throw new Exception("Compte client introuvable.");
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
            ':id_commande'   => $idCommande,
            ':id_article'    => $ligne['id_article'],
            ':quantite'      => $ligne['quantite'],
            ':prix_unitaire' => $ligne['prix_unitaire']
        ]);

        $reqStock->execute([
            ':qte'        => $ligne['quantite'],
            ':id_article' => $ligne['id_article']
        ]);

        $reqStock->execute([
            ':qte'     => $l['qte'],
            ':article' => $l['id']
        ]);
    }
    $conn->commit();

    // 5. Vider le panier et rediriger
    unset($_SESSION['panier']);
    $_SESSION['id_derniere_commande'] = $idCommande;

    header('Location: confirmationCommande.php');
    exit();

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    header('Location: validationCommande.php?msgErreur=' . urlencode($e->getMessage()));
    exit();
}