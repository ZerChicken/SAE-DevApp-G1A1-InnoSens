<?php
session_start();

    if (isset($_POST['Valider'])) {
        $mail = trim($_POST['email']);
        $mdp  = $_POST['mdp'];

        if (empty($mail) || empty($mdp) || $mail != "test@innosens.fr" || $mdp != "Test1234") {
            header('Location: formConnexion.php?msgErreur=' . urlencode("Mauvais identifiants, veuillez recommencer."));
            exit();
        } else {
            $_SESSION['email'] = $mail;
            if (isset($_POST['SeSouvenir'])) {
                setcookie("email", $mail, time() + 30*24*3600);    // valide 30j
            } else {
                setcookie("email", "", time() - 3600);
            }
            header('Location: ./visiteur/accueil.php');
            exit();
        }
    } else {
        header('Location: formConnexion.php?msgErreur=' . urlencode("Erreur d'identification... Recommencez"));
        exit();
    }
?>