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
            <h2>Boutons et autres composants</h2>

            <h3>Boutons</h3>
            <!-- Exemple de différents types de boutons -->
            <button type="button" class="btn btn-primary">Bouton Primaire</button>
            <button type="button" class="btn btn-secondary">Bouton Secondaire</button>
            <button type="button" class="btn btn-success">Bouton Succès</button>
            <button type="button" class="btn btn-danger">Bouton Danger</button>
            <button type="button" class="btn btn-warning">Bouton Avertir</button>
            <button type="button" class="btn btn-info">Bouton Information</button>
            <button type="button" class="btn btn-light">Bouton Clair</button>
            <button type="button" class="btn btn-dark">Bouton Foncé</button>

            <h3>Alertes</h3>
            <!-- Exemple d'alertes de différents types -->
            <div class="alert alert-primary" role="alert">
                Ceci est une alerte primaire
            </div>
            <div class="alert alert-secondary" role="alert">
                Ceci est une alerte secondaire
            </div>
            <div class="alert alert-success" role="alert">
                Ceci est une alerte de succès
            </div>
            <div class="alert alert-danger" role="alert">
                Ceci est une alerte de danger
            </div>
            <div class="alert alert-warning" role="alert">
                Ceci est une alerte d'avertissement
            </div>
            <div class="alert alert-info" role="alert">
                Ceci est une alerte d'information
            </div>
            <div class="alert alert-light" role="alert">
                Ceci est une alerte légère
            </div>
            <div class="alert alert-dark" role="alert">
                Ceci est une alerte sombre
            </div>
        </main>

    </div>
</div>

<!-- Pied de page & fin html -->
<?php require_once('./include/footer.php'); ?>