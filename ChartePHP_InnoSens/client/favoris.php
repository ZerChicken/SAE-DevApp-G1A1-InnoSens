<?php

require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');
require_once(__DIR__ . '/../include/carteProduit.php');

$idClient = BD_id_client($conn, $_SESSION['email']);
$favoris = BD_favoris_client($conn, $idClient);

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main role="main" class="container py-5 flex-grow-1">
    <h1 class="h3 mb-4">Mes favoris</h1>

    <?php
    if (count($favoris) > 0) {
        echo '<div class="grille-produits">';
        foreach ($favoris as $produit) {
            // Le bouton pour retirer le produit, affiché en bas de sa carte
            $bouton = '<form method="post" action="traitFavori.php" class="mt-2">';
            $bouton .= '<input type="hidden" name="id_produit" value="' . $produit['id_type_produit'] . '">';
            $bouton .= '<button type="submit" name="retirer" class="btn btn-outline-secondary btn-sm rounded-0 w-100">Retirer</button>';
            $bouton .= '</form>';

            afficher_carte_produit($produit, $racineSite, $bouton);
        }
        echo '</div>';
    } else {
        echo '<p>Aucun favori</p>';
        echo '<a href="../visiteur/catalogue.php" class="btn btn-primary rounded-0">Voir le catalogue</a>';
    }
    ?>

    <p class="mt-4"><a href="compte.php">Retour à mon compte</a></p>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
