<?php
// US43.2 : affiche une page créée par l'administrateur
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

$page = false;
if (isset($_GET['slug']) && is_string($_GET['slug'])) {
    $page = BD_page_par_slug($conn, $_GET['slug']);
}

// L'accueil et la philosophie ont leur propre fichier
if ($page && $page['page_fixe']) {
    header('Location: ' . $page['slug'] . '.php');
    exit();
}

if (!$page) {
    http_response_code(404);
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main role="main" class="flex-grow-1 py-5">
    <div class="container">
        <?php
        if (!$page) {
            echo '<h1 class="h3">Page introuvable</h1>';
            echo '<p><a href="accueil.php">Retour à l\'accueil</a></p>';
        } else {
            echo '<h1 class="mb-4">' . htmlentities($page['titre']) . '</h1>';
            foreach (BD_blocs_page($conn, $page['slug']) as $bloc) {
                if ($bloc['image'] !== null) {
                    echo '<img src="' . $racineSite . htmlentities($bloc['image']) . '" alt="' . htmlentities($bloc['texte_alternatif']) . '" class="img-fluid mb-4">';
                }
                // nl2br garde les retours à la ligne
                echo '<p>' . nl2br(htmlentities($bloc['texte'])) . '</p>';
            }
        }
        ?>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
