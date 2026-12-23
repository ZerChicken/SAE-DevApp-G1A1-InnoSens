<?php
    require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    if (isset($_POST['id_article'], $_POST['statut']) && in_array($_POST['statut'], ['validée', 'refusée'], true)) {
        $idArticle = (int) $_POST['id_article'];
        if (BD_changer_statut_creation($conn, $idArticle, $_POST['statut'])) {
            BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Création '.$_POST['statut'], 'article n°'.$idArticle);
        }
        header('Location: gestionCreations.php');
        exit();
    }

    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
?>

<main role="main" class="container py-4 flex-grow-1">
    <h2>Valider les créations</h2>
    <table class="table">
        <tr><th>Client</th><th>Nom</th><th>Composition</th><th>Format</th><th>Prix</th><th>Statut</th><th>Action</th></tr>
        <?php
        foreach (BD_toutes_creations($conn) as $creation) {
            $action = '';
            if ($creation['statut_validation'] === 'à valider') {
                $action = '<form method="POST" class="m-0"><input type="hidden" name="id_article" value="'.$creation['id_article'].'">'
                    .'<button type="submit" name="statut" value="validée" class="btn btn-sm btn-outline-success rounded-0">Valider</button> '
                    .'<button type="submit" name="statut" value="refusée" class="btn btn-sm btn-outline-danger rounded-0">Refuser</button></form>';
            }
            echo '<tr><td>'.htmlentities($creation['email']).'</td><td>'.htmlentities($creation['nom_creation']).'</td><td>'.htmlentities($creation['composition']).'</td><td>'.$creation['format_contenance'].'</td><td>'.$creation['prix_creation'].' €</td><td>'.$creation['statut_validation'].'</td><td>'.$action.'</td></tr>';
        }
        ?>
    </table>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
