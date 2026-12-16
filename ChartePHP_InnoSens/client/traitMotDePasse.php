<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');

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
    $req = $conn->prepare('SELECT mdp_hashe FROM Client WHERE email = :email');
    $req->execute([':email' => $_SESSION['email']]);
    $client = $req->fetch();
    if (!$client || !password_verify($ancien, $client['mdp_hashe'])) {
        revenir('msgErreurMdp', "Le mot de passe actuel est incorrect.");
    }

    // 2. Politique de mot de passe : 8 caractères, majuscule, minuscule, chiffre, spécial
    if (strlen($nouveau) < 8
        || !preg_match('#[a-z]#', $nouveau)
        || !preg_match('#[A-Z]#', $nouveau)
        || !preg_match('#[0-9]#', $nouveau)
        || !preg_match('#[^a-zA-Z0-9]#', $nouveau)) {
        revenir('msgErreurMdp', "Le nouveau mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.");
    }

    // 3. Les deux saisies doivent être identiques
    if ($nouveau !== $confirm) {
        revenir('msgErreurMdp', "Les deux nouveaux mots de passe ne correspondent pas.");
    }

    // 4. Enregistrement haché
    $req = $conn->prepare('UPDATE Client SET mdp_hashe = :mdp WHERE email = :email');
    $req->execute([
        ':mdp'   => password_hash($nouveau, PASSWORD_DEFAULT),
        ':email' => $_SESSION['email']
    ]);

    revenir('msgSuccesMdp', "Votre mot de passe a bien été modifié.");
?>