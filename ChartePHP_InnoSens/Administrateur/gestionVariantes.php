<?php
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

$idProduit = 0;
if (isset($_GET['id'])) {
    $idProduit = (int) $_GET['id'];
}

$produit = BD_produit($conn, $idProduit);
if (!$produit) {
    header('Location: gestionProduits.php?msgErreur=' . urlencode('Produit introuvable.'));
    exit();
}

$variantes = BD_variantes_produit($conn, $idProduit);

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="gestionProduits.php" class="btn btn-primary btn-sm rounded-0">&larr; Gestion des produits</a>
        <h1 class="h3 mt-3 mb-4">Variantes : <?php echo htmlentities($produit['nom_produit']); ?></h1>

        <?php
        if (isset($_GET['msgSucces'])) {
            echo '<div class="alert alert-success rounded-0">' . htmlentities($_GET['msgSucces']) . '</div>';
        }
        if (isset($_GET['msgErreur'])) {
            echo '<div class="alert alert-danger rounded-0">' . htmlentities($_GET['msgErreur']) . '</div>';
        }

        echo '<p><a href="formVariante.php?id_produit=' . $idProduit . '" class="btn btn-primary rounded-0">Ajouter une variante</a></p>';

        if (count($variantes) == 0) {
            echo '<p>Ce produit n\'a pas encore de variante.</p>';
        }

        foreach ($variantes as $variante) {
            $idArticle = $variante['id_article'];
            $photos = BD_photos_variante($conn, $idArticle);

            echo '<div class="card rounded-0 p-4 mb-4">';
            echo '<h2 class="h5">' . htmlentities($variante['nom_variante']) . '</h2>';

            // Les informations de la variante
            echo '<p>';
            echo 'Contenance : ' . htmlentities((string) $variante['contenance_taille']) . '<br>';
            echo 'Prix : ' . number_format($variante['prix_initial'], 2, ',', ' ') . ' €<br>';
            if ($variante['pourcentage_solde'] > 0) {
                $prixSolde = $variante['prix_initial'] * (1 - $variante['pourcentage_solde'] / 100);
                echo 'Solde : -' . $variante['pourcentage_solde'] . ' %, soit ' . number_format($prixSolde, 2, ',', ' ') . ' €<br>';
            }
            echo 'Stock : ' . $variante['quantite'] . ' (alerte à ' . $variante['seuil_alerte_stock'] . ')';
            echo '</p>';

            echo '<div class="mb-3">';
            echo '<a href="formVariante.php?id_produit=' . $idProduit . '&id=' . $idArticle . '" class="btn btn-primary btn-sm rounded-0">Modifier</a> ';
            // On peut supprimer la variante seulement si elle n'a jamais été commandée et n'est dans aucun lot
            if (!BD_variante_utilisee($conn, $idArticle)) {
                echo '<form method="post" action="traitVariante.php" class="d-inline" onsubmit="return confirm(\'Supprimer définitivement cette variante ?\');">';
                echo '<input type="hidden" name="id_article" value="' . $idArticle . '">';
                echo '<button type="submit" name="supprimer" class="btn btn-outline-danger btn-sm rounded-0">Supprimer</button>';
                echo '</form>';
            }
            echo '</div>';

            // Les photos de la variante
            echo '<h3 class="h6">Photos</h3>';
            if (count($photos) == 0) {
                echo '<p>Aucune photo.</p>';
            }
            echo '<div class="row">';
            foreach ($photos as $photo) {
                if ($photo['photo_principale']) {
                    $typePhoto = 'Photo principale';
                } elseif ($photo['texture']) {
                    $typePhoto = 'Photo de texture';
                } else {
                    $typePhoto = 'Photo normale';
                }

                echo '<div class="col-6 col-md-3 mb-3">';
                echo '<img src="' . $racineSite . htmlentities($photo['chemin_photo']) . '" alt="' . htmlentities((string) $photo['alt_photo']) . '" class="img-fluid">';
                echo '<p class="small mb-1">' . $typePhoto . '</p>';
                echo '<form method="post" action="traitPhoto.php?id_article=' . $idArticle . '" onsubmit="return confirm(\'Confirmer cette action ?\');">';
                echo '<input type="hidden" name="id_photo" value="' . $photo['id_photo'] . '">';
                if (!$photo['photo_principale'] && !$photo['texture']) {
                    echo '<button type="submit" name="principale" class="btn btn-outline-secondary btn-sm rounded-0">Mettre en principale</button> ';
                }
                echo '<button type="submit" name="supprimer" class="btn btn-outline-danger btn-sm rounded-0">Supprimer</button>';
                echo '</form>';
                echo '</div>';
            }
            echo '</div>';

            // Le formulaire pour ajouter une photo, enctype est obligatoire pour envoyer un fichier
            echo '<form method="post" action="traitPhoto.php?id_article=' . $idArticle . '" enctype="multipart/form-data" class="row g-2 align-items-end">';
            echo '<div class="col-md-4">';
            echo '<label for="photo' . $idArticle . '" class="form-label">Photo (jpg, png ou webp, 2 Mo maximum)</label>';
            echo '<input type="file" id="photo' . $idArticle . '" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control rounded-0" required>';
            echo '</div>';
            echo '<div class="col-md-4">';
            echo '<label for="alt' . $idArticle . '" class="form-label">Texte alternatif</label>';
            echo '<input type="text" id="alt' . $idArticle . '" name="alt" maxlength="255" class="form-control rounded-0" required>';
            echo '</div>';
            echo '<div class="col-md-2">';
            echo '<label for="type' . $idArticle . '" class="form-label">Type</label>';
            echo '<select id="type' . $idArticle . '" name="type" class="form-select rounded-0">';
            echo '<option value="normale">Normale</option>';
            echo '<option value="principale">Principale</option>';
            echo '<option value="texture">Texture</option>';
            echo '</select>';
            echo '</div>';
            echo '<div class="col-md-2">';
            echo '<button type="submit" name="ajouter" class="btn btn-primary rounded-0">Ajouter</button>';
            echo '</div>';
            echo '</form>';

            echo '</div>';
        }
        ?>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
