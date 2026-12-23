<?php
    require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
?>

<main role="main" class="flex-grow-1">
    <section id="hero" class="container-fluid p-0">
        <div class="row g-0 hero">
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center">
                <span class="hero-eyebrow">Mon Compte</span>
                <?php echo "<h1>Bienvenue, ".htmlentities($_SESSION['prenom'])." !</h1>";?>
                <a href="gestionProduits.php">Gérer les produits</a>
                <a href="gestionLots.php">Gérer les lots</a>
                <a href="gestionCategories.php">Gérer les catégories</a>
                <a href="gestionSttocks.php">Gérer les stocks</a>
                <a href="gestionCreations.php">Valider les créations</a>
                <a href="gestionCommandes.php">Gérer les commandes</a>
                <a href="gestionClients.php">Gérer les clients</a>
                <a href="gestionContenu.php">Gérer les pages</a>
                <a href="moderationAvis.php">Modérer les avis</a>
                <a href="journalActions.php">Journal des actions</a>
            </div>
        </div>

        <div class="row g-0 hero">
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center">
                <span class="hero-eyebrow">Déconnexion</span>
                <?php echo "<h2>A bientôt, ".htmlentities($_SESSION['prenom'])." !</h2>";?>
                <a href="deconnexionAdmin.php">Déconnexion</a>
            </div>
        </div>
    </section>

</main>

<?php
    require_once(__DIR__ . '/../include/footer.php');
?>