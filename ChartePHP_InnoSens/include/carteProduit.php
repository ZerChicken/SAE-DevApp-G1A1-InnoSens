<?php
/**
 * Affiche la carte d'un produit : photo, nom, prix et lien vers sa fiche.
 * $produit vient d'une fonction liée à la BD qui permet de récupérer toutes les infos d'un produit (prix_min, solde_max, chemin_photo, alt_photo et stock_restant).
 * $bouton est un bouton à afficher en bas de la carte, par exemple "Retirer" dans Mes favoris.
 * @author Malan
 */
function afficher_carte_produit($produit, $racineSite, $bouton = '')
{
    $nom = htmlentities($produit['nom_produit']);
    $lien = $racineSite . 'visiteur/ficheProduit.php?id=' . $produit['id_type_produit'];

    echo '<div class="card rounded-0 carte-produit">';

    // La photo et le badge de solde
    echo '<div class="position-relative">';
    if ($produit['chemin_photo'] != '') {
        $photo = $racineSite . htmlentities($produit['chemin_photo']);

        // Si la photo n'a pas de texte alternatif, on utilise le nom du produit
        if ($produit['alt_photo'] != '') {
            $texteAlternatif = htmlentities($produit['alt_photo']);
        } else {
            $texteAlternatif = $nom;
        }

        echo '<a href="' . $lien . '">';
        echo '<img src="' . $photo . '" alt="' . $texteAlternatif . '" class="card-img-top rounded-0">';
        echo '</a>';
    }
    if ($produit['solde_max'] > 0) {
        echo '<span class="badge-solde">-' . (int) $produit['solde_max'] . '%</span>';
    }
    echo '</div>';

    // Le nom, le prix et le bouton
    echo '<div class="card-body d-flex flex-column">';
    echo '<h3 class="h5 mt-1">' . $nom . '</h3>';
    echo '<div class="d-flex justify-content-between align-items-center pt-2 border-top mt-auto">';
    if ($produit['stock_restant'] > 0) {
        // Le prix de la variante la moins chère du produit
        $prix = number_format($produit['prix_min'], 2, ',', ' ');
        echo '<span>Dès ' . $prix . ' €</span>';
    } else {
        echo '<span>Hors stock</span>';
    }
    echo '<a href="' . $lien . '" class="btn btn-primary btn-sm rounded-0">Voir Plus</a>';
    echo '</div>';
    echo $bouton;
    echo '</div>';

    echo '</div>';
}
?>
