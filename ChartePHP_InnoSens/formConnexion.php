<?php
    require_once(__DIR__ . '/include/head.php');
    require_once(__DIR__ . '/include/header.php');
?>
<main class="flex-grow-1 bg-light py-5">
    <div class="container">                                 <!-- largeur max + marges -->
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card p-4 rounded-0">            <!-- la carte CSS -->
                    <form method="post" action="traitConnexion.php">
                        <h1 class="h3 text-center mb-4">Connexion</h1>
                        <div class="mb-3">                  <!-- Champ email -->
                            <label for="email" class="form-label">Adresse e-mail</label>
                            <input type="email" class="form-control" id="email" name="email" required
                                value="<?php if (isset($_COOKIE['email'])) { echo htmlentities($_COOKIE['email']); } ?>">
                        </div>
                        <div class="mb-3">                  <!-- Champ mdp -->
                            <label for="mdp" class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" id="mdp" name="mdp" required>
                        </div>
                        <div class="form-check mb-3">       <!-- Champ se souvenir -->
                            <input type="checkbox" class="form-check-input" id="seSouvenir" name="SeSouvenir">
                            <label class="form-check-label" for="seSouvenir">Se souvenir de moi</label>
                        </div>
                        <button type="submit" name="Valider" class="btn btn-primary w-100 rounded-0">Se connecter</button>
                    </form>
                    <p class="text-center mt-3 mb-0">Pas encore de compte ? <a href="formInscription.php">Créer un compte</a></p>
                    <?php
                        if (isset($_GET['msgErreur'])) {    // traitement id incorrects
                            echo '<div class="alert alert-danger mt-3 mb-0">' . htmlentities($_GET['msgErreur']) . "</div>";
                        }
                    ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/include/footer.php'); ?>