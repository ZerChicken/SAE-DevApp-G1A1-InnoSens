<?php
session_start();
if (empty($_SESSION['email'])) {
    header('location: ../formConnexion.php?msgErreur=' . urlencode("Veuillez vous connecter."));
    exit();
}
?>