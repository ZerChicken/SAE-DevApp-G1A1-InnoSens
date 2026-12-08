<?php require_once(__DIR__ . '/include/head.php'); ?>
<?php require_once(__DIR__ . '/include/header.php'); ?>

<!-- contenu principal -->
<main role="main" class="container py-4 flex-grow-1">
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
    <!-- liste simple -->
    <ul class="list-group">
        <li class="list-group-item">Élément 1</li>
        <li class="list-group-item">Élément 2</li>
        <li class="list-group-item">Élément 3</li>
    </ul>
</main>

<?php require_once(__DIR__ . '/include/footer.php'); ?>
