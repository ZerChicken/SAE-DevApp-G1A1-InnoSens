<?php
session_start();
require_once('./include/connectBd.php');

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
            stocker_infos_clients_dans_session($conn, $mail);
            if (isset($_POST['SeSouvenir'])) {
                setcookie("email", $mail, time() + 30*24*3600);    // valide 30j
            } else {
                setcookie("email", "", time() - 3600);
            }
            header('Location: ./client/compte.php');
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