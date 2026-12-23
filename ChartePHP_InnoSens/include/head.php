<?php
// On démarre la session sur toutes les pages, car l'en-tête affiche le nombre d'articles du panier
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Chemin web de la racine du site (ChartePHP_InnoSens), valable avec php -S comme avec XAMPP
$racineDoc = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$racineSite = substr(str_replace('\\', '/', realpath(__DIR__ . '/..')), strlen($racineDoc)) . '/';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InnoSens | Beauté naturelle</title>
    <!-- Polices -->
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500&family=Newsreader:ital,wght@0,400;1,400&display=swap" rel="stylesheet">
    <!-- Lien vers le fichier CSS de Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
	<!-- Lien vers le fichier CSS d'InnoSens -->
	<link rel="stylesheet" href="<?= $racineSite ?>css/style.css">
    <!-- lien vers le logo d'InnoSens -->
	<link rel="icon" type="image/png" href="<?= $racineSite ?>images/logo.png">
 </head>