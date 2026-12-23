<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    // On relit les infos en base pour afficher les valeurs à jour
    $client = BD_recuperer_infos_client($conn, $_SESSION['email']);

    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
?>
<main class="flex-grow-1 bg-light py-5">
    <div class="carte-connexion mb-4">
        <h1 class="h3 text-center mb-4">Mes informations</h1>
        <?php
            if (isset($_GET['msgSucces'])) { echo '<div class="alert alert-success">' . htmlentities($_GET['msgSucces']) . '</div>'; }
            if (isset($_GET['msgErreur'])) { echo '<div class="alert alert-danger">' . htmlentities($_GET['msgErreur']) . '</div>'; }
        ?>
        <form method="post" action="traitMesInformations.php">
            <div class="mb-3">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlentities($client['nom']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="prenom" class="form-label">Prénom</label>
                <input type="text" class="form-control" id="prenom" name="prenom" value="<?= htmlentities($client['prenom']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Adresse e-mail</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= htmlentities($client['email']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="tel" class="form-label">Téléphone</label>
                <input type="text" class="form-control" id="tel" name="tel" value="<?= htmlentities(isset($client['telephone']) ? $client['telephone'] : '') ?>">
            </div>
            <button type="submit" name="Valider" class="btn btn-primary w-100 rounded-0">Enregistrer</button>
        </form>
    </div>

    <div class="carte-connexion">
        <h2 class="h3 text-center mb-4">Sécurité</h2>
        <?php
            if (isset($_GET['msgSuccesMdp'])) { echo '<div class="alert alert-success">' . htmlentities($_GET['msgSuccesMdp']) . '</div>'; }
            if (isset($_GET['msgErreurMdp'])) { echo '<div class="alert alert-danger">' . htmlentities($_GET['msgErreurMdp']) . '</div>'; }
        ?>
        <form method="post" action="traitMotDePasse.php">
            <div class="mb-3">
                <label for="ancienMdp" class="form-label">Mot de passe actuel</label>
                <input type="password" class="form-control" id="ancienMdp" name="ancienMdp" required>
            </div>
            <div class="mb-3">
                <label for="nouveauMdp" class="form-label">Nouveau mot de passe</label>
                <input type="password" class="form-control" id="nouveauMdp" name="nouveauMdp" required>
                <small class="text-muted">Avec au moins une majuscule, une minuscule, un chiffre et un caractère spécial.</small>
            </div>
            <div class="mb-3">
                <label for="confirmMdp" class="form-label">Confirmer le nouveau mot de passe</label>
                <input type="password" class="form-control" id="confirmMdp" name="confirmMdp" required>
            </div>
            <button type="submit" name="Valider" class="btn btn-primary w-100 rounded-0">Changer le mot de passe</button>
        </form>
    </div>
</main>
<?php require_once(__DIR__ . '/../include/footer.php'); ?>