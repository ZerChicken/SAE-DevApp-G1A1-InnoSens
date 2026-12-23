<?php
// Les champs du formulaire produit : nom de la colonne => texte affiché

// Champs longs, facultatifs
$champsLongs = [
    'aspects_techniques' => 'Aspects techniques',
    'commentaire_entretien' => 'Entretien',
    'composition_inci' => 'Composition (INCI)',
    'conseils_utilisation' => "Conseils d'utilisation",
    'precautions_emploi' => "Précautions d'emploi"
];

// Champs courts, facultatifs : ils dépendent du type de produit
$champsCourts = [
    'type_peau_cheveux' => 'Type de peau ou de cheveux',
    'notes_olfactives' => 'Notes olfactives',
    'texture' => 'Texture',
    'temps_pose' => 'Temps de pose',
    'niveau_fixation' => 'Niveau de fixation',
    'matiere' => 'Matière'
];

// Nombre de caractères maximum des champs courts, comme dans la base
$taillesMax = [
    'type_peau_cheveux' => 100,
    'notes_olfactives' => 255,
    'texture' => 100,
    'temps_pose' => 50,
    'niveau_fixation' => 50,
    'matiere' => 100
];

/**
 * Affiche les catégories dans la liste déroulante, les sous-catégories sont décalées avec des tirets
 * @author Malan
 */
function afficher_options_categories($categories, $idChoisi, $tirets) {
    foreach ($categories as $categorie) {
        $selection = '';
        if ($categorie['id_categorie'] == $idChoisi) {
            $selection = ' selected';
        }
        echo '<option value="' . $categorie['id_categorie'] . '"' . $selection . '>';
        echo $tirets . htmlentities($categorie['nom_categorie']);
        echo '</option>';

        // permet d'afficher les sous-catégories
        afficher_options_categories($categorie['enfants'], $idChoisi, $tirets . '- ');
    }
}
?>
