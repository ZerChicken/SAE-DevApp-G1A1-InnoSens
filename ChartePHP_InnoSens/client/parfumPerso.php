<?php require_once(__DIR__ . '/../include/verifConnexion.php'); 
      require_once(__DIR__ . '/../include/connectBd.php');
      require_once(__DIR__ . '/../include/interactionBD.php');?>

<?php
$IDsAromesSelectionnes = [];
if (!empty($_POST) ){
    foreach ($_POST as $cle => $valeur){
        // les aromes sont les seuls champs dont le nom est un numéro
        if (!is_numeric($cle) || (!empty($_POST['retirer']) && $valeur === $_POST['retirer'])){
            //alors on ne réajoute pas l'arome, il a été retiré
        } else {
            $IDsAromesSelectionnes[] = $valeur;
        }
    }
}
define("AROMES",BD_get_aromes($conn));
$nbaromes = count($IDsAromesSelectionnes);

define("PRIX_FORMATS",["30 ml" => 35, "50 ml" => 50, "100 ml" => 80]); // prix de base par format
define("PRIX_AROME",3);
$nomCreation = trim($_POST['nom'] ?? '');
$format = $_POST['format'] ?? '30 ml';
$dosages = $_POST['dosage'] ?? [];
$idClient = BD_id_client($conn, $_SESSION['email']);

// les dosages vides se partagent ce qui reste pour arriver à 100 %
$vides = [];
$reste = 100;
foreach ($IDsAromesSelectionnes as $id){
    if (($dosages[$id] ?? '') === ''){
        $vides[] = $id;
    } else {
        $reste -= (int) $dosages[$id];
    }
}
$auto = [];
foreach ($vides as $i => $id){
    $auto[$id] = intdiv(max($reste, 0), count($vides)) + ($i < max($reste, 0) % count($vides) ? 1 : 0);
}

$message = '';
if (isset($_POST['valider']) && $nbaromes >= 2 && $nbaromes <= 5){
    // alors on commence à vérifier que tout est bon, et si c'est le cas on tente de créer la Personnalisation
    $composition = [];
    foreach ($IDsAromesSelectionnes as $id){
        $composition[$id] = $auto[$id] ?? (int) $dosages[$id];
    }
    if (!preg_match('#^.{1,50}$#u', $nomCreation) || !isset(PRIX_FORMATS[$format])){
        $message = "Nom obligatoire, 50 caractères maximum.";
    } elseif (count($composition) !== $nbaromes || min($composition) < 1 || array_sum($composition) !== 100){
        $message = "Donnez un dosage à chaque arôme, pour un total de 100 %.";
    } elseif (!BD_ajouter_creation($conn, $idClient, $nomCreation, $format, PRIX_FORMATS[$format] + PRIX_AROME * $nbaromes, $composition)){
        $message = "Vous avez déjà réalisé une création à ce nom ...";
    } else {
        header('Location: mesCreations.php?enregistre=1');
        exit();
    }
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main role="main" class="container py-4 flex-grow-1">
    <h2>Composez votre parfum</h2>
    <a href="mesCreations.php">Voir mes créations</a>
    <?php
    if ($message !== ''){
        echo '<div class="alert alert-secondary rounded-0">'.$message.'</div>';
    }
    ?>
    <button type="submit" form="formAjouter" class="d-none"></button>

    <?php echo "<h3 class=\"mt-4\">Arômes sélectionnés ($nbaromes/5)</h3>"; ?>
    <form method="POST" class="list-group rounded-0 col-md-6" id="formAromes">
        <?php
        // liste des arômes sélectionnés : Nom - Pourcentage - X (supprimer)
        foreach ($IDsAromesSelectionnes as $idarome) {
            $index = array_search($idarome, array_column(AROMES, 'id_arome'));
            if ($index !== false) {
                $nom = htmlentities(AROMES[$index]['nom_arome']);
                $dosage = htmlentities($dosages[$idarome] ?? '');
                echo '<div class="list-group-item d-flex align-items-center gap-2">';
                echo '<span class="flex-grow-1">'.$nom.'</span>';
                echo '<input type="number" form="formAjouter" name="dosage['.$idarome.']" value="'.$dosage.'" min="1" max="100" placeholder="'.($auto[$idarome] ?? '').'" class="form-control rounded-0 w-auto"> %';
                echo '<button type="submit" form="formAjouter" name="retirer" value="'.$idarome.'" class="btn btn-outline-secondary btn-retirer rounded-0">&times;</button>';
                echo '</div>';
            }
        }
        ?>
    </form>

    <?php
    if ($nbaromes >= 5){ $etat = 'inert';
    } else {             $etat = 'open';}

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
    </details><br>
    
    <h2>Valider votre Création</h2>
    <input type="text" form="formAjouter" name="nom" maxlength="50" placeholder="Nom de votre parfum" class="form-control rounded-0 mb-2" value="<?= htmlentities($nomCreation) ?>">
    <select form="formAjouter" name="format" class="form-select rounded-0 mb-2" onchange="document.getElementById('prix').textContent = this.selectedOptions[0].dataset.prix">
        <?php
        foreach (PRIX_FORMATS as $contenance => $prixBase) {
            $choisi = $contenance === $format ? 'selected' : '';
            $prix = $prixBase + PRIX_AROME * $nbaromes;
            echo '<option value="'.$contenance.'" data-prix="'.$prix.'" '.$choisi.'>'.$contenance.'</option>';
        }
        ?>
    </select>
    <div class="d-flex align-items-center gap-4">
        <?php
        $prixAffiche = (PRIX_FORMATS[$format] ?? PRIX_FORMATS['30 ml']) + PRIX_AROME * $nbaromes;
        echo '<span class="display-6"><span id="prix">'.$prixAffiche.'</span> €</span>';

        $postfixe = (! (($nbaromes >= 2) && ($nbaromes <=5))) ? "disabled" : "";
        echo '<button type="submit" form="formAjouter" name="valider" value="valider" class="btn btn-primary" '.$postfixe.'>Valider</button>';
        ?>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
