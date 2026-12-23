<?php require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
      require_once(__DIR__ . '/../include/connectBd.php');
      require_once(__DIR__ . '/../include/interactionBD.php');
      require_once(__DIR__ . '/../include/envoiPhoto.php');?>

<?php
// --- SUPPRESSION D'UN LOT ---
if (!empty($_POST['supprimer'])){
    $idlot = (int)($_POST['supprimer']);
    $lot = BD_lot($conn, $idlot);

    if (empty($lot)){
        $retour = 'msgErreur=' . urlencode("Lot introuvable.");
    } else if (BD_lot_commande($conn, $idlot)){
        $retour = 'msgErreur=' . urlencode("Le lot ".$lot['nom_lot']." a déjà été commandé : il ne peut pas être supprimé.");
    } else {
        // on lit les photos avant, pour supprimer aussi leurs fichiers
        $photos = BD_photos_lot($conn, $idlot);
        BD_supprimer_lot($conn, $idlot);
        foreach ($photos as $photo){
            supprimer_fichier_photo($photo['chemin_photo']);
        }
        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Suppression', 'lot '.$lot['nom_lot']);
        $retour = 'msgSucces=' . urlencode("Le lot ".$lot['nom_lot']." a été supprimé.");
    }
    header('Location: gestionLots.php?'.$retour);
    exit();
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="tableauBordAdmin.php" class="btn btn-primary btn-sm rounded-0">&larr; Tableau de bord</a>
        <h1 class="h3 mt-3 mb-4">Gestion des lots</h1>

        <?php
        if (isset($_GET['msgSucces'])) {
            echo '<div class="alert alert-success rounded-0">' . htmlentities($_GET['msgSucces']) . '</div>';
        }
        if (isset($_GET['msgErreur'])) {
            echo '<div class="alert alert-danger rounded-0">' . htmlentities($_GET['msgErreur']) . '</div>';
        }
        ?>

        <p><a href="formLot.php" class="btn btn-primary rounded-0">Ajouter un lot</a></p>

        <div class="table-responsive">
            <table class="table align-middle bg-white">
                <thead>
                    <tr><th>Lot</th><th>Produits</th><th>Prix</th><th>Prix soldé</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php
                foreach (BD_lots_admin($conn) as $lot){
                    $id = (int) $lot['id_article'];
                    $nom = htmlentities($lot['nom_lot']);
                    $prix = number_format($lot['prix_vente'], 2, ',', ' ').' €';
                    $solde = (!empty($lot['prix_solde'])) ? number_format($lot['prix_solde'], 2, ',', ' ').' €' : '-';

                    echo '<tr>';
                    echo '<td>'.$nom.'</td>';
                    echo '<td>'.$lot['nb_produits'].'</td>';
                    echo '<td>'.$prix.'</td>';
                    echo '<td>'.$solde.'</td>';
                    echo '<td>';
                    echo '<a href="formLot.php?id='.$id.'" class="btn btn-primary btn-sm rounded-0">Modifier</a> ';
                    echo '<form method="POST" class="d-inline" onsubmit="return confirm(\'Supprimer définitivement ce lot ?\');">';
                    echo '<button type="submit" name="supprimer" value="'.$id.'" class="btn btn-outline-danger btn-sm rounded-0">Supprimer</button>';
                    echo '</form>';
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
