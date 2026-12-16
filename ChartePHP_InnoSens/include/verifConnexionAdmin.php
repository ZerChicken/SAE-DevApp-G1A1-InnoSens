<?php
    session_start();
    if (empty($_SESSION['id_admin'])) {
        header('Location: ../formConnexionAdmin.php?msgErreur=' . urlencode("Veuillez vous connecter."));
        exit();
    }
?>