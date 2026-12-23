<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    $id = (int) (isset($_POST['id_adresse']) ? $_POST['id_adresse'] : 0);

    function revenir($id, $msg){
        $param = $id > 0 ? 'id=' . $id . '&' : '';
        header('Location: formAdresse.php?' . $param . 'msgErreur=' . urlencode($msg));
        exit();
    }

    if (!isset($_POST['Valider'])) {
        revenir($id, "Erreur lors de l'envoi du formulaire.");
    }

    $rue        = trim(isset($_POST['rue']) ? $_POST['rue'] : '');
    $complement = trim(isset($_POST['complement']) ? $_POST['complement'] : '');
    $cp         = trim(isset($_POST['cp']) ? $_POST['cp'] : '');
    $ville      = trim(isset($_POST['ville']) ? $_POST['ville'] : '');
    $pays       = trim(isset($_POST['pays']) ? $_POST['pays'] : '');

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
    $idClient = BD_id_client($conn, $_SESSION['email']);

    if ($id > 0) {
        // Modification : l'adresse doit appartenir au client
        if (!BD_adresse_appartient_au_client($conn, $id, $idClient)) {
            header('Location: mesAdresses.php?msgErreur=' . urlencode("Vous ne pouvez modifier que vos propres adresses."));
            exit();
        }
        BD_modifier_adresse($conn, $id, $rue, $complement, $cp, $ville, $pays);
        $msg = "L'adresse a bien été modifiée.";
    } else {
        // Ajout : l'adresse puis le lien avec le client, tout ou rien
        if (!BD_ajouter_adresse_client($conn, $idClient, $rue, $complement, $cp, $ville, $pays)) {
            revenir($id, "L'adresse n'a pas pu être enregistrée.");
        }
        $msg = "L'adresse a bien été ajoutée.";
    }

    header('Location: mesAdresses.php?msgSucces=' . urlencode($msg));
    exit();
?>