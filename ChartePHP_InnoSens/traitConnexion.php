<?php
session_start();
    require_once('./connectBd.php');


    if (isset($_POST['Valider'])) {
        $mail = trim($_POST['email']);
        $mdp  = $_POST['mdp'];

        if (!empty($mail) && !empty($mdp)) {
            $req = $conn->prepare('SELECT email, mdp_hashe FROM Client WHERE email = :email');
            $req->execute([':email' => $mail]);
            $client = $req->fetch();
            if (!empty($client['email']) && password_verify($mdp, $client['mdp_hashe'])) {
                $_SESSION['email'] = $mail;
                if (isset($_POST['SeSouvenir'])) {
                    setcookie("email", $mail, time() + 30*24*3600);    // valide 30j
                } else {
                    setcookie("email", "", time() - 3600);
                }
                header('Location: ./visiteur/accueil.php');
                exit();
            } else {
                header('Location: formConnexion.php?msgErreur=' . urlencode("Mauvais identifiants, veuillez recommencer."));
                exit();
            }
        } else {
            header('Location: formConnexion.php?msgErreur=' . urlencode("Mauvais identifiants, veuillez recommencer."));
            exit();
        }
    } else {
        header('Location: formConnexion.php?msgErreur=' . urlencode("Erreur d'identification... Recommencez"));
        exit();
    }
?>