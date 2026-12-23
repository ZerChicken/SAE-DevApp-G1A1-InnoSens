<?php
    // Page Notre philosophie : US07 - les valeurs de la marque InnoSens
    // Les textes et les images sont modifiables par l'administrateur (US43)
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    $blocs = BD_blocs_page($conn, 'philosophie');
    $hautDePage = $blocs[1];
    $engagements = [$blocs[2], $blocs[3], $blocs[4], $blocs[5]];
    $parfums = $blocs[6];

    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
?>

<main role="main" class="flex-grow-1">
    <!-- Introduction -->
    <section class="container-fluid p-0">
        <div class="row g-0 hero">
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center">
                <span class="hero-eyebrow"><?php echo htmlentities($hautDePage['sur_titre']); ?></span>
                <h1><?php echo titre_en_deux_lignes($hautDePage['titre']); ?></h1>
                <p class="hero-desc"><?php echo nl2br(htmlentities($hautDePage['texte'])); ?></p>
            </div>
            <div class="col-lg-6 hero-image">
                <img src="<?php echo $racineSite . htmlentities($hautDePage['image']); ?>" alt="<?php echo htmlentities($hautDePage['texte_alternatif']); ?>">
            </div>
        </div>
    </section>

    <!-- Nos engagements -->
    <section class="container py-5">
        <h2 class="text-center mb-5">Nos engagements</h2>
        <div class="row g-4">
            <?php
            foreach ($engagements as $engagement) {
                echo '<div class="col-md-6 col-lg-3">';
                echo '<div class="h-100 p-4 bg-light">';
                echo '<p class="hero-eyebrow mb-2">' . htmlentities($engagement['sur_titre']) . '</p>';
                echo '<h3 class="h5">' . htmlentities($engagement['titre']) . '</h3>';
                echo '<p class="mb-0 text-muted">' . nl2br(htmlentities($engagement['texte'])) . '</p>';
                echo '</div>';
                echo '</div>';
            }
            ?>
        </div>
    </section>

    <!-- Les parfums -->
    <section class="container-fluid p-0">
        <div class="row g-0 hero">
            <div class="col-lg-6 hero-image order-lg-1 order-2">
                <img src="<?php echo $racineSite . htmlentities($parfums['image']); ?>" alt="<?php echo htmlentities($parfums['texte_alternatif']); ?>">
            </div>
            <div class="col-lg-6 hero-texte d-flex flex-column justify-content-center order-lg-2 order-1">
                <span class="hero-eyebrow"><?php echo htmlentities($parfums['sur_titre']); ?></span>
                <h2 class="my-3"><?php echo nl2br(htmlentities($parfums['titre'])); ?></h2>
                <p class="hero-desc"><?php echo nl2br(htmlentities($parfums['texte'])); ?></p>
                <div class="d-flex align-items-center mt-3">
                    <a href="catalogue.php" class="btn btn-primary rounded-0 px-4 py-3">Découvrir la collection</a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
