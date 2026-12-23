<?php
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

$produits = BD_produits_admin($conn);

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="tableauBordAdmin.php" class="btn btn-primary btn-sm rounded-0">&larr; Tableau de bord</a>
        <h1 class="h3 mt-3 mb-4">Gestion des produits</h1>

        <?php
        if (isset($_GET['msgSucces'])) {
            echo '<div class="alert alert-success rounded-0">' . htmlentities($_GET['msgSucces']) . '</div>';
        }
        if (isset($_GET['msgErreur'])) {
            echo '<div class="alert alert-danger rounded-0">' . htmlentities($_GET['msgErreur']) . '</div>';
        }
        ?>

        <p><a href="formProduit.php" class="btn btn-primary rounded-0">Ajouter un produit</a></p>

        <div class="table-responsive">
            <table class="table align-middle bg-white">
                <thead>
                    <tr><th>Produit</th><th>Catégorie</th><th>Variantes</th><th>Stock total</th><th>État</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php
                foreach ($produits as $produit) {
                    $idProduit = $produit['id_type_produit'];

                    if (!$produit['actif']) {
                        $etat = 'Pas en vente';
                    } elseif ($produit['vendable_seul']) {
                        $etat = 'En vente';
                    } else {
                        $etat = 'En vente dans un lot seulement';
                    }

                    echo '<tr>';
                    echo '<td>' . htmlentities($produit['nom_produit']) . '</td>';
                    echo '<td>' . htmlentities((string) $produit['nom_categorie']) . '</td>';
                    echo '<td>' . $produit['nb_variantes'] . '</td>';
                    echo '<td>' . (int) $produit['stock_total'] . '</td>';
                    echo '<td>' . $etat . '</td>';
                    echo '<td>';
                    echo '<a href="formProduit.php?id=' . $idProduit . '" class="btn btn-primary btn-sm rounded-0">Modifier</a> ';
                    echo '<a href="gestionVariantes.php?id=' . $idProduit . '" class="btn btn-primary btn-sm rounded-0">Variantes</a> ';

                    // boutons retirer ou mettre en vente selon l'atribut actif du produit
                    if ($produit['actif']) {
                        echo '<form method="post" action="traitProduit.php" class="d-inline" onsubmit="return confirm(\'Retirer ce produit de la vente ?\');">';
                        echo '<input type="hidden" name="id_produit" value="' . $idProduit . '">';
                        echo '<button type="submit" name="retirer" class="btn btn-outline-danger btn-sm rounded-0">Retirer</button>';
                        echo '</form>';
                    } else {
                        echo '<form method="post" action="traitProduit.php" class="d-inline">';
                        echo '<input type="hidden" name="id_produit" value="' . $idProduit . '">';
                        echo '<button type="submit" name="remettre" class="btn btn-outline-secondary btn-sm rounded-0">Mettre en vente</button>';
                        echo '</form>';

                        // On peut supprimer le produit seulement s'il n'a jamais été commandé et n'est dans aucun lot
                        if (!BD_produit_utilise($conn, $idProduit)) {
                            echo ' <form method="post" action="traitProduit.php" class="d-inline" onsubmit="return confirm(\'Supprimer définitivement ce produit ?\');">';
                            echo '<input type="hidden" name="id_produit" value="' . $idProduit . '">';
                            echo '<button type="submit" name="supprimer" class="btn btn-outline-danger btn-sm rounded-0">Supprimer</button>';
                            echo '</form>';
                        }
                    }
                    echo '</td>';
                    echo '</tr>';
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
