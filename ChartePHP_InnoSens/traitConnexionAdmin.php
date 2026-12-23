<?php
session_start();
require_once('./include/connectBd.php');
require_once('./include/interactionBD.php');

if (isset($_POST['Valider'])) {
    $mail = trim($_POST['email']);
    $mdp  = $_POST['mdp'];

    if (!empty($mail) && !empty($mdp)) {
        $admin = BD_admin_par_email($conn, $mail);
        if (!empty($admin['id_admin']) && password_verify($mdp, $admin['mdp_hashe'])) {
            session_regenerate_id(true);
            $_SESSION['id_admin'] = $admin['id_admin'];
            $_SESSION['nom'] = $admin['nom'];
            $_SESSION['prenom'] = $admin['prenom'];
            header('Location: ./Administrateur/tableauBordAdmin.php');
            exit();
        } else {
            header('Location: formConnexionAdmin.php?msgErreur=' . urlencode("Le mot de passe ou l'email est incorrect."));
            exit();
        }
    } else {
        header('Location: formConnexionAdmin.php?msgErreur=' . urlencode("Veuillez saisir votre email et votre mot de passe."));
        exit();
    }
} else {
    header('Location: formConnexionAdmin.php?msgErreur=' . urlencode("Erreur d'identification... Recommencez"));
    exit();
}
?>