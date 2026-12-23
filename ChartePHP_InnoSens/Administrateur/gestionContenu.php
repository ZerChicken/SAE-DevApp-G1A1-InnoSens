<?php
// US43 : liste des pages dont le contenu est modifiable
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

$pages = BD_pages($conn);

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="tableauBordAdmin.php" class="btn btn-primary btn-sm rounded-0">&larr; Tableau de bord</a>
        <h1 class="h3 mt-3 mb-4">Gestion des pages</h1>

        <?php
        if (isset($_GET['msgErreur'])) {
            echo '<div class="alert alert-danger rounded-0">' . htmlentities($_GET['msgErreur']) . '</div>';
        }
        ?>

        <p><a href="formPage.php" class="btn btn-primary rounded-0">Créer une page</a></p>

        <div class="table-responsive">
            <table class="table align-middle bg-white">
                <thead>
                    <tr><th>Page</th><th>Identifiant</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php
                foreach ($pages as $page) {
                    echo '<tr>';
                    echo '<td>' . htmlentities($page['titre']) . '</td>';
                    echo '<td>' . htmlentities($page['slug']) . '</td>';
                    echo '<td>';
                    echo '<a href="formContenu.php?id=' . $page['id_page'] . '" class="btn btn-primary btn-sm rounded-0">Modifier</a> ';
                    echo '<a href="' . $racineSite . lien_page($page) . '" class="btn btn-outline-secondary btn-sm rounded-0">Voir la page</a>';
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
