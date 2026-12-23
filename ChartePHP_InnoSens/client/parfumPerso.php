<?php require_once(__DIR__ . '/../include/verifConnexion.php'); 
      require_once(__DIR__ . '/../include/head.php'); 
      require_once(__DIR__ . '/../include/header.php'); 
      require_once(__DIR__ . '/../include/connectBd.php');
      require_once(__DIR__ . '/../include/interactionBD.php');?>

<?php
$IDsAromesSelectionnes = [];
if (!empty($_POST) ){
    foreach ($_POST as $valeur){
        if (!empty($_POST['retirer']) && $valeur === $_POST['retirer']){
            //alors on ne réajoute pas l'arome, il a été retiré
        } else {
            $IDsAromesSelectionnes[] = $valeur;
        }
    }

    define("AROMES",BD_get_aromes($conn));
}
?>

<main role="main" class="container py-4 flex-grow-1">
    <h2>Composez votre parfum</h2>

    <form method="POST" class="grille-produits">
        <h3>Arômes sélectionnés</h3>
        <?php
        foreach ($IDsAromesSelectionnes as $idarome) {
            $index = array_search($idarome, array_column(AROMES, 'id_arome'));
            if ($index !== false) {
                echo '<button type="submit" form="formAromes" name="retirer" value="'.$idarome.'" class="btn btn-outline-danger rounded-0">'.htmlentities(AROMES[$index]['nom_arome']).' &times;</button>';
            }
        }
        ?>
    </form>

    <form method="POST" class="grille-produits">
        <h3> Rajouter un Arôme</h3>
        <?php
        foreach (AROMES as $arome) {
            $id = $arome["id_arome"];
            
            $postfixe = '';
            if (in_array($id, $IDsAromesSelectionnes)){
                $postfixe = 'disabled';
                // shhh l'arome est sélectionné mais de manière secrète hihi
                echo '<input type="hidden" name="'.$id.'" value="'.$id.'">';
            }
            
            echo '<button type="submit" name="'.$id.'" value="'.$id.'" class="btn btn-outline-secondary rounded-0" '.$postfixe.'>'.htmlentities($arome['nom_arome']).'</button>';
        }
        ?>
    </form>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
