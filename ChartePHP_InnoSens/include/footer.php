<!-- Pied de page & scripts Bootstrap -->
<?php
    // Bandeau de cookies (US05) et lien pour modifier son choix
    require_once(__DIR__ . '/bandeauCookies.php');
    $lienCookies = $_SERVER['REQUEST_URI'] . (strpos($_SERVER['REQUEST_URI'], '?') === false ? '?' : '&') . 'gererCookies=1';
?>

<footer class="bg-dark text-white text-center py-1 mt-auto">
    <div class="container">
        <p class="mb-0">&copy;  2026 InnoSens · <a href="<?php echo $racineSite; ?>visiteur/philosophie.php" class="text-white">Notre philosophie</a> · Mentions légales · Confidentialité · CGV · <a href="<?php echo htmlentities($lienCookies); ?>" class="text-white">Gérer mes cookies</a></p>
    </div>
</footer>

<!-- Scripts JavaScript de Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>