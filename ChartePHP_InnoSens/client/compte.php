<?php require_once(__DIR__ . '/../include/verifConnexion.php'); 
      require_once(__DIR__ . '/../include/head.php'); 
      require_once(__DIR__ . '/../include/header.php'); ?>

<main role="main" class="flex-grow-1">
    <section id="hero" class="container-fluid p-0">
        <div class="row g-0 hero">
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center">
                <span class="hero-eyebrow">Mon Compte</span>
                <?php echo "<h1>Bienvenue, ".htmlentities($_SESSION['prenom'])." !</h1>";?>
                <p class="hero-desc">Envie de se ressourcer ? Trouvez le naturel qui vous correspond : <a href="../visiteur/catalogue.php">Nos Produits</a></p>
                <a href="mesInformations.php">Mes informations et sécurité</a>
                <a href="mesAdresses.php">Mes adresses</a>
                <a href="historiqueCommandes.php">Mes commandes</a>
            </div>
        </div>

        <div class="row g-0 hero">
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center">
                <span class="hero-eyebrow">Déconnexion</span>
                <?php echo "<h2>A bientôt, ".htmlentities($_SESSION['prenom'])." !</h2>";?>
                <a href="deconnexion.php">Déconnexion</a>
            </div>
        </div>
    </section>

</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
