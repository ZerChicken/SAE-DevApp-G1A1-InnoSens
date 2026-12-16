<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');

    function revenir($type, $msg){
        header('Location: mesInformations.php?' . $type . '=' . urlencode($msg));
        exit();
    }

    if (!isset($_POST['Valider'])) {
        revenir('msgErreur', "Erreur lors de l'envoi du formulaire.");
    }

    $nom    = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $mail   = trim($_POST['email']);
    $tel    = trim($_POST['tel']);

    if (empty($nom) || empty($prenom) || empty($mail)) {
        revenir('msgErreur', "Veuillez saisir le nom, le prénom et l'e-mail.");
    }

    // Mêmes règles de validation qu'à l'inscription
    $regexemail = "#^[a-z0-9._+-]{1,}@[a-z0-9.-]{1,}\.[a-z0-9]{1,}$#i";
    if (!preg_match("#^[a-z ]{1,50}$#iu", $nom))    { revenir('msgErreur', "Le nom doit être composé de 1 à 50 lettres (sans accent)."); }
    if (!preg_match("#^[a-z ]{1,50}$#iu", $prenom)) { revenir('msgErreur', "Le prénom doit être composé de 1 à 50 lettres (sans accent)."); }
    if (!preg_match($regexemail, $mail))            { revenir('msgErreur', "L'e-mail est invalide."); }
    if (strlen($mail) > 100)                        { revenir('msgErreur', "L'e-mail est trop long (100 caractères max)."); }
    if (!empty($tel) && !preg_match("#^[0-9]{10}$#", $tel)) {
        revenir('msgErreur', "Le numéro doit se composer d'uniquement 10 chiffres.");
    }

    // E-mail déjà utilisé par un AUTRE compte ?
    $req = $conn->prepare('SELECT email FROM Client WHERE email = :email AND email <> :actuel');
    $req->execute([':email' => $mail, ':actuel' => $_SESSION['email']]);
    if ($req->fetch()) {
        revenir('msgErreur', "Cet e-mail est déjà utilisé par un autre compte.");
    }

    $req = $conn->prepare('UPDATE Client SET nom = :nom, prenom = :prenom, email = :email, telephone = :tel
                           WHERE email = :actuel');
    $req->execute([
        ':nom'    => $nom,
        ':prenom' => $prenom,
        ':email'  => $mail,
        ':tel'    => empty($tel) ? null : $tel,
        ':actuel' => $_SESSION['email']
    ]);

    // On met la session à jour, sinon le client serait "perdu" s'il a changé d'e-mail
    $_SESSION['nom']       = $nom;
    $_SESSION['prenom']    = $prenom;
    $_SESSION['email']     = $mail;
    $_SESSION['telephone'] = $tel;

    revenir('msgSucces', "Vos informations ont bien été modifiées.");
?>