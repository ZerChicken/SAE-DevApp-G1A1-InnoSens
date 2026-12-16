<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');

    function revenir($type, $msg){
        header('Location: mesAdresses.php?' . $type . '=' . urlencode($msg));
        exit();
    }

    if (!isset($_POST['Supprimer'])) {
        revenir('msgErreur', "Erreur lors de la suppression.");
    }
    $id = (int) $_POST['id_adresse'];

    $req = $conn->prepare('SELECT id_client FROM Client WHERE email = :email');
    $req->execute([':email' => $_SESSION['email']]);
    $idClient = $req->fetchColumn();

    // 1. L'adresse doit appartenir au client
    $req = $conn->prepare('SELECT id_adresse FROM Client_Adresse WHERE id_adresse = :id AND id_client = :client');
    $req->execute([':id' => $id, ':client' => $idClient]);
    if (!$req->fetch()) {
        revenir('msgErreur', "Vous ne pouvez supprimer que vos propres adresses.");
    }

    // 2. Refus si une commande en cours (pas encore livrée) utilise cette adresse
    $req = $conn->prepare("SELECT COUNT(*) FROM Commande
                           WHERE (id_adresse_livraison = :id1 OR id_adresse_facturation = :id2)
                           AND statut_commande <> 'livrée'");
    $req->execute([':id1' => $id, ':id2' => $id]);
    if ($req->fetchColumn() > 0) {
        revenir('msgErreur', "Cette adresse est utilisée par une commande en cours : elle ne pourra être supprimée qu'après la livraison.");
    }

    $conn->beginTransaction();
    // 3. On retire l'adresse du carnet du client
    $req = $conn->prepare('DELETE FROM Client_Adresse WHERE id_adresse = :id AND id_client = :client');
    $req->execute([':id' => $id, ':client' => $idClient]);

    // 4. On supprime l'adresse elle-même seulement si aucune commande (livrée) ne la référence
    $req = $conn->prepare('SELECT COUNT(*) FROM Commande WHERE id_adresse_livraison = :id1 OR id_adresse_facturation = :id2');
    $req->execute([':id1' => $id, ':id2' => $id]);
    if ($req->fetchColumn() == 0) {
        $req = $conn->prepare('DELETE FROM Adresse WHERE id_adresse = :id');
        $req->execute([':id' => $id]);
    }
    $conn->commit();

    revenir('msgSucces', "L'adresse a bien été supprimée.");
?>