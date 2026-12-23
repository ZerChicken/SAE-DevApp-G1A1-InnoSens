<?php
// Fonctions pour envoyer et supprimer les fichiers des photos de produits

/**
 * Vérifie une photo envoyée par un formulaire
 * Renvoie un message d'erreur, ou '' si la photo est correcte
 * @author Malan
 */
function verifier_photo($fichier) {
    $tailleMax = 2 * 1024 * 1024; // 2 Mo

    if ($fichier['error'] == UPLOAD_ERR_NO_FILE) {
        return 'Choisissez une photo.';
    }
    if ($fichier['error'] == UPLOAD_ERR_INI_SIZE || $fichier['size'] > $tailleMax) {
        return 'La photo doit faire 2 Mo au maximum.';
    }
    if ($fichier['error'] != UPLOAD_ERR_OK) {
        return "La photo n'a pas pu être envoyée.";
    }
    if (extension_photo($fichier) == '') {
        return 'La photo doit être au format jpg, png ou webp.';
    }
    return '';
}

/**
 * Renvoie l'extension de la photo, ou '' si ce n'est pas une image acceptée
 * On lit le contenu du fichier, car son nom peut mentir (exemple : un fichier php renommé en .jpg)
 * @author Malan
 */
function extension_photo($fichier) {
    // Le @ évite un avertissement si le fichier n'est pas une image
    $infos = @getimagesize($fichier['tmp_name']);
    if (!$infos) {
        return '';
    }
    if ($infos['mime'] == 'image/jpeg') {
        return 'jpg';
    }
    if ($infos['mime'] == 'image/png') {
        return 'png';
    }
    if ($infos['mime'] == 'image/webp') {
        return 'webp';
    }
    return '';
}

/**
 * Range la photo dans images/produits et renvoie son chemin, ou '' si ça n'a pas marché
 * On choisit nous-mêmes le nom du fichier : celui de l'utilisateur n'est jamais utilisé
 * @author Malan
 */
function enregistrer_photo($fichier, $idArticle) {
    $dossier = 'images/produits/';
    if (!is_dir(__DIR__ . '/../' . $dossier)) {
        mkdir(__DIR__ . '/../' . $dossier);
    }

    // uniqid() donne un nom différent à chaque photo
    $chemin = $dossier . 'variante' . $idArticle . '_' . uniqid() . '.' . extension_photo($fichier);
    if (move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../' . $chemin)) {
        return $chemin;
    }
    return '';
}

/**
 * Supprime le fichier d'une photo envoyée par un administrateur
 * Les images de départ du site, dans les autres dossiers, ne sont jamais supprimées
 * @author Malan
 */
function supprimer_fichier_photo($chemin) {
    $fichier = __DIR__ . '/../' . $chemin;
    if (str_starts_with($chemin, 'images/produits/') && is_file($fichier)) {
        unlink($fichier);
    }
}
?>
