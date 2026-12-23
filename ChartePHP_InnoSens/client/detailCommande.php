<?php
require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/connectBd.php');

$idCommande = filter_input(INPUT_GET, 'id_commande', FILTER_VALIDATE_INT);
if (!$idCommande) {
    header('Location: historiqueCommandes.php?msgErreur=' . urlencode("Commande introuvable."));
    exit();
}

$req = $conn->prepare('
    SELECT c.id_commande, c.date_commande, c.statut_commande,
           c.frais_livraison, c.montant_total,
           al.rue AS liv_rue, al.complement AS liv_complement, al.code_postal AS liv_cp, al.ville AS liv_ville, al.pays AS liv_pays,
           af.rue AS fac_rue, af.complement AS fac_complement, af.code_postal AS fac_cp, af.ville AS fac_ville, af.pays AS fac_pays
    FROM Commande c
    JOIN Client cl ON cl.id_client = c.id_client
    JOIN Adresse al ON al.id_adresse = c.id_adresse_livraison
    JOIN Adresse af ON af.id_adresse = c.id_adresse_facturation
    WHERE c.id_commande = :id_commande
      AND cl.email = :email
');
$req->execute([
    ':id_commande' => $idCommande,
    ':email'       => $_SESSION['email'],
]);
$commande = $req->fetch();

if (!$commande) {
    header('Location: historiqueCommandes.php?msgErreur=' . urlencode("Commande introuvable ou accès refusé."));
    exit();
}

$reqLignes = $conn->prepare('
    SELECT lc.id_article, lc.quantite_commandee, lc.prix_unitaire,
           a.type_article,
           tp.id_type_produit,
           tp.nom_produit,
           vp.nom_variante,
           lp.nom_lot,
           p.nom_creation
    FROM Ligne_Commande lc
    JOIN Article a ON a.id_article = lc.id_article
    LEFT JOIN Variante_Produit vp ON vp.id_article = lc.id_article
    LEFT JOIN Type_Produit tp ON tp.id_type_produit = vp.id_type_produit
    LEFT JOIN Lot_Produits lp ON lp.id_article = lc.id_article
    LEFT JOIN Personnalisation p ON p.id_article = lc.id_article
    WHERE lc.id_commande = :id_commande
');
$reqLignes->execute([':id_commande' => $idCommande]);
$lignes = $reqLignes->fetchAll();

$sousTotalProduits = 0.0;
foreach ($lignes as $l) {
    $sousTotalProduits += ((float) $l['prix_unitaire']) * ((int) $l['quantite_commandee']);
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <a href="historiqueCommandes.php" class="text-decoration-none small">&larr; Retour à mes commandes</a>
                <h1 class="h3 mt-1 mb-0">Commande n° <?= (int) $commande['id_commande'] ?></h1>
                <small class="text-muted">Passée le <?= date('d/m/Y à H:i', strtotime($commande['date_commande'])) ?></small>
            </div>
            <span class="badge bg-secondary fs-6 rounded-0"><?= htmlentities($commande['statut_commande']) ?></span>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="card rounded-0 h-100">
                    <div class="card-header fw-medium">Adresse de livraison</div>
                    <div class="card-body">
                        <div><?= htmlentities($commande['liv_rue']) ?></div>
                        <?php if (!empty($commande['liv_complement'])) { ?>
                            <div><?= htmlentities($commande['liv_complement']) ?></div>
                        <?php } ?>
                        <div><?= htmlentities($commande['liv_cp'] . ' ' . $commande['liv_ville']) ?></div>
                        <div><?= htmlentities($commande['liv_pays']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card rounded-0 h-100">
                    <div class="card-header fw-medium">Adresse de facturation</div>
                    <div class="card-body">
                        <div><?= htmlentities($commande['fac_rue']) ?></div>
                        <?php if (!empty($commande['fac_complement'])) { ?>
                            <div><?= htmlentities($commande['fac_complement']) ?></div>
                        <?php } ?>
                        <div><?= htmlentities($commande['fac_cp'] . ' ' . $commande['fac_ville']) ?></div>
                        <div><?= htmlentities($commande['fac_pays']) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card rounded-0 mb-4">
            <div class="card-header fw-medium">Articles commandés</div>
            <div class="card-body p-0">
                <?php if (empty($lignes)) { ?>
                    <p class="p-3 mb-0">Aucune ligne associée à cette commande.</p>
                <?php } else { ?>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Article</th>
                                    <th>Qté</th>
                                    <th>Prix unitaire</th>
                                    <th>Sous-total</th>
                                    <?php if ($commande['statut_commande'] === 'livrée') { ?>
                                        <th class="text-end">Avis</th>
                                    <?php } ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lignes as $l) {
                                    if ($l['type_article'] === 'VARIANTE') {
                                        $libelle = ($l['nom_produit'] ?? 'Produit');
                                        if (!empty($l['nom_variante'])) {
                                            $libelle .= ' - ' . $l['nom_variante'];
                                        }
                                    } elseif ($l['type_article'] === 'LOT') {
                                        $libelle = 'Lot : ' . ($l['nom_lot'] ?? 'Lot');
                                    } elseif ($l['type_article'] === 'PERSONNALISATION') {
                                        $libelle = 'Création : ' . ($l['nom_creation'] ?? 'Parfum personnalisé');
                                    } else {
                                        $libelle = 'Article #' . (int) $l['id_article'];
                                    }
                                    $sousTotal = ((float) $l['prix_unitaire']) * ((int) $l['quantite_commandee']);
                                ?>
                                    <tr>
                                        <td><?= htmlentities($libelle) ?></td>
                                        <td><?= (int) $l['quantite_commandee'] ?></td>
                                        <td><?= number_format((float) $l['prix_unitaire'], 2, ',', ' ') ?> €</td>
                                        <td><?= number_format($sousTotal, 2, ',', ' ') ?> €</td>
                                        <?php if ($commande['statut_commande'] === 'livrée') { ?>
                                            <td class="text-end">
                                                <?php if (!empty($l['id_type_produit'])) { ?>
                                                    <a href="fromAvis.php?commande=<?= (int) $commande['id_commande'] ?>&amp;produit=<?= (int) $l['id_type_produit'] ?>" class="btn btn-sm btn-outline-dark rounded-0">
                                                        Laisser un avis
                                                    </a>
                                                <?php } else { ?>
                                                    <span class="text-muted small">—</span>
                                                <?php } ?>
                                            </td>
                                        <?php } ?>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="card rounded-0">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span>Sous-total articles</span>
                    <span><?= number_format($sousTotalProduits, 2, ',', ' ') ?> €</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Frais de livraison</span>
                    <span><?= number_format((float) $commande['frais_livraison'], 2, ',', ' ') ?> €</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between fw-bold fs-5">
                    <span>Total TTC</span>
                    <span><?= number_format((float) $commande['montant_total'], 2, ',', ' ') ?> €</span>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>