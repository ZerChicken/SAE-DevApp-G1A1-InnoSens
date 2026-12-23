<?php
require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');

$prenom = 'Client';
if (!empty($_SESSION['prenom'])) {
    $prenom = $_SESSION['prenom'];
}
?>

<main role="main" class="flex-grow-1 bg-light py-5">
    <div class="container">
        <div class="mb-4">
            <span class="hero-eyebrow">Mon Compte</span>
            <h1 class="h2 mt-1">Bienvenue, <?= htmlentities($prenom) ?> !</h1>
            <p class="text-muted mb-0">Gérez votre profil, votre sécurité, vos adresses et le suivi de vos commandes.</p>
        </div>

        <?php if (isset($_GET['msgSucces'])) { ?>
            <div class="alert alert-success rounded-0"><?= htmlentities($_GET['msgSucces']) ?></div>
        <?php } ?>
        <?php if (isset($_GET['msgErreur'])) { ?>
            <div class="alert alert-danger rounded-0"><?= htmlentities($_GET['msgErreur']) ?></div>
        <?php } ?>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card rounded-0 h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5">Mes informations</h2>
                        <p class="text-muted flex-grow-1">Modifiez votre nom, prénom, adresse e-mail ou numéro de téléphone.</p>
                        <a href="mesInformations.php" class="btn btn-primary rounded-0">Accéder à mes informations</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card rounded-0 h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5">Sécurité</h2>
                        <p class="text-muted flex-grow-1">Changez votre mot de passe en saisissant votre mot de passe actuel.</p>
                        <a href="mesInformations.php#securite" class="btn btn-outline-dark rounded-0">Modifier mon mot de passe</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card rounded-0 h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5">Mes adresses</h2>
                        <p class="text-muted flex-grow-1">Ajoutez, modifiez ou supprimez vos adresses de livraison et de facturation.</p>
                        <a href="mesAdresses.php" class="btn btn-outline-dark rounded-0">Gérer mes adresses</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card rounded-0 h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5">Mes commandes</h2>
                        <p class="text-muted flex-grow-1">Consultez l'historique, le statut et le détail de vos commandes.</p>
                        <a href="historiqueCommandes.php" class="btn btn-outline-dark rounded-0">Voir mes commandes</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card rounded-0 h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5">Mes favoris</h2>
                        <p class="text-muted flex-grow-1">Retrouvez les produits que vous avez ajoutés à vos favoris.</p>
                        <a href="favoris.php" class="btn btn-outline-dark rounded-0">Voir mes favoris</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card rounded-0 h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5">Mes parfums personnalisés</h2>
                        <p class="text-muted flex-grow-1">Retrouvez les parfums que vous avez créés et suivez leur validation.</p>
                        <a href="mesCreations.php" class="btn btn-outline-dark rounded-0">Voir mes créations</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
            <a href="../visiteur/catalogue.php">Découvrir le catalogue</a>
            <a href="deconnexion.php" class="btn btn-link text-danger text-decoration-none">Déconnexion</a>
        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>