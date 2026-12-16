<?php
require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/connect.inc.php');

$idCommande = (int) ($_GET['id_commande'] ?? 0);

$req = $conn->prepare('SELECT c.id_commande, c.date_commande, c.statut_commande, c.frais_livraison,
                              c.montant_total, c.id_adresse_livraison, c.id_adresse_facturation
                       FROM Commande c
                       JOIN Client cl ON cl.id_client = c.id_client
                       WHERE c.id_commande = :id AND cl.email = :email');
$req->execute([':id' => $idCommande, ':email' => $_SESSION['email']]);
$cmd = $req->fetch();

if (!$cmd) {
    header('Location: historiqueCommandes.php');
    exit();
}

$reqAdr = $conn->prepare('SELECT rue, complement, code_postal, ville, pays FROM Adresse WHERE id_adresse = :id');
$reqAdr->execute([':id' => $cmd['id_adresse_livraison']]);
$adrLivraison = $reqAdr->fetch();
$reqAdr->execute([':id' => $cmd['id_adresse_facturation']]);
$adrFacturation = $reqAdr->fetch();

$reqLignes = $conn->prepare('SELECT lc.quantite_commandee, lc.prix_unitaire, tp.nom_produit, v.nom_variante
                             FROM Ligne_Commande lc
                             JOIN Variante_Produit v ON v.id_article = lc.id_article
                             JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                             WHERE lc.id_commande = :id');
$reqLignes->execute([':id' => $idCommande]);
$lignes = $reqLignes->fetchAll();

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
