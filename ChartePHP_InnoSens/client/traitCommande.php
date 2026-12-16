<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../include/connectBd.php');

if (empty($_SESSION['email'])) {
    header('Location: ../formConnexion.php');
    exit();
}

if (empty($_SESSION['panier'])) {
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

    // 3. Créer la commande
    // Adapte les noms de colonnes selon ta table Commande
    $reqCmd = $conn->prepare('INSERT INTO Commande (id_client, date_commande, montant_total)
                              VALUES (:id_client, NOW(), :total)');
    $reqCmd->execute([
        ':id_client' => $idClient,
        ':total'     => $total
    ]);
    $idCommande = (int) $conn->lastInsertId();

    // 4. Insérer les lignes de commande et mettre à jour le stock
    // Adapte le nom de la table de détail si besoin (ex. Ligne_Commande ou Detail_Commande)
    $reqLigne = $conn->prepare('INSERT INTO Ligne_Commande (id_commande, id_article, quantite, prix_unitaire)
                              VALUES (:id_commande, :id_article, :quantite, :prix_unitaire)');
    $reqStock = $conn->prepare('UPDATE Variante_Produit
                              SET quantite = quantite - :qte
                              WHERE id_article = :id_article');

    foreach ($lignesAInserer as $ligne) {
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
    $_SESSION['erreurCommande'] = $e->getMessage();
    header('Location: validationCommande.php');
    exit();
}