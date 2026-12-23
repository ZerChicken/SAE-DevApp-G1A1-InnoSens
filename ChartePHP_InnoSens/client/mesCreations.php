<?php require_once(__DIR__ . '/../include/verifConnexion.php'); 
      require_once(__DIR__ . '/../include/head.php'); 
      require_once(__DIR__ . '/../include/header.php'); 
      require_once(__DIR__ . '/../include/connectBd.php');
      require_once(__DIR__ . '/../include/interactionBD.php');?>

<?php
function trouver_couleur($statut){
    switch ($statut){ 
        case 'validée' : return "success";
        case 'refusée' : return "danger";
        default : return "warning";
    }
}
?>

<main role="main" class="container py-4 flex-grow-1">
    <h2>Mes créations</h2>
    <?php if (isset($_GET['enregistre'])) echo '<div class="alert alert-secondary rounded-0">Création enregistrée, à valider par la marque.</div>'; ?>
    <?php
    if (!empty($_SESSION['msgPanier'])) {
        echo '<div class="alert alert-info rounded-0">'.htmlentities($_SESSION['msgPanier']).' <a href="../visiteur/panier.php">Voir le panier</a></div>';
        unset($_SESSION['msgPanier']);
    }
    ?>
    <table class="table">
        <tr><th>Nom</th><th>Date</th><th>Format</th><th>Prix</th><th>Statut</th><th></th></tr>
        <?php
        $idClient = BD_id_client($conn, $_SESSION['email']);
        foreach (BD_creations_client($conn, $idClient) as $creation) {
            $statut = $creation['statut_validation'];
            $format = $creation['format_contenance'];
            $prix = $creation['prix_creation'];
            $date = date('d/m/Y', strtotime($creation['date_creation']));
            $nom = htmlentities($creation['nom_creation']);
            $couleur = trouver_couleur($statut);
            $commander = '';
            if ($statut === 'validée') {
                $commander = '<form method="POST" action="../visiteur/ajoutPanier.php" class="m-0"><input type="hidden" name="id_article" value="'.$creation['id_article'].'"><button type="submit" class="btn btn-sm btn-primary rounded-0">Ajouter au panier</button></form>';
            }
            echo '<tr><td>'.$nom.'</td><td>'.$date.'</td><td>'.$format.'</td><td>'.$prix.' €</td><td><span class="badge text-bg-'.$couleur.'">'.$statut.'</span></td><td>'.$commander.'</td></tr>';
        }
        ?>
    </table>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
