<?php
    require_once(__DIR__ . '/../include/verifConnexion.php');
    require_once(__DIR__ . '/../include/connectBd.php');

    // Uniquement les adresses du client connecté (jointure avec Client_Adresse)
    $req = $conn->prepare('SELECT a.id_adresse, a.rue, a.complement, a.code_postal, a.ville, a.pays
                           FROM Adresse a
                           JOIN Client_Adresse ca ON ca.id_adresse = a.id_adresse
                           JOIN Client c ON c.id_client = ca.id_client
                           WHERE c.email = :email');
    $req->execute([':email' => $_SESSION['email']]);
    $adresses = $req->fetchAll();

    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
?>
<main class="flex-grow-1 bg-light py-5">
    <div class="carte-connexion">
        <h1 class="h3 text-center mb-4">Mes adresses</h1>
        <?php
            if (isset($_GET['msgSucces'])) { echo '<div class="alert alert-success">' . htmlentities($_GET['msgSucces']) . '</div>'; }
            if (isset($_GET['msgErreur'])) { echo '<div class="alert alert-danger">' . htmlentities($_GET['msgErreur']) . '</div>'; }
        ?>
        <?php if (empty($adresses)) { ?>
            <p class="text-center">Aucune adresse enregistrée.</p>
        <?php } else { foreach ($adresses as $a) { ?>
            <div class="border p-3 mb-3">
                <p class="mb-2">
                    <?php echo htmlentities($a['rue']) ?><br>
                    <?php if (!empty($a['complement'])) { echo htmlentities($a['complement']) . '<br>'; } ?>
                    <?php echo htmlentities($a['code_postal'] . ' ' . $a['ville']) ?><br>
                    <?php echo htmlentities($a['pays']) ?>
                </p>
                <a href="formAdresse.php?id=<?= (int) $a['id_adresse'] ?>" class="btn btn-outline-primary btn-sm rounded-0">Modifier</a>
                <form method="post" action="traitSupprimerAdresse.php" class="d-inline"
                      onsubmit="return confirm('Voulez-vous vraiment supprimer cette adresse ?');">
                    <input type="hidden" name="id_adresse" value="<?= (int) $a['id_adresse'] ?>">
                    <button type="submit" name="Supprimer" class="btn btn-outline-danger btn-sm rounded-0">Supprimer</button>
                </form>
            </div>
        <?php } } ?>
        <a href="formAdresse.php" class="btn btn-primary w-100 rounded-0 mt-2">Ajouter une adresse</a>
    </div>
</main>
<?php require_once(__DIR__ . '/../include/footer.php'); ?>