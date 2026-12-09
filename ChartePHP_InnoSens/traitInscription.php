<?php
session_start();
    require_once('./include/connectBd.php');


    if (isset($_POST['Valider'])) {
        $nom  = $_POST['nom'];
        $prenom  = $_POST['prenom'];
        $mail = trim($_POST['email']);
        $mdp  = $_POST['mdp'];
        $tel  = $_POST['tel'];
        $rue = $_POST['rue'];
        $complement = $_POST['complement'];
        $code_postal = $_POST['cp'];
        $ville = $_POST['ville'];
        $pays = $_POST['pays'];

        if (!empty($nom) && !empty($prenom) && !empty($mail) && !empty($mdp) && !empty($rue) && !empty($code_postal) && !empty($ville) && !empty($pays)) {
            $reqMail = $conn->prepare('SELECT email FROM Client WHERE email = :email');
            $reqMail->execute([':email' => $mail]);
            $res = $reqMail->fetch();
            if (!empty($res['email'])) {
                header('Location: formInscription.php?msgErreur=' . urlencode("L'Email : \"".$mail."\" est déjà utilisé par un compte ; veuillez vous connecter."));
                exit();
            } else {

                // pour que les données soient commitées uniquement en cas de réussite COMPLETE
                $conn -> beginTransaction();

                // --- ENREGISTREMENT DU CLIENT DANS Client DANS LA BASE ---
                $reqClient = $conn->prepare('INSERT INTO Client (id_client, nom, prenom, email, mdp_hashe, telephone) 
                                         VALUES (:id_client, :nom, :prenom, :email, :mdp_hashe, :telephone)');
                $reqClient->execute([
                    ':id_client' => $conn->lastInsertId(),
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
                
                header('Location: formConnexion.php?msgSucces=' . urlencode("Inscription réussie ! Veuillez vous connecter."));
                exit();
            }

        } else {
            header('Location: formInscription.php?msgErreur=' . urlencode("Tous les champs ne sont pas remplis..."));
            exit();
        }
    } else {
        header('Location: formInscription.php?msgErreur=' . urlencode("Erreur d'identification... Recommencez"));
        exit();
    }
?>