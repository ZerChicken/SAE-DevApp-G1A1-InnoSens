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

            <!--  icônes recherche / compte / favoris -->
            <div class="header-icons d-flex align-items-center">
                <a href="#" aria-label="Rechercher"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></a>
                <a href="<?= $racineSite ?>formConnexion.php" aria-label="Compte"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></a>
                <a href="#" aria-label="Favoris"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-8-5-8-11a5 5 0 0 1 8-3 5 5 0 0 1 8 3c0 6-8 11-8 11z"/></svg></a>
            </div>

            </div>
        </nav>
    </header>