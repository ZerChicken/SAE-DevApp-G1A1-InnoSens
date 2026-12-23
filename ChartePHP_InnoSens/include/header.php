<?php
// Nombre d'articles dans le panier
$nbArticlesPanier = 0;
if (isset($_SESSION['panier'])) {
    // Le panier contient les quantités de chaque article : on les additionne
    $nbArticlesPanier = array_sum($_SESSION['panier']);
}
?>

<body class="d-flex flex-column min-vh-100">
    <header>
        <nav class="navbar navbar-expand-lg navbar-light bg-white py-3">
            <div class="container">
            
            <a class="navbar-brand d-flex flex-column " href="<?= $racineSite ?>visiteur/accueil.php">
                <span class="fs-3">InnoSens</span>
                <small class="text-muted brand-baseline">BEAUTÉ NATURELLE</small>
            </a>

            <!-- Bouton mobile -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuCentral">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Menu de navigation -->
            <?php include __DIR__ . '/menu.php'; ?>

            <!--  icônes recherche / compte / favoris / panier -->
            <div class="header-icons d-flex align-items-center">
                <a href="<?php echo $racineSite; ?>visiteur/catalogue.php#recherche" aria-label="Rechercher"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></a>
                <a href="<?= $racineSite ?>formConnexion.php" aria-label="Compte"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></a>
                <a href="<?php echo $racineSite; ?>client/favoris.php" class="icone-favoris" aria-label="Favoris"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-8-5-8-11a5 5 0 0 1 8-3 5 5 0 0 1 8 3c0 6-8 11-8 11z"/></svg>
                    <?php
                    // Le nombre de favoris est affiché seulement si le client est connecté
                    if (isset($_SESSION['email'])) {
                        $idClientConnecte = BD_id_client($conn, $_SESSION['email']);
                        echo '<span class="nombre-favoris">' . BD_nb_favoris($conn, $idClientConnecte) . '</span>';
                    }
                    ?>
                </a>
                <a href="<?php echo $racineSite; ?>visiteur/panier.php" class="icone-panier" aria-label="Panier">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 8h14l1 13H4z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                    <?php
                    // Le nombre est affiché seulement si le panier n'est pas vide
                    if ($nbArticlesPanier > 0) {
                        echo '<span class="nombre-panier">' . $nbArticlesPanier . '</span>';
                    }
                    ?>
                </a>
            </div>

            </div>
        </nav>
    </header>