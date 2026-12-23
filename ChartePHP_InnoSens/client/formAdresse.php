<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    $id = 0;
    $adresse = ['rue' => '', 'complement' => '', 'code_postal' => '', 'ville' => '', 'pays' => 'France'];

    // Si un id est passé : mode modification, on vérifie que l'adresse appartient au client
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $adresse = BD_adresse_client($conn, $id, $_SESSION['email']);
        if (!$adresse) {
            header('Location: mesAdresses.php?msgErreur=' . urlencode("Adresse introuvable."));
            exit();
        }
    }

    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
?>
<main class="flex-grow-1 bg-light py-5">
    <div class="carte-connexion">
        <h1 class="h3 text-center mb-4"><?= $id > 0 ? 'Modifier une adresse' : 'Ajouter une adresse' ?></h1>
        <?php if (isset($_GET['msgErreur'])) { echo '<div class="alert alert-danger">' . htmlentities($_GET['msgErreur']) . '</div>'; } ?>
        <form method="post" action="traitAdresse.php">
            <input type="hidden" name="id_adresse" value="<?= $id ?>">
            <div class="mb-3">
                <label for="rue" class="form-label">Rue</label><span class="etoilerouge">*</span>
                <input type="text" class="form-control" id="rue" name="rue" value="<?= htmlentities($adresse['rue']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="complement" class="form-label">Complément</label>
                <input type="text" class="form-control" id="complement" name="complement" value="<?= htmlentities(isset($adresse['complement']) ? $adresse['complement'] : '') ?>">
            </div>
            <div class="mb-3">
                <label for="cp" class="form-label">Code postal</label><span class="etoilerouge">*</span>
                <input type="text" class="form-control" id="cp" name="cp" value="<?= htmlentities($adresse['code_postal']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="ville" class="form-label">Ville</label><span class="etoilerouge">*</span>
                <input type="text" class="form-control" id="ville" name="ville" value="<?= htmlentities($adresse['ville']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="pays" class="form-label">Pays</label><span class="etoilerouge">*</span>
                <input type="text" class="form-control" id="pays" name="pays" value="<?= htmlentities($adresse['pays']) ?>" required>
            </div>
            <button type="submit" name="Valider" class="btn btn-primary w-100 rounded-0">Enregistrer</button>
        </form>
        <a href="mesAdresses.php" class="d-block text-center mt-3">Retour à mes adresses</a>
    </div>
</main>
<?php require_once(__DIR__ . '/../include/footer.php'); ?>