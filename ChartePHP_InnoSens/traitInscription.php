<?php
    function revenirFormulaire($msg){
        header('Location: formInscription.php?msgErreur=' . urlencode($msg));
        exit();
    }

    function revenirConnexion($msg){
        header('Location: formConnexion.php?msgSucces=' . urlencode($msg));
        exit();
    }

    session_start();
    require_once('./include/connectBd.php');


    if (!isset($_POST['Valider'])) {
        revenirFormulaire("Erreur d'identification... Recommencez");
    }

    // --- Récupération des valeurs des champs ---
    $nom         = trim($_POST['nom']);
    $prenom      = trim($_POST['prenom']);
    $mail        = trim($_POST['email']);
    $tel         = trim($_POST['tel']);
    $rue         = trim($_POST['rue']);
    $complement  = trim($_POST['complement']);
    $code_postal = trim($_POST['cp']);
    $ville       = trim($_POST['ville']);
    $pays        = trim($_POST['pays']);
    $mdp = $_POST['mdp'];

    if (empty($nom) || empty($prenom) || empty($mail) || empty($mdp) || empty($rue) || empty($code_postal) || empty($ville) || empty($pays)) {
        revenirFormulaire("Veuillez saisir tous les champs obligatoires.");
    }

    // --- Vérification avec regex que les champs sont du bon format ---
    $regexemail = "#^[a-z0-9._+-]{1,}@[a-z0-9.-]{1,}\.[a-z0-9]{1,}$#i";

    if (!preg_match("#^[a-z ]{1,50}$#iu", $nom))      {revenirFormulaire("Le nom doit être composé de 1 à 50 lettres (sans accent) .");}
    if (!preg_match("#^[a-z ]{1,50}$#iu", $prenom))   {revenirFormulaire("Le prenom doit être composé de 1 à 50 lettres (sans accent) .");}
    if (!preg_match($regexemail, $mail))              {revenirFormulaire("L'email est invalide.");}
        if (!preg_match("#^.{1,100}$#iu", $mail))     {revenirFormulaire("L'email est trop long (100 caractères max.");}
    if (!preg_match("#^.{1,150}$#iu", $rue))          {revenirFormulaire("La rue doit être composée de 1 à 150 caractères.");}
    if (!preg_match("#^[0-9]{1,10}$#", $code_postal)) {revenirFormulaire("Le code postal doit se constituer de 1 à 10 chiffres.");}
    if (!preg_match("#^[a-z ]{1,50}$#iu", $ville))    {revenirFormulaire("La ville doit être composée de 1 à 50 lettres (sans accent) ou espaces.");}
    if (!preg_match("#^[a-z ]{1,50}$#iu", $pays))     {revenirFormulaire("Le pays doit être composé de 1 à 50 lettres (sans accent) .");}
    
    if (!empty($tel)){
        if (!preg_match("#^[0-9]{10}$#", $tel))       {revenirFormulaire("Le numéro doit se composer d'uniquement 10 chiffres.");}
    }   
    if (!empty($complement)){
        if (!preg_match("#^.{0,150}$#iu", $complement)){revenirFormulaire("Le complément d'adresse doit contenir au maximum 150 caractères.");}
    }

    // --- Vérification que l'email n'est pas déjà utilisé par un autre compte (unicité de email dans Client)
    $reqMail = $conn->prepare('SELECT email FROM Client WHERE email = :email');
    $reqMail->execute([':email' => $mail]);
    $res = $reqMail->fetch();

    if (!empty($res['email'])) {
        revenirFormulaire("L'Email : \"".$mail."\" est déjà utilisé par un compte ; veuillez vous connecter.");
    }

    // pour que les données soient commitées uniquement en cas de réussite COMPLETE
    $conn -> beginTransaction();

    // --- ENREGISTREMENT DU CLIENT DANS Client DANS LA BASE ---
    $reqClient = $conn->prepare('INSERT INTO Client (nom, prenom, email, mdp_hashe, telephone) 
                             VALUES (:nom, :prenom, :email, :mdp_hashe, :telephone)');
    $reqClient->execute([
        ':nom' => $nom,
        ':prenom' => $prenom,
        ':email' => $mail,
        ':mdp_hashe' => password_hash($mdp, PASSWORD_DEFAULT),
        ':telephone' => $tel,
    ]);
    $idClient = $conn->lastInsertId();

    // --- ENREGISTREMENT DE L'ADRESSE DU CLIENT DANS Adresse ---
    $reqAdr = $conn->prepare('INSERT INTO Adresse (rue, complement, code_postal, ville, pays) 
                              VALUES (:rue, :complement, :code_postal, :ville, :pays)');
    $reqAdr->execute([
        ':rue' => $rue,
        ':complement' => $complement,
        ':code_postal' => $code_postal,
        ':ville' => $ville,
        ':pays' => $pays
    ]);
    $idAdr = $conn->lastInsertId();

    // --- ON RELIE LE CLIENT ET SON ADRESSE DANS Client_Adresse ---
    $reqClientAdr = $conn->prepare('INSERT INTO Client_Adresse (id_client, id_adresse) 
                                    VALUES (:id_client, :id_adresse)');
    $reqClientAdr->execute([
        ':id_client' => $idClient,
        ':id_adresse' => $idAdr
    ]);

    // là c'est bon, tout s'est déroulé sans erreur alors commit
    $conn->commit();
    revenirConnexion("Inscription réussie ! Veuillez vous connecter.");
?>