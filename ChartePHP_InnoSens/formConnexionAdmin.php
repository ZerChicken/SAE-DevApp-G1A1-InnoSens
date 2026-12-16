<?php
    require_once(__DIR__ . '/include/head.php');
    require_once(__DIR__ . '/include/header.php');
?>
<main class="flex-grow-1 bg-light py-5">
    <div class="carte-connexion">                        <!-- la carte CSS -->
        <form method="post" action="traitConnexionAdmin.php">
            <h1 class="h3 text-center mb-4">Connexion Administrateur</h1>
            <div class="mb-3">                          <!-- Champ email -->
                <label for="email" class="form-label">Adresse e-mail</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">                          <!-- Champ mdp -->
                <label for="mdp" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="mdp" name="mdp" required>
            </div>
            <button type="submit" name="Valider" class="btn btn-primary w-100 rounded-0">Se connecter</button>
        </form>
        <?php
            if (isset($_GET['msgErreur'])) {            // traitement id incorrects
                echo '<div class="alert alert-danger mt-3 mb-0">' . htmlentities($_GET['msgErreur']) . "</div>";
            }
        ?>
    </div>
</main>

<?php require_once(__DIR__ . '/include/footer.php'); ?>