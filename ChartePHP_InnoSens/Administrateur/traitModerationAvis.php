<?php
    // Traitement de la modération des avis : US41
    require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    // Même limite que le formulaire de moderationAvis.php
    $longueurMaxReponse = 500;

    function revenir($type, $msg){
        header('Location: moderationAvis.php?' . $type . '=' . urlencode($msg));
        exit();
    }

    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $idAvis = (int) (isset($_POST['id_avis']) ? $_POST['id_avis'] : 0);

    if (!in_array($action, ['masquer', 'afficher', 'supprimer', 'repondre'], true)) {
        revenir('msgErreur', "Erreur lors de l'envoi du formulaire.");
    }

    // L'avis doit exister
    $avis = BD_avis_par_id($conn, $idAvis);
    if (!$avis) {
        revenir('msgErreur', "Avis introuvable.");
    }
    $element = 'avis n°' . $idAvis . ' sur ' . $avis['nom_produit'];

    if ($action === 'masquer' || $action === 'afficher') {
        // Masquer est réversible : l'avis reste en base mais n'est plus affiché ni compté dans la note moyenne
        $masquer = ($action === 'masquer');
        BD_masquer_avis($conn, $idAvis, $masquer);
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', ($masquer ? 'masquage de l\'' : 'réaffichage de l\'') . $element);
        revenir('msgSucces', $masquer ? "L'avis n°$idAvis a été masqué." : "L'avis n°$idAvis est de nouveau visible.");
    }

    if ($action === 'supprimer') {
        // Suppression définitive : les photos de l'avis d'abord, puis l'avis
        $chemins = BD_supprimer_avis($conn, $idAvis);
        if ($chemins === false) {
            revenir('msgErreur', "L'avis n'a pas pu être supprimé.");
        }
        // On efface aussi les fichiers des photos déposées par le client
        foreach ($chemins as $chemin) {
            $fichier = __DIR__ . '/../' . $chemin;
            if (strpos($chemin, 'images/avis/') === 0 && is_file($fichier)) {
                unlink($fichier);
            }
        }
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Suppression', $element);
        revenir('msgSucces', "L'avis n°$idAvis a été supprimé.");
    }

    // Réponse de la boutique
    $reponse = trim(str_replace("\r\n", "\n", (isset($_POST['reponse']) ? $_POST['reponse'] : '')));
    if ($reponse === '') {
        revenir('msgErreur', "La réponse ne peut pas être vide.");
    }
    if (mb_strlen($reponse) > $longueurMaxReponse) {
        revenir('msgErreur', "La réponse doit contenir au maximum $longueurMaxReponse caractères.");
    }
    // Une seule réponse par avis
    if (!BD_repondre_avis($conn, $idAvis, $reponse, $_SESSION['id_admin'])) {
        revenir('msgErreur', "L'avis n°$idAvis a déjà une réponse de la boutique.");
    }
    BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Création', 'réponse à l\'' . $element);
    revenir('msgSucces', "La réponse à l'avis n°$idAvis a été publiée.");
?>
