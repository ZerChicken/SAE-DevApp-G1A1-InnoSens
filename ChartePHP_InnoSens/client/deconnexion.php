<?php 

session_start();

setcookie("email", "", time() - 3600);

$_SESSION = [];
session_destroy();
header('Location: ../visiteur/accueil.php');
?>