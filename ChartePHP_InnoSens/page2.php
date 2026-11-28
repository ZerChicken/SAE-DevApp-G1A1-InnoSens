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
            <h2>Tables et autres éléments</h2>
            <h3>Tableau</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">1</th>
                        <td>Jean Dupont</td>
                        <td>jean.dupont@example.com</td>
                        <td>Admin</td>
                    </tr>
                    <tr>
                        <th scope="row">2</th>
                        <td>Marie Curie</td>
                        <td>marie.curie@example.com</td>
                        <td>Utilisateur</td>
                    </tr>
                </tbody>
            </table>

            <h3>Listes</h3>
            <!-- Liste simple -->
            <ul class="list-group">
                <li class="list-group-item">Élément 1</li>
                <li class="list-group-item">Élément 2</li>
                <li class="list-group-item">Élément 3</li>
            </ul>
        </main>
    </div>
</div>

<!-- Pied de page & fin html -->
<?php require_once('./include/footer.php'); ?>