<?php
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

$nbParPage = 20;
$toutesLesActions = BD_actions_journal($conn);
$nbActions = count($toutesLesActions);

// Nombre de pages, arrondi au-dessus
$nbPages = ceil($nbActions / $nbParPage);

// Page demandée dans l'adresse, la première par défaut
$page = 1;
if (isset($_GET['page'])) {
    $page = (int) $_GET['page'];
}
// Si la page demandée n'existe pas, on revient à la première
if ($page < 1 || $page > $nbPages) {
    $page = 1;
}

// Nombre d'actions déjà affichées sur les pages d'avant
$debut = ($page - 1) * $nbParPage;

// On garde seulement les actions de la page demandée
$actions = array_slice($toutesLesActions, $debut, $nbParPage);

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="tableauBordAdmin.php" class="btn btn-primary btn-sm rounded-0">&larr; Tableau de bord</a>
        <h1 class="h3 mt-3 mb-4">Journal des actions</h1>

        <?php
        if (count($actions) > 0) {
            echo '<div class="table-responsive">';
            echo '<table class="table align-middle bg-white">';
            echo '<thead><tr><th>Date et heure</th><th>Administrateur</th><th>Action</th></tr></thead>';
            echo '<tbody>';
            foreach ($actions as $action) {
                $date = date('d/m/Y H:i', strtotime($action['date_action']));
                $admin = htmlentities($action['prenom'] . ' ' . $action['nom']);
                $description = htmlentities($action['description']);

                echo '<tr>';
                echo '<td>' . $date . '</td>';
                echo '<td>' . $admin . '</td>';
                echo '<td>' . $description . '</td>';
                echo '</tr>';
            }
            echo '</tbody>';
            echo '</table>';
            echo '</div>';

            // Les liens pour changer de page
            echo '<p>';
            if ($page > 1) {
                echo '<a href="journalActions.php?page=' . ($page - 1) . '">Page précédente</a> ';
            }
            echo 'Page ' . $page . ' sur ' . $nbPages;
            if ($page < $nbPages) {
                echo ' <a href="journalActions.php?page=' . ($page + 1) . '">Page suivante</a>';
            }
            echo '</p>';
        } else {
            echo '<p>Aucune action enregistrée</p>';
        }
        ?>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
