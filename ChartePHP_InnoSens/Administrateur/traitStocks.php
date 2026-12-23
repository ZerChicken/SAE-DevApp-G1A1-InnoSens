<?php
    require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    function revenir($type, $msg){
        header('Location: gestionSttocks.php?' . $type . '=' . urlencode($msg));
        exit();
    }

    if (!isset($_POST['Valider'])) {
        revenir('msgErreur', "Erreur lors de l'envoi du formulaire.");
    }

    $id       = (int) $_POST['id_article'];
    $quantite = trim($_POST['quantite']);
    $seuil    = trim($_POST['seuil']);

    // Uniquement des nombres entiers supérieurs ou égaux à 0
    if (!preg_match('#^[0-9]{1,9}$#', $quantite) || !preg_match('#^[0-9]{1,9}$#', $seuil)) {
        revenir('msgErreur', "Le stock et le stock minimum doivent être des nombres entiers supérieurs ou égaux à 0.");
    }

    // La variante doit exister
    $req = $conn->prepare('SELECT nom_variante FROM Variante_Produit WHERE id_article = :id');
    $req->execute([':id' => $id]);
    $variante = $req->fetch();
    if (!$variante) {
        revenir('msgErreur', "Variante introuvable.");
    }

    $req = $conn->prepare('UPDATE Variante_Produit SET quantite = :quantite, seuil_alerte_stock = :seuil WHERE id_article = :id');
    $req->execute([
        ':quantite' => (int) $quantite,
        ':seuil'    => (int) $seuil,
        ':id'       => $id
    ]);

    // On enregistre l'action dans le journal
    $element = 'stock de la variante ' . $variante['nom_variante'] . ' (article n°' . $id . ') : quantité ' . (int) $quantite . ', stock minimum ' . (int) $seuil;
    BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', $element);

    revenir('msgSucces', "Le stock de la variante " . $variante['nom_variante'] . " a bien été mis à jour.");
?>
