<!-- partie html & head -->
<?php require_once('./include/head.php'); ?>

<!-- partie body -->
<?php require_once('./include/header.php'); ?>

<!-- Conteneur principal -->
<div class="container-fluid flex-grow-1">
    <div class="row">

        <!-- partie menu -->
        <?php require_once('./include/menu.php'); ?>

        <!-- partie contenu principal -->
        <main role="main" class="col-md-9 ms-sm-auto col-lg-10 px-4">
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
            <div class="card" style="width: 18rem;">
                <img src="https://via.placeholder.com/150" class="card-img-top" alt="Image de la carte">
                <div class="card-body">
                    <h5 class="card-title">Titre de la carte</h5>
                    <p class="card-text">Ceci est un exemple de carte avec du texte pour démontrer les composants Bootstrap.</p>
                    <a href="#" class="btn btn-primary">En savoir plus</a>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Pied de page & fin html -->
<?php require_once('./include/footer.php'); ?>