<?php
require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

if (empty($_SESSION['panier'])) {
    header('Location: ../visiteur/panier.php');
    exit();
}

$reqClient = $conn->prepare('SELECT id_client FROM Client WHERE email = :email');
$reqClient->execute([':email' => $_SESSION['email']]);
$idClient = $reqClient->fetchColumn();

// US24
$reqImpaye = $conn->prepare("SELECT COUNT(*) FROM Commande WHERE id_client = :id_client AND statut_commande = 'impaye'");
$reqImpaye->execute([':id_client' => $idClient]);
$aImpaye = ((int) $reqImpaye->fetchColumn()) > 0;

$reqAdr = $conn->prepare('SELECT a.id_adresse, a.rue, a.complement, a.code_postal, a.ville, a.pays
                          FROM Adresse a
                          JOIN Client_Adresse ca ON ca.id_adresse = a.id_adresse
                          WHERE ca.id_client = :id
                          ORDER BY a.id_adresse');
$reqAdr->execute([':id' => $idClient]);
$adresses = $reqAdr->fetchAll();

$ids = array_map('intval', array_keys($_SESSION['panier']));
$marques = implode(',', array_fill(0, count($ids), '?'));
$reqArt = $conn->prepare('SELECT v.id_article, v.quantite * tp.actif AS stock, tp.nom_produit, v.nom_variante,
                                 ROUND(v.prix_initial * (1 - v.pourcentage_solde / 100), 2) AS prix
                          FROM Variante_Produit v
                          JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                          WHERE v.id_article IN (' . $marques . ')');
$reqArt->execute($ids);
$articles = array_merge($reqArt->fetchAll(), BD_creations_panier($conn, $ids, $_SESSION['email']));

if (empty($articles)) {
    header('Location: ../visiteur/panier.php');
    exit();
}

$total = 0;
$stockOk = true;
foreach ($articles as $i => $a) {
    $articles[$i]['qte'] = (int) $_SESSION['panier'][$a['id_article']];
    $total += $articles[$i]['qte'] * $a['prix'];
    if ($articles[$i]['qte'] > $a['stock']) {
        $stockOk = false;
    }
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <h1 class="h3 mb-4">Valider ma commande</h1>
        <?php if ($aImpaye) { ?>
            <div class="alert alert-danger">
                Vous avez un ou plusieurs impayés en cours : la validation de commande est bloquée tant que la situation n'est pas régularisée.
            </div>
        <?php } ?>
        <div class="card rounded-0 mb-4">
            <div class="card-header bg-light">Récapitulatif</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr><th>Produit</th><th>Qté</th><th>Prix unitaire</th><th>Sous-total</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles as $a) { ?>
                                <tr>
                                    <td><?= htmlentities($a['nom_produit'] . ' - ' . $a['nom_variante']) ?></td>
                                    <td><?= $a['qte'] ?></td>
                                    <td><?= number_format($a['prix'], 2, ',', ' ') ?> €</td>
                                    <td><?= number_format($a['qte'] * $a['prix'], 2, ',', ' ') ?> €</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-end mt-3 mb-0"><strong>Total : <?= number_format($total, 2, ',', ' ') ?> €</strong></p>
            </div>
        </div>

        <?php if (!$stockOk) { ?>
            <div class="alert alert-danger">Le stock a changé : une quantité dépasse ce qui est disponible. <a href="../visiteur/panier.php">Modifier mon panier</a></div>
        <?php } ?>

        <?php if (isset($_GET['msgErreur'])) { ?>
            <div class="alert alert-danger"><?= htmlentities($_GET['msgErreur']) ?></div>
        <?php } ?>

        <form method="post" action="traitCommande.php">
            <div class="card rounded-0 mb-4">
                <div class="card-header bg-light">Adresses</div>
                <div class="card-body">
                    <?php if (empty($adresses)) { ?>
                        <p class="mb-0">Aucune adresse enregistrée. <a href="mesAdresses.php">Ajouter une adresse</a></p>
                    <?php } else { ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="adresse_livraison" class="form-label">Adresse de livraison</label>
                                <select class="form-select rounded-0" id="adresse_livraison" name="adresse_livraison" required>
                                    <?php foreach ($adresses as $adr) { ?>
                                        <option value="<?= (int) $adr['id_adresse'] ?>">
                                            <?= htmlentities($adr['rue'] . ', ' . $adr['code_postal'] . ' ' . $adr['ville']) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="adresse_facturation" class="form-label">Adresse de facturation</label>
                                <select class="form-select rounded-0" id="adresse_facturation" name="adresse_facturation" required>
                                    <?php foreach ($adresses as $adr) { ?>
                                        <option value="<?= (int) $adr['id_adresse'] ?>">
                                            <?= htmlentities($adr['rue'] . ', ' . $adr['code_postal'] . ' ' . $adr['ville']) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <a href="mesAdresses.php">Gérer mes adresses</a>
                    <?php } ?>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center">
                <a href="../visiteur/panier.php" class="btn btn-outline-secondary rounded-0 px-4 py-3">Retour au panier</a>
                <button type="submit" name="Valider" class="btn btn-primary rounded-0 px-4 py-3"
                    <?= (!$stockOk || empty($adresses) || $aImpaye) ? 'disabled' : '' ?>>
                    Valider ma commande
                </button>
            </div>
        </form>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
