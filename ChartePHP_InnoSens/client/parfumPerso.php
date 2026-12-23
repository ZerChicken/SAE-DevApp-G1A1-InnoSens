<?php require_once(__DIR__ . '/../include/verifConnexion.php'); 
      require_once(__DIR__ . '/../include/head.php'); 
      require_once(__DIR__ . '/../include/header.php'); 
      require_once(__DIR__ . '/../include/connectBd.php');
      require_once(__DIR__ . '/../include/interactionBD.php');?>

<?php
$IDsAromesSelectionnes = "";
if (!empty($_POST) ){
    foreach ($_POST as $valeur){
        echo $valeur;
        $IDsAromesSelectionnes = $IDsAromesSelectionnes . " $valeur";
    }
}
?>

<main role="main" class="container py-4 flex-grow-1">
    <h2>Composez votre parfum</h2>

    <form method="POST" class="grille-produits">
        <?php
        foreach (BD_get_aromes($conn) as $arome) {
            //séparateurs ',' ajoutés pour éviter que si on sélectionne id 1, 12, 13, 11, 41 etc soient sélectionnés. 
            $id = ",".$arome["id_arome"].",";
            $postfixe = preg_match("#".$id."#",$IDsAromesSelectionnes) ? 'disabled' :'';
            
            echo '<button type="submit" name="'.$id.'" value="'.$id.'" class="btn btn-outline-secondary rounded-0" '.$postfixe.'>'.htmlentities($arome['nom_arome']).'</button>';
        }
        ?>
    </form>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
