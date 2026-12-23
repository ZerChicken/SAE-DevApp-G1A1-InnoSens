<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

$erreur = '';
$message = '';

if (isset($_POST['modifier']) && isset($_POST['id_article'])) {
    $idArticle = (int) $_POST['id_article'];
    $qte = (int) ($_POST['quantite'] ?? 1);

    if ($qte <= 0) {
        unset($_SESSION['panier'][$idArticle]);
        $message = "L'article a été retiré du panier.";
    } else {
        $stock = BD_stock_article($conn, $idArticle);

        if ($stock === false) {
            unset($_SESSION['panier'][$idArticle]);
            $erreur = "Cet article n'existe plus.";
        } elseif ($qte > (int) $stock) {
            $_SESSION['panier'][$idArticle] = (int) $stock;
            $erreur = "La quantité a été ajustée au stock disponible (" . (int) $stock . ").";
        } else {
            $_SESSION['panier'][$idArticle] = $qte;
            $message = "Quantité mise à jour.";
        }
    }
}

// Suppression d'un article
if (isset($_POST['supprimer']) && isset($_POST['id_article'])) {
    $idArticle = (int) $_POST['id_article'];
    unset($_SESSION['panier'][$idArticle]);
    $message = "L'article a été supprimé du panier.";
}

// Vider tout le panier
if (isset($_POST['vider'])) {
    $_SESSION['panier'] = [];
    $message = "Le panier a été vidé.";
}

// Récupération des articles présents dans le panier
$articles = [];
$total = 0;
$stockOk = true;

if (!empty($_SESSION['panier'])) {
    $ids = array_map('intval', array_keys($_SESSION['panier']));
    $marques = implode(',', array_fill(0, count($ids), '?'));

    $reqArt = $conn->prepare('SELECT v.id_article, v.quantite * tp.actif AS stock, v.nom_variante,
                                   v.prix_initial, v.pourcentage_solde,
                                   ROUND(v.prix_initial * (1 - v.pourcentage_solde / 100), 2) AS prix,
                                   tp.nom_produit
                            FROM Variante_Produit v
                            JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                            WHERE v.id_article IN (' . $marques . ')');
    $reqArt->execute($ids);
    $lignesDb = $reqArt->fetchAll();

    // Les lots du panier : une seule ligne par lot, au prix du lot
    $reqLot = $conn->prepare("SELECT id_article, nom_lot AS nom_produit, 'Lot' AS nom_variante,
                                     prix_vente AS prix_initial,
                                     COALESCE(prix_solde, prix_vente) AS prix,
                                     ROUND((1 - COALESCE(prix_solde, prix_vente) / prix_vente) * 100) AS pourcentage_solde
                              FROM Lot_Produits
                              WHERE id_article IN (" . $marques . ")");
    $reqLot->execute($ids);
    foreach ($reqLot->fetchAll() as $lot) {
        $lot['stock'] = BD_stock_article($conn, $lot['id_article']);
        $lignesDb[] = $lot;
    }

    // Les créations validées du client connecté
    $lignesDb = array_merge($lignesDb, BD_creations_panier($conn, $ids, $_SESSION['email'] ?? ''));

    foreach ($lignesDb as $row) {
        $idArt = (int) $row['id_article'];
        $qte = (int) $_SESSION['panier'][$idArt];
        $stock = (int) $row['stock'];
        $prix = (float) $row['prix'];
        $sousTotal = $qte * $prix;

        if ($qte > $stock) {
            $stockOk = false;
        }

        $total += $sousTotal;
        $articles[] = [
            'id_article'        => $idArt,
            'nom_produit'       => $row['nom_produit'],
            'nom_variante'      => $row['nom_variante'],
            'prix_initial'      => (float) $row['prix_initial'],
            'pourcentage_solde' => (float) $row['pourcentage_solde'],
            'prix'              => $prix,
            'stock'             => $stock,
            'qte'               => $qte,
            'sous_total'        => $sousTotal
        ];
    }
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <h1 class="h3 mb-4">Mon panier</h1>

        <?php if ($erreur !== '') { ?>
            <div class="alert alert-danger"><?= htmlentities($erreur) ?></div>
        <?php } ?>

        <?php if ($message !== '') { ?>
            <div class="alert alert-info"><?= htmlentities($message) ?></div>
        <?php } ?>

        <?php if (empty($articles)) { ?>
            <div class="card rounded-0">
                <div class="card-body">
                    <p class="mb-3">Votre panier est vide.</p>
                    <a href="catalogue.php" class="btn btn-primary rounded-0 px-4 py-2">Voir le catalogue</a>
                </div>
            </div>
        <?php } else { ?>
            <div class="card rounded-0 mb-4">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <span>Articles dans le panier</span>
                    <form method="post" action="panier.php" class="m-0">
                        <button type="submit" name="vider" class="btn btn-sm btn-outline-danger rounded-0">Vider le panier</button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th>Prix unitaire</th>
                                    <th>Quantité</th>
                                    <th>Sous-total</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($articles as $art) { ?>
                                    <tr>
                                        <td>
                                            <?= htmlentities($art['nom_produit'] . ' - ' . $art['nom_variante']) ?>
                                            <?php if ($art['qte'] > $art['stock']) { ?>
                                                <br><span class="text-danger small">Stock max : <?= (int) $art['stock'] ?></span>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ($art['pourcentage_solde'] > 0) { ?>
                                                <span class="text-decoration-line-through text-muted small">
                                                    <?= number_format($art['prix_initial'], 2, ',', ' ') ?> €
                                                </span><br>
                                            <?php } ?>
                                            <?= number_format($art['prix'], 2, ',', ' ') ?> €
                                        </td>
                                        <td>
                                            <form method="post" action="panier.php" class="d-flex gap-2">
                                                <input type="hidden" name="id_article" value="<?= (int) $art['id_article'] ?>">
                                                <input type="number" name="quantite" min="0" value="<?= (int) $art['qte'] ?>" class="form-control form-control-sm rounded-0" style="width: 80px;">
                                                <button type="submit" name="modifier" class="btn btn-sm btn-outline-secondary rounded-0">OK</button>
                                            </form>
                                        </td>
                                        <td><?= number_format($art['sous_total'], 2, ',', ' ') ?> €</td>
                                        <td>
                                            <form method="post" action="panier.php" class="m-0">
                                                <input type="hidden" name="id_article" value="<?= (int) $art['id_article'] ?>">
                                                <button type="submit" name="supprimer" class="btn btn-sm btn-outline-danger rounded-0">Supprimer</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <p class="text-end mt-3 mb-0">
                        <strong>Total : <?= number_format($total, 2, ',', ' ') ?> €</strong>
                    </p>
                </div>
            </div>

            <?php if (!$stockOk) { ?>
                <div class="alert alert-danger">Une quantité dépasse le stock disponible. Modifiez votre panier avant de continuer.</div>
            <?php } ?>

            <?php if (!empty($_SESSION['email'])) { ?>
                <?php if ($stockOk) { ?>
                    <a href="../client/validationCommande.php" class="btn btn-primary rounded-0 px-4 py-3">Valider mon panier</a>
                <?php } ?>
            <?php } else { ?>
                <a href="../formConnexion.php" class="btn btn-outline-secondary rounded-0 px-4 py-3 me-2">Se connecter</a>
                <a href="../formInscription.php" class="btn btn-primary rounded-0 px-4 py-3">Créer un compte pour commander</a>
            <?php } ?>

            <a href="catalogue.php" class="hero-lien ms-3">Continuer mes achats →</a>
        <?php } ?>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>