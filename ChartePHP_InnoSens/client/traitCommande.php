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

$ids = array_map('intval', array_keys($_SESSION['panier']));
$ids = array_filter($ids, function ($id) { return $id > 0; });

if (empty($ids)) {
    header('Location: ../visiteur/panier.php');
    exit();
}

$marques = implode(',', array_fill(0, count($ids), '?'));

try {
    $conn->beginTransaction();

    // 1. Récupérer et verrouiller le client connecté
    $reqClient = $conn->prepare('SELECT id_client FROM Client WHERE email = :email');
    $reqClient->execute([':email' => $_SESSION['email']]);
    $idClient = (int) $reqClient->fetchColumn();

    if ($idClient <= 0) {
        throw new Exception("Compte client introuvable.");
    }

    // 2. Vérifier les impayés APRÈS avoir récupéré $idClient (BUG03)
    $reqImpaye = $conn->prepare("SELECT COUNT(*) FROM Commande WHERE id_client = :id_client AND statut_commande = 'impaye'");
    $reqImpaye->execute([':id_client' => $idClient]);
    if ((int) $reqImpaye->fetchColumn() > 0) {
        throw new Exception("Commande refusée : vous avez un ou plusieurs impayés en cours.");
    }

    // Vérifier que les adresses appartiennent bien au client
    $reqAdr = $conn->prepare('SELECT COUNT(*) FROM Client_Adresse WHERE id_client = :id_client AND id_adresse = :id_adresse');
    $reqAdr->execute([':id_client' => $idClient, ':id_adresse' => $idLivraison]);

    if ((int) $reqAdr->fetchColumn() === 0) {
        throw new Exception("Adresse de livraison invalide.");
    }

    $reqAdr->execute([':id_client' => $idClient, ':id_adresse' => $idFacturation]);

    if ((int) $reqAdr->fetchColumn() === 0) {
        throw new Exception("Adresse de facturation invalide.");
    }

    // 3. Récupérer et verrouiller les variantes du panier
    $reqArt = $conn->prepare('SELECT v.id_article, v.quantite * tp.actif AS stock,
                                   ROUND(v.prix_initial * (1 - v.pourcentage_solde / 100), 2) AS prix
                            FROM Variante_Produit v
                            INNER JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                            WHERE v.id_article IN (' . $marques . ')
                            FOR UPDATE');
    $reqArt->execute(array_values($ids));
    $variantesDb = $reqArt->fetchAll(PDO::FETCH_ASSOC);
    // les créations validées du client se commandent comme les variantes
    $variantesDb = array_merge($variantesDb, BD_creations_panier($conn, $ids, $_SESSION['email']));

    if (empty($variantesDb)) {
        throw new Exception("Aucun article valide dans le panier.");
    }

    $total = 0.0;
    $lignesAInserer = [];

    foreach ($variantesDb as $row) {
        $idArt = (int) $row['id_article'];
        $qteDemandee = (int) ($_SESSION['panier'][$idArt] ?? 0);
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

    // 4. Créer la commande
    $reqCmd = $conn->prepare("INSERT INTO Commande (id_client, date_commande, statut_commande, montant_total, id_adresse_livraison, id_adresse_facturation)
                              VALUES (:client, NOW(), 'devis', :total, :livraison, :facturation)");
    $reqCmd->execute([
        ':client'      => $idClient,
        ':total'       => round($total, 2),
        ':livraison'   => $idLivraison,
        ':facturation' => $idFacturation
    ]);
    $idCommande = (int) $conn->lastInsertId();

    // 5. BUG01 : insérer les lignes depuis $lignesAInserer
    $reqLigne = $conn->prepare('INSERT INTO Ligne_Commande (id_commande, id_article, quantite_commandee, prix_unitaire)
                                VALUES (:id_commande, :id_article, :quantite, :prix_unitaire)');

    foreach ($lignesAInserer as $ligne) {
        $reqLigne->execute([
            ':id_commande'   => $idCommande,
            ':id_article'    => $ligne['id_article'],
            ':quantite'      => $ligne['quantite'],
            ':prix_unitaire' => $ligne['prix_unitaire']
        ]);
    }

    $conn->commit();

    unset($_SESSION['panier']);
    $_SESSION['id_derniere_commande'] = $idCommande;

    header('Location: confirmationCommande.php?id_commande=' . $idCommande);
    exit();

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    $message = $e->getMessage();
    // Erreur envoyée par la base : on affiche un message lisible pour le client
    if ($e instanceof PDOException) {
        $message = "La commande n'a pas pu être enregistrée. Vérifiez votre panier et réessayez.";
        // 20010 est le numéro d'erreur du trigger t_b_i_Commande (2 impayés ou plus)
        if ($e->errorInfo[1] == 20010) {
            $message = 'Commande refusée : vous avez un ou plusieurs impayés en cours.';
        }
    }
    header('Location: validationCommande.php?msgErreur=' . urlencode($message));
    exit();
}