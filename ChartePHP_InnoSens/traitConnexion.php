<?php
session_start();
require_once('./include/connectBd.php');
require_once('./include/cookies.php');

function stocker_infos_clients_dans_session($conn, $email){
    $stmt = $conn->prepare("SELECT * FROM Client WHERE email = ?");
    $stmt -> execute([$email]);
    $res = $stmt->fetch();

    $_SESSION["nom"] = $res['nom'];
    $_SESSION["prenom"] = $res['prenom'];
    $_SESSION["email"] = $res['email'];
    $_SESSION["telephone"] = $res['telephone'];
}

if (isset($_POST['Valider'])) {
    $mail = trim($_POST['email']);
    $mdp  = $_POST['mdp'];

    if (!empty($mail) && !empty($mdp)) {
        $req = $conn->prepare('SELECT email, mdp_hashe FROM Client WHERE email = :email');
        $req->execute([':email' => $mail]);
        $client = $req->fetch();
        if (!empty($client['email']) && password_verify($mdp, $client['mdp_hashe'])) {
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