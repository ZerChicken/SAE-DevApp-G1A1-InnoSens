<!-- Pied de page & scripts Bootstrap -->
<?php
    // Bandeau de cookies (US05) et lien pour modifier son choix
    require_once(__DIR__ . '/bandeauCookies.php');
    $lienCookies = $_SERVER['REQUEST_URI'] . (strpos($_SERVER['REQUEST_URI'], '?') === false ? '?' : '&') . 'gererCookies=1';

    // US43 : liens vers les pages créées par l'administrateur
    require_once(__DIR__ . '/connectBd.php');
    require_once(__DIR__ . '/interactionBD.php');
    $liensPages = '';
    $titresPages = [];
    foreach (BD_pages($conn) as $pageSite) {
        if (!$pageSite['page_fixe']) {
            $liensPages = $liensPages . ' · <a href="' . $racineSite . lien_page($pageSite) . '" class="text-white">' . htmlentities($pageSite['titre']) . '</a>';
            $titresPages[] = $pageSite['titre'];
        }
    }
    // Ces pages n'existent pas encore : on affiche leur nom sans lien, jusqu'à ce que l'administrateur les crée
    foreach (['Mentions légales', 'Confidentialité', 'CGV'] as $titreAttendu) {
        if (!in_array($titreAttendu, $titresPages)) {
            $liensPages = $liensPages . ' · ' . $titreAttendu;
        }
    }
?>

<footer class="bg-dark text-white text-center py-1 mt-auto">
    <div class="container">
        <p class="mb-0">&copy;  2026 InnoSens · <a href="<?php echo $racineSite; ?>visiteur/philosophie.php" class="text-white">Notre philosophie</a><?php echo $liensPages; ?> · <a href="<?php echo htmlentities($lienCookies); ?>" class="text-white">Gérer mes cookies</a></p>
    </div>
</footer>

<!-- Scripts JavaScript de Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>