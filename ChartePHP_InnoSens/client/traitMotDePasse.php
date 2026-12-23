<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    function revenir($type, $msg){
        header('Location: mesInformations.php?' . $type . '=' . urlencode($msg));
        exit();
    }

    if (!isset($_POST['Valider'])) {
        revenir('msgErreurMdp', "Erreur lors de l'envoi du formulaire.");
    }

    $ancien  = $_POST['ancienMdp'];
    $nouveau = $_POST['nouveauMdp'];
    $confirm = $_POST['confirmMdp'];

    if (empty($ancien) || empty($nouveau) || empty($confirm)) {
        revenir('msgErreurMdp', "Veuillez remplir les trois champs.");
    }

    // 1. Vérification de l'ancien mot de passe
    $mdpHashe = BD_mdp_hashe_client($conn, $_SESSION['email']);
    if ($mdpHashe === false || !password_verify($ancien, $mdpHashe)) {
        revenir('msgErreurMdp', "Le mot de passe actuel est incorrect.");
    }

    // 2. Politique de mot de passe (backlog US04) : majuscule, minuscule, chiffre et caractère spécial
    if (!preg_match('#[a-z]#', $nouveau)
        || !preg_match('#[A-Z]#', $nouveau)
        || !preg_match('#[0-9]#', $nouveau)
        || !preg_match('#[^a-zA-Z0-9]#', $nouveau)) {
        revenir('msgErreurMdp', "Le nouveau mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un caractère spécial.");
    }

    // 3. Les deux saisies doivent être identiques
    if ($nouveau !== $confirm) {
        revenir('msgErreurMdp', "Les deux nouveaux mots de passe ne correspondent pas.");
    }

    // 4. Enregistrement haché
    BD_maj_mdp_client($conn, $_SESSION['email'], $nouveau);

    revenir('msgSuccesMdp', "Votre mot de passe a bien été modifié.");
?>