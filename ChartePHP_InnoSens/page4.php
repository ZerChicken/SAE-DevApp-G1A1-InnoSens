<!-- partie html & head -->
<?php require_once(__DIR__ . '/include/head.php'); ?>

<!-- partie body -->
<?php require_once(__DIR__ . '/include/header.php'); ?>

<!-- partie contenu principal -->
<main role="main" class="container py-4 flex-grow-1">
    <h2>Grille et cartes</h2>

    <h3>Grille</h3>
    <div class="row">
        <div class="col-md-4">
            <div class="p-3 border bg-light">Colonne 1</div>
        </div>
        <div class="col-md-4">
            <div class="p-3 border bg-light">Colonne 2</div>
        </div>
        <div class="col-md-4">
            <div class="p-3 border bg-light">Colonne 3</div>
        </div>
    </div>

    <h3>Cartes</h3>
    <!-- Carte Bootstrap -->
    <div class="card carte-exemple">
        <img src="images/produit.svg" class="card-img-top" alt="Image de la carte">
        <div class="card-body">
            <h5 class="card-title">Titre de la carte</h5>
            <p class="card-text">Ceci est un exemple de carte avec du texte pour démontrer les composants Bootstrap.</p>
            <a href="#" class="btn btn-primary">En savoir plus</a>
        </div>
    </div>
</main>

<!-- Pied de page & fin html -->
<?php require_once(__DIR__ . '/include/footer.php'); ?>
