<?php
    // Page Notre philosophie : US07 - les valeurs de la marque InnoSens
    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
?>

<main role="main" class="flex-grow-1">
    <!-- Introduction -->
    <section class="container-fluid p-0">
        <div class="row g-0 hero">
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center">
                <span class="hero-eyebrow">Notre philosophie</span>
                <h1>Prendre soin de soi,<br><em>naturellement.</em></h1>
                <p class="hero-desc">InnoSens imagine des parfums, des soins et un maquillage inspirés par la nature, pour une beauté simple, sincère et respectueuse.</p>
            </div>
            <div class="col-lg-6 hero-image">
                <img src="../images/coffrets/soin/lot_routine-visage-hydratation.webp" alt="Crème de jour, crème de nuit et exfoliant doux InnoSens posés sur un fond clair">
            </div>
        </div>
    </section>

    <!-- Nos engagements -->
    <section class="container py-5">
        <h2 class="text-center mb-5">Nos engagements</h2>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="h-100 p-4 bg-light">
                    <p class="hero-eyebrow mb-2">✻ Le végétal</p>
                    <h3 class="h5">Une beauté inspirée de la nature</h3>
                    <p class="mb-0 text-muted">Nos formules privilégient les ingrédients d'origine naturelle et les extraits de plantes, choisis pour leur douceur sur la peau et les cheveux.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="h-100 p-4 bg-light">
                    <p class="hero-eyebrow mb-2">◇ La transparence</p>
                    <h3 class="h5">Des compositions détaillées</h3>
                    <p class="mb-0 text-muted">La liste complète des ingrédients est donnée sur chaque fiche produit, pour que chacun sache ce qu'il applique sur sa peau.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="h-100 p-4 bg-light">
                    <p class="hero-eyebrow mb-2">♁ Les rituels</p>
                    <h3 class="h5">Des gestes pour chacun</h3>
                    <p class="mb-0 text-muted">Teintes, contenances et types de peau ou de cheveux : nos produits se déclinent pour s'adapter à vos besoins et à vos envies.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="h-100 p-4 bg-light">
                    <p class="hero-eyebrow mb-2">♡ La responsabilité</p>
                    <h3 class="h5">Une approche plus responsable</h3>
                    <p class="mb-0 text-muted">Peignes et brosses en bois, trousse en coton biologique : nous avançons pas à pas vers une beauté plus durable.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Les parfums -->
    <section class="container-fluid p-0">
        <div class="row g-0 hero">
            <div class="col-lg-6 hero-image order-lg-1 order-2">
                <img src="../images/parfums/mixtes/eau-de-parfum-ambre-doux_50-ml.webp" alt="Flacon de l'eau de parfum Ambre doux InnoSens en 50 ml">
            </div>
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center order-lg-2 order-1">
                <span class="hero-eyebrow">Le coeur de la collection</span>
                <h2 class="my-3">Des parfums élaborés à Grasse</h2>
                <p class="hero-desc">Nos eaux de parfum d'origine naturelle sont composées à Grasse, berceau de la parfumerie. Chaque création raconte une émotion : la fraîcheur d'un matin, la chaleur d'un bois ou la douceur d'une fleur.</p>
                <div class="d-flex align-items-center mt-3">
                    <a href="catalogue.php" class="btn btn-primary rounded-0 px-4 py-3">Découvrir la collection</a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
