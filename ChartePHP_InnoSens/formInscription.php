<?php
    require_once('./include/head.php');
    require_once('./include/header.php');
?>
<main class="flex-grow-1 bg-light py-5">
    <div class="container">                                 <!-- largeur max + marges -->
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card p-4 rounded-0">            <!-- la carte CSS -->
                    <form method="post" action="traitInscription.php">
                        <h1 class="h3 text-center mb-4">Inscription</h1>
                        <div class="row mb-3">  <!-- Champ nom, prénom -->
                            <div class="col-md-6">
                                <label for="nom" class="form-label">Nom <p class="etoilerouge">*</p></label>
                                <input type="text" class="form-control" id="nom" name="nom" required>
                            </div>
                            <div class="col-md-6">
                                <label for="prenom" class="form-label">Prénom <p class="etoilerouge">*</p></label>
                                <input type="text" class="form-control" id="prenom" name="prenom" required>
                            </div>
                        </div>
                        <div class="row mb-3">  
                            <div class="col-md-7">  <!-- Champ email -->
                                <label for="email" class="form-label">Adresse e-mail <p class="etoilerouge">*</p></label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>  
                            <div class="col-md-5">  <!-- Champ mdp -->
                                <label for="mdp" class="form-label">Mot de passe <p class="etoilerouge">*</p></label>
                                <input type="password" class="form-control" id="mdp" name="mdp" required>
                            </div>
                        </div>
                        <div class="row mb-3">  <!-- Champ adresse -->
                            <div class="col-md-7">
                                <label class="form-check-label" for="rue">Rue <p class="etoilerouge">*</p></label>
                                <input type="text" class="form-control" id="rue" name="rue" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-check-label" for="complement">Complement</label>
                                <input type="text" class="form-control" id="complement" name="complement">
                            </div>
                        </div>
                        <div class="row mb-3">  <!-- Champ téléphone, code postal, ville, pays -->
                            <div class="col-md-6">
                                <label class="form-check-label" for="tel">Téléphone</label>
                                <input type="text" class="form-control" id="tel" name="tel">
                            </div>
                            <div class="col-md-6">
                                <label class="form-check-label" for="cp">Code Postal <p class="etoilerouge">*</p></label>
                                <input type="text" class="form-control" id="cp" name="cp" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-check-label" for="ville">Ville <p class="etoilerouge">*</p></label>
                                <input type="text" class="form-control" id="ville" name="ville" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-check-label" for="pays">Pays <p class="etoilerouge">*</p></label>
                                <input type="text" class="form-control" id="pays" name="pays" required>
                            </div>

                        </div>
                        <p class="etoilerouge">* Les champs marqué par une * doivent être remplis.</p>
                        <button type="submit" name="Valider" class="btn btn-primary w-100 rounded-0">S'inscrire</button>
                    </form>
                    <p class="text-center mt-3 mb-0">Déjà un compte ? <a href="formConnexion.php">Me connecter</a></p>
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

<?php require_once('./include/footer.php'); ?>