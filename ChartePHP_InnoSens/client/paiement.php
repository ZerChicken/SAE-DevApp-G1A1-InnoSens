<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../include/connectBd.php');

if (empty($_SESSION['email'])) {
    header('Location: ../formConnexion.php');
    exit();
}

$idCommande = (int) ($_GET['id_commande'] ?? 0);
if ($idCommande <= 0) {
    header('Location: historiqueCommandes.php');
    exit();
}

$reqCmd = $conn->prepare("SELECT c.id_commande, c.date_commande, c.statut_commande, c.montant_total, c.frais_livraison
                          FROM Commande c
                          JOIN Client cl ON cl.id_client = c.id_client
                          WHERE c.id_commande = :id_commande AND cl.email = :email");
$reqCmd->execute([
    ':id_commande' => $idCommande,
    ':email'       => $_SESSION['email']
]);
$commande = $reqCmd->fetch(PDO::FETCH_ASSOC);

if (!$commande) {
    header('Location: historiqueCommandes.php');
    exit();
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <h1 class="h3 mb-4">Paiement de la commande #<?= (int) $commande['id_commande'] ?></h1>

        <?php if (!empty($_GET['msgErreur'])) { ?>
            <div class="alert alert-danger"><?= htmlentities($_GET['msgErreur']) ?></div>
        <?php } ?>

        <div class="card rounded-0 mb-4">
            <div class="card-body">
                <p class="mb-1"><strong>Statut actuel :</strong> <?= htmlentities($commande['statut_commande']) ?></p>
                <p class="mb-0"><strong>Montant à régler :</strong> <?= number_format((float) $commande['montant_total'] + (float) $commande['frais_livraison'], 2, ',', ' ') ?> €</p>
            </div>
        </div>

        <form method="post" action="traitPaiement.php" class="card rounded-0">
            <div class="card-header bg-light">Choisir un mode de paiement</div>
            <div class="card-body">
                <input type="hidden" name="id_commande" value="<?= (int) $commande['id_commande'] ?>">

                <div class="form-check mb-2">
                    <input class="form-check-input" type="radio" name="methode" id="methode_cb" value="CB" required>
                    <label class="form-check-label" for="methode_cb">Carte bancaire (CB)</label>
                </div>

                <div class="form-check mb-2">
                    <input class="form-check-input" type="radio" name="methode" id="methode_paypal" value="PayPal">
                    <label class="form-check-label" for="methode_paypal">PayPal</label>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="radio" name="methode" id="methode_virement" value="virement">
                    <label class="form-check-label" for="methode_virement">Virement bancaire</label>
                </div>

                <button type="submit" name="payer" class="btn btn-primary rounded-0 px-4 py-2">
                    Valider le paiement
                </button>
            </div>
        </form>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>