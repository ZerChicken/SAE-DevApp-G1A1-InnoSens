<?php
session_start();
require_once('./include/connectBd.php');
require_once('./include/cookies.php');
require_once('./include/connectBd.php');
require_once('./include/interactionBD.php');

function stocker_infos_clients_dans_session($conn, $email){
    $client = BD_recuperer_infos_client($conn, $email);

    $_SESSION["nom"] = $client['nom'];
    $_SESSION["prenom"] = $client['prenom'];
    $_SESSION["email"] = $client['email'];
    $_SESSION["telephone"] = $client['telephone'];
}

if (isset($_POST['Valider'])) {
    $mail = trim($_POST['email']);
    $mdp  = $_POST['mdp'];

    if (!empty($mail) && !empty($mdp)) {
        $connexion_validee = BD_connexion_valide($conn, $mail, $mdp);
        if ($connexion_validee) {
            // Un compte désactivé ne peut plus se connecter
            $client = BD_recuperer_infos_client($conn, $mail);
            if (empty($client['compte_actif'])) {
                header('Location: formConnexion.php?msgErreur=' . urlencode("Votre compte est désactivé. Contactez le service client d'InnoSens."));
                exit();
            }
            session_regenerate_id(true);
            stocker_infos_clients_dans_session($conn, $mail);

            // Cookie de préférence : déposé uniquement si le visiteur a accepté les cookies de préférences (US05)
            if (isset($_POST['SeSouvenir']) && cookieAccepte('preferences')) {
                setcookie("email", $mail, time() + 30*24*3600);    // valide 30j
            } else {
                setcookie("email", "", time() - 3600);
            }
            header('Location: ./client/compte.php');
            exit();
        } else {
            header('Location: formConnexion.php?msgErreur=' . urlencode("Le mot de passe ou l'email est incorrect."));
            exit();
        }
    } else {
        header('Location: formConnexion.php?msgErreur=' . urlencode("Veuillez saisir votre email et votre mot de passe."));
        exit();
    }
} else {
    header('Location: formConnexion.php?msgErreur=' . urlencode("Erreur d'identification... Recommencez"));
    exit();
}
?>
