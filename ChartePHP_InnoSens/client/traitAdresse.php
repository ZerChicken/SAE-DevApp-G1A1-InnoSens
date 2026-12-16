<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');

    $id = (int) ($_POST['id_adresse'] ?? 0);

    function revenir($id, $msg){
        $param = $id > 0 ? 'id=' . $id . '&' : '';
        header('Location: formAdresse.php?' . $param . 'msgErreur=' . urlencode($msg));
        exit();
    }

    if (!isset($_POST['Valider'])) {
        revenir($id, "Erreur lors de l'envoi du formulaire.");
    }

    $rue        = trim($_POST['rue']);
    $complement = trim($_POST['complement']);
    $cp         = trim($_POST['cp']);
    $ville      = trim($_POST['ville']);
    $pays       = trim($_POST['pays']);

    if (empty($rue) || empty($cp) || empty($ville) || empty($pays)) {
        revenir($id, "Veuillez saisir tous les champs obligatoires.");
    }

    // Mêmes règles de validation qu'à l'inscription
    if (!preg_match("#^.{1,150}$#u", $rue))       { revenir($id, "La rue doit être composée de 1 à 150 caractères."); }
    if (!empty($complement) && !preg_match("#^.{0,150}$#u", $complement)) {
        revenir($id, "Le complément d'adresse doit contenir au maximum 150 caractères.");
    }
    if (!preg_match("#^[0-9]{1,10}$#", $cp))      { revenir($id, "Le code postal doit se constituer de 1 à 10 chiffres."); }
    if (!preg_match("#^[a-z ]{1,50}$#iu", $ville)) { revenir($id, "La ville doit être composée de 1 à 50 lettres (sans accent) ou espaces."); }
    if (!preg_match("#^[a-z ]{1,50}$#iu", $pays))  { revenir($id, "Le pays doit être composé de 1 à 50 lettres (sans accent)."); }

    // Identifiant du client connecté
    $req = $conn->prepare('SELECT id_client FROM Client WHERE email = :email');
    $req->execute([':email' => $_SESSION['email']]);
    $idClient = $req->fetchColumn();

    $valeurs = [':rue' => $rue, ':complement' => $complement, ':cp' => $cp, ':ville' => $ville, ':pays' => $pays];

    if ($id > 0) {
        // Modification : l'adresse doit appartenir au client
        $req = $conn->prepare('SELECT id_adresse FROM Client_Adresse WHERE id_adresse = :id AND id_client = :client');
        $req->execute([':id' => $id, ':client' => $idClient]);
        if (!$req->fetch()) {
            header('Location: mesAdresses.php?msgErreur=' . urlencode("Vous ne pouvez modifier que vos propres adresses."));
            exit();
        }
        $req = $conn->prepare('UPDATE Adresse SET rue = :rue, complement = :complement, code_postal = :cp, ville = :ville, pays = :pays
                               WHERE id_adresse = :id');
        $req->execute($valeurs + [':id' => $id]);
        $msg = "L'adresse a bien été modifiée.";
    } else {
        // Ajout : l'adresse puis le lien avec le client, tout ou rien
        $conn->beginTransaction();
        $req = $conn->prepare('INSERT INTO Adresse (rue, complement, code_postal, ville, pays)
                               VALUES (:rue, :complement, :cp, :ville, :pays)');
        $req->execute($valeurs);
        $idAdresse = $conn->lastInsertId();
        $req = $conn->prepare('INSERT INTO Client_Adresse (id_client, id_adresse) VALUES (:client, :adresse)');
        $req->execute([':client' => $idClient, ':adresse' => $idAdresse]);
        $conn->commit();
        $msg = "L'adresse a bien été ajoutée.";
    }

    header('Location: mesAdresses.php?msgSucces=' . urlencode($msg));
    exit();
?>