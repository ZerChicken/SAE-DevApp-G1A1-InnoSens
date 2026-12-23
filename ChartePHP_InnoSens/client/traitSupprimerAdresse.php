<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    function revenir($type, $msg){
        header('Location: mesAdresses.php?' . $type . '=' . urlencode($msg));
        exit();
    }

    if (!isset($_POST['Supprimer'])) {
        revenir('msgErreur', "Erreur lors de la suppression.");
    }
    $id = (int) $_POST['id_adresse'];

    $idClient = BD_id_client($conn, $_SESSION['email']);

    // 1. L'adresse doit appartenir au client
    if (!BD_adresse_appartient_au_client($conn, $id, $idClient)) {
        revenir('msgErreur', "Vous ne pouvez supprimer que vos propres adresses.");
    }

    // 2. Refus si une commande en cours (pas encore livrée) utilise cette adresse
    if (BD_adresse_utilisee_commande_en_cours($conn, $id)) {
        revenir('msgErreur', "Cette adresse est utilisée par une commande en cours : elle ne pourra être supprimée qu'après la livraison.");
    }

    // 3. On retire l'adresse du carnet du client (et de la base si aucune commande ne l'utilise)
    if (!BD_supprimer_adresse_client($conn, $id, $idClient)) {
        revenir('msgErreur', "L'adresse n'a pas pu être supprimée.");
    }

    revenir('msgSucces', "L'adresse a bien été supprimée.");
?>