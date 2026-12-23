<?php
require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

$idCommande = 0;
if (isset($_GET['id_commande'])) {
    $idCommande = (int) $_GET['id_commande'];
}

$cmd = BD_commande_client($conn, $idCommande, $_SESSION['email']);

if (!$cmd) {
    header('Location: historiqueCommandes.php');
    exit();
}

$adrLivraison = BD_adresse($conn, $cmd['id_adresse_livraison']);
$adrFacturation = BD_adresse($conn, $cmd['id_adresse_facturation']);
$lignes = BD_lignes_commande($conn, $idCommande);

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <h1 class="h3 mb-2">Merci, votre commande est enregistrée</h1>
        <p class="mb-4">
            Commande n° <?= htmlentities($cmd['id_commande']) ?>
            du <?= date('d/m/Y à H:i', strtotime($cmd['date_commande'])) ?>
            · Statut : <strong><?= htmlentities($cmd['statut_commande']) ?></strong>
        </p>

        <div class="row mb-4">
            <div class="col-md-6 mb-3 mb-md-0">
                <div class="card rounded-0 h-100">
                    <div class="card-header bg-light">Adresse de livraison</div>
                    <div class="card-body">
                        <?= htmlentities($adrLivraison['rue']) ?><br>
                        <?php if (!empty($adrLivraison['complement'])) { echo htmlentities($adrLivraison['complement']) . '<br>'; } ?>
                        <?= htmlentities($adrLivraison['code_postal'] . ' ' . $adrLivraison['ville']) ?><br>
                        <?= htmlentities($adrLivraison['pays']) ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card rounded-0 h-100">
                    <div class="card-header bg-light">Adresse de facturation</div>
                    <div class="card-body">
                        <?= htmlentities($adrFacturation['rue']) ?><br>
                        <?php if (!empty($adrFacturation['complement'])) { echo htmlentities($adrFacturation['complement']) . '<br>'; } ?>
                        <?= htmlentities($adrFacturation['code_postal'] . ' ' . $adrFacturation['ville']) ?><br>
                        <?= htmlentities($adrFacturation['pays']) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card rounded-0 mb-4">
            <div class="card-header bg-light">Détail de la commande</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr><th>Produit</th><th>Qté</th><th>Prix unitaire</th><th>Sous-total</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lignes as $l) { ?>
                                <tr>
                                    <td><?= htmlentities($l['nom_produit'] . ' - ' . $l['nom_variante']) ?></td>
                                    <td><?= (int) $l['quantite_commandee'] ?></td>
                                    <td><?= number_format($l['prix_unitaire'], 2, ',', ' ') ?> €</td>
                                    <td><?= number_format($l['quantite_commandee'] * $l['prix_unitaire'], 2, ',', ' ') ?> €</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-end mt-3 mb-0">
                    Frais de livraison : <?= number_format($cmd['frais_livraison'], 2, ',', ' ') ?> €<br>
                    <strong>Total : <?= number_format($cmd['montant_total'], 2, ',', ' ') ?> €</strong>
                </p>
            </div>
        </div>

        <?php if ($cmd['statut_commande'] === 'devis') { ?>
            <a href="paiement.php?id_commande=<?= (int) $cmd['id_commande'] ?>" class="btn btn-primary rounded-0 px-4 py-3">Procéder au paiement</a>
        <?php } ?>
        <a href="historiqueCommandes.php" class="hero-lien">Voir mes commandes →</a>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
