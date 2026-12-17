<?php
// Enregistre un avis et ses photos : US31-déposer un avis
require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/connectBd.php');

// Les limites des photos
$nbPhotosMax = 3;
$tailleMax = 2 * 1024 * 1024;   // 2 Mo
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

$idCommande = (int) ($_POST['id_commande'] ?? 0);

function revenir($idCommande, $msg)
{
    header('Location: fromAvis.php?commande=' . $idCommande . '&msgErreur=' . urlencode($msg));
    exit();
}

// Si l'envoi est trop lourd, PHP vide le formulaire : on ne connaît plus la commande
if (!isset($_POST['Valider'])) {
    header('Location: historiqueCommandes.php?msgErreur=' . urlencode("L'avis n'a pas pu être envoyé. Vérifiez la taille de vos photos."));
    exit();
}

$idProduit = (int) ($_POST['produit'] ?? 0);
$note = $_POST['note'] ?? '';
$titre = trim($_POST['titre'] ?? '');
$commentaire = trim(str_replace("\r\n", "\n", $_POST['commentaire'] ?? ''));

// On garde la saisie pour la remettre dans le formulaire en cas d'erreur
$_SESSION['saisieAvis'] = ['produit' => $idProduit, 'note' => $note, 'titre' => $titre, 'commentaire' => $commentaire];

// Vérification des champs
if ($idProduit <= 0)                { revenir($idCommande, "Veuillez choisir un produit."); }
if (!preg_match("#^[0-4]$#D", $note)) { revenir($idCommande, "La note doit être un nombre entier de 0 à 4."); }
if (mb_strlen($titre) > 100)        { revenir($idCommande, "Le titre doit contenir au maximum 100 caractères."); }
if ($commentaire === '')            { revenir($idCommande, "Le commentaire est obligatoire."); }
if (mb_strlen($commentaire) > 1000) { revenir($idCommande, "Le commentaire doit contenir au maximum 1000 caractères."); }

// Vérification des photos, avant d'enregistrer quoi que ce soit
$photos = [];
foreach ($_FILES['photos']['error'] ?? [] as $i => $erreur) {
    if ($erreur === UPLOAD_ERR_NO_FILE) {
        continue;   // aucune photo choisie
    }
    if ($erreur === UPLOAD_ERR_INI_SIZE || $_FILES['photos']['size'][$i] > $tailleMax) {
        revenir($idCommande, "Chaque photo doit faire 2 Mo au maximum.");
    }
    if ($erreur !== UPLOAD_ERR_OK) {
        revenir($idCommande, "Une photo n'a pas pu être envoyée.");
    }
    // On lit le vrai type de l'image : le nom du fichier peut mentir
    $infos = getimagesize($_FILES['photos']['tmp_name'][$i]);
    if (!$infos || !isset($extensions[$infos['mime']])) {
        revenir($idCommande, "Les photos doivent être au format jpg, png ou webp.");
    }
    $photos[] = ['tmp' => $_FILES['photos']['tmp_name'][$i], 'extension' => $extensions[$infos['mime']]];
}
if (count($photos) > $nbPhotosMax) {
    revenir($idCommande, "Vous pouvez envoyer $nbPhotosMax photos au maximum.");
}

// Identifiant du client connecté
$req = $conn->prepare("SELECT id_client FROM Client WHERE email = :email");
$req->execute(['email' => $_SESSION['email']]);
$idClient = $req->fetchColumn();

$dossier = __DIR__ . '/../images/avis/';
$fichiers = [];

try {
    // L'avis et ses photos : tout ou rien
    $conn->beginTransaction();

    // Le trigger trg_verif_avis refuse l'avis si la commande n'est pas livrée
    $req = $conn->prepare("INSERT INTO Avis (titre, description, note, id_client, id_type_produit, id_commande)
                           VALUES (:titre, :description, :note, :client, :produit, :commande)");
    $req->execute([
        'titre'       => $titre === '' ? null : $titre,
        'description' => $commentaire,
        'note'        => (int) $note,
        'client'      => $idClient,
        'produit'     => $idProduit,
        'commande'    => $idCommande
    ]);
    $idAvis = $conn->lastInsertId();

    if ($photos && !is_dir($dossier)) {
        mkdir($dossier, 0755, true);
    }
    $req = $conn->prepare("INSERT INTO Photos (chemin_photo, alt_photo, id_avis) VALUES (:chemin, :alt, :avis)");
    foreach ($photos as $i => $photo) {
        // On choisit nous-mêmes le nom du fichier
        $nom = 'avis_' . $idAvis . '_' . ($i + 1) . '.' . $photo['extension'];
        if (!move_uploaded_file($photo['tmp'], $dossier . $nom)) {
            throw new Exception("Une photo n'a pas pu être enregistrée.");
        }
        $fichiers[] = $dossier . $nom;
        $req->execute(['chemin' => 'images/avis/' . $nom, 'alt' => "Photo déposée par un client", 'avis' => $idAvis]);
    }
    $conn->commit();
} catch (Exception $e) {
    // On annule l'avis et on supprime les photos déjà copiées
    $conn->rollBack();
    foreach ($fichiers as $fichier) {
        unlink($fichier);
    }

    $msg = "Votre avis n'a pas pu être enregistré.";
    if ($e instanceof PDOException && $e->getCode() == '45000') {
        $msg = "Vous pouvez donner un avis seulement sur un produit d'une de vos commandes livrées.";
    } elseif ($e instanceof PDOException && $e->getCode() == '23000') {
        $msg = "Vous avez déjà donné votre avis sur ce produit pour cette commande.";
    }
    revenir($idCommande, $msg);
}

unset($_SESSION['saisieAvis']);
$_SESSION['msgAvis'] = "Merci, votre avis a bien été publié.";
header('Location: ../visiteur/ficheProduit.php?id=' . $idProduit . '#avis');
exit();
