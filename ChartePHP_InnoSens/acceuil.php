<!-- partie html & head -->
<?php require_once('./include/head.php'); ?>

<!-- partie body (header + menu) -->
<?php require_once('./include/header.php'); ?>

<!-- Conteneur principal -->
<main role="main" class="flex-grow-1">

    <!-- header de l'acceuil -->
    <section id="hero" class="container-fluid p-0">
        <div class="row no-gutters hero">
            <!-- Colonne texte -->
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center">
                <span class="hero-eyebrow">L'essentiel, inspiré par la nature</span>
                <h1>La beauté naturelle,<br><em>à fleur de peau.</em></h1>
                <p class="hero-desc">Des parfums singuliers, des soins délicats et un maquillage pensé pour révéler votre beauté.</p>
                <div class="d-flex align-items-center mb-4">
                    <a href="page1.php" class="btn btn-primary rounded-0 px-4 py-3">Découvrir la collection</a>
                    <a href="page3.php" class="hero-lien">Notre philosophie →</a>
                </div>
                <small style="color: var(--inno-sauge);">✻ Des rituels de beauté inspirés par la nature</small>
            </div>
            <!--  image -->
            <div class="col-lg-6 hero-image">
                <img src="" alt="Produits InnoSens">
                <div class="hero-carte">
                    <small>Les rituels InnoSens</small>
                    <h3>Prendre soin de soi.</h3>
                </div>
            </div>
        </div>
        <!-- bandeau d'atouts -->
        <div class="bandeau-atouts d-flex flex-wrap justify-content-center py-3">
            <span class="mx-4">✻ Une beauté inspirée du végétal</span>
            <span class="mx-4">◇ Des compositions détaillées</span>
            <span class="mx-4">♁ Des rituels pour chacun</span>
            <span class="mx-4">♡ Une approche plus responsable</span>
        </div>
    </section>

</main>

<!-- Pied de page & fin html -->
<?php require_once('./include/footer.php'); ?>
