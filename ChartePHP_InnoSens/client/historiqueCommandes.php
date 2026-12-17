<?php
require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/connectBd.php');

$req = $conn->prepare('SELECT c.id_commande, c.date_commande, c.statut_commande,
                              c.frais_livraison, c.montant_total
                       FROM Commande c
                       JOIN Client cl ON cl.id_client = c.id_client
                       WHERE cl.email = :email
                       ORDER BY c.date_commande DESC');
$req->execute([':email' => $_SESSION['email']]);
$commandes = $req->fetchAll();

$reqProduit = $conn->prepare('SELECT lc.quantite_commandee, lc.prix_unitaire,
                                    tp.nom_produit, v.nom_variante
                             FROM Ligne_Commande lc
                             JOIN Variante_Produit v ON v.id_article = lc.id_article
                             JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                             WHERE lc.id_commande = :id');

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <h1 class="h3 mb-4">Mes commandes</h1>
        <?php if (isset($_GET['msgErreur'])) { echo '<div class="alert alert-danger">' . htmlentities($_GET['msgErreur']) . '</div>'; } ?>

        <?php if (empty($commandes)) { ?>
            <p>Vous n'avez pas encore passé de commande.</p>
        <?php } else { foreach ($commandes as $cmd) {
            $reqProduit->execute([':id' => $cmd['id_commande']]);
            $lignes = $reqProduit->fetchAll();
        ?>
            <div class="card rounded-0 mb-4">
                <div class="card-header d-flex justify-content-between">
                    <span>Commande n° <?= htmlentities($cmd['id_commande']) ?> du <?= date('d/m/Y à H:i', strtotime($cmd['date_commande'])) ?></span>
                    <span><?= htmlentities($cmd['statut_commande']) ?></span>
                </div>
                <div class="card-body">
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
                    <p class="text-end mt-3 mb-0">
                        Frais de livraison : <?= number_format($cmd['frais_livraison'], 2, ',', ' ') ?> €<br>
                        <strong>Total : <?= number_format($cmd['montant_total'], 2, ',', ' ') ?> €</strong>
                    </p>
                    <?php if ($cmd['statut_commande'] === 'livrée') { ?>
                        <a href="fromAvis.php?commande=<?= (int) $cmd['id_commande'] ?>" class="btn btn-outline-secondary rounded-0">Donner mon avis</a>
                    <?php } ?>
                </div>
            </div>
        <?php } } ?>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
