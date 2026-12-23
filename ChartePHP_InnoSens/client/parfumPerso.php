<?php require_once(__DIR__ . '/../include/verifConnexion.php'); 
      require_once(__DIR__ . '/../include/head.php'); 
      require_once(__DIR__ . '/../include/header.php'); 
      require_once(__DIR__ . '/../include/connectBd.php');
      require_once(__DIR__ . '/../include/interactionBD.php');?>

<?php
$IDsAromesSelectionnes = [];
if (!empty($_POST) ){
    foreach ($_POST as $valeur){
        if ($valeur === 'valider' || (!empty($_POST['retirer']) && $valeur === $_POST['retirer'])){
            //alors on ne réajoute pas l'arome, il a été retiré
        } else {
            $IDsAromesSelectionnes[] = $valeur;
        }
    }
}
define("AROMES",BD_get_aromes($conn));
$nbaromes = count($IDsAromesSelectionnes);
if (isset($_POST['valider']) && $nbaromes >= 2 && $nbaromes <= 5){
    //ICI ON ENVERRA LA REQUETE SQL + REDIRECTION
}
?>

<main role="main" class="container py-4 flex-grow-1">
    <h2>Composez votre parfum</h2>

    <?php echo "<h3 class=\"mt-4\">Arômes sélectionnés ($nbaromes/5)</h3>"; ?>
    <form method="POST" class="grille-produits" id="formAromes">
        <?php
        foreach ($IDsAromesSelectionnes as $idarome) {
            $index = array_search($idarome, array_column(AROMES, 'id_arome'));
            if ($index !== false) {
                $nom = htmlentities(AROMES[$index]['nom_arome']);
                echo '<button type="submit" form="formAjouter" name="retirer" value="'.$idarome.'" class="btn btn-outline-secondary btn-retirer rounded-0">'.$nom.' &times;</button>';
            }
        }
        ?>
    </form>

    <?php
    if ($nbaromes >= 5){        $etat = 'inert';
    } else {                    $etat = 'open';
    }
    echo '<details class="menu-aromes mt-4" '.$etat.'>';
    ?>
    <summary class="h3">Nos Arômes</summary>
    <form method="POST" class="grille-produits" id="formAjouter">
        <?php
        foreach (AROMES as $arome) {
            $id = $arome["id_arome"];
            $nomarome = htmlentities($arome['nom_arome']);
            $postfixe = '';
            if (in_array($id, $IDsAromesSelectionnes)){
                $postfixe = 'disabled';
                // shhh l'arome est sélectionné mais de manière secrète
                echo '<input type="hidden" name="'.$id.'" value="'.$id.'">';
            }
            echo '<button type="submit" name="'.$id.'" value="'.$id.'" class="btn btn-outline-secondary rounded-0" '.$postfixe.'>'.$nomarome.'</button>';
        }
        ?>
    </form>
    </details>
    <br>
    <h2>Valider votre Création</h2>
    <?php

    $postfixe = (! (($nbaromes >= 2) && ($nbaromes <=5))) ? "disabled" : "";
    echo '<button type="submit" form="formAjouter" name="valider" value="valider" class="btn btn-primary" '.$postfixe.'>Valider</button>'
    ?>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
