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
    require_once('./include/interactionBD.php');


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
    
    $emaildispo = BD_email_pour_compte_client_disponible($conn, $mail);
    if (!$emaildispo) {
        revenirFormulaire("L'Email : \"".htmlentities($mail)."\" est déjà utilisé par un compte ; veuillez vous connecter.");
    }

    $reussite = BD_enregistrement_client($conn, $nom, $prenom, $mail, $mdp, $tel,$rue, $complement, $code_postal, $ville, $pays);
    
    if ($reussite){
        revenirConnexion("Inscription réussie ! Veuillez vous connecter.");
    } else {
        revenirFormulaire("Erreur inconnue lors de l'inscription ; veuillez réessayer ou contacter notre support client.");
    }
?>