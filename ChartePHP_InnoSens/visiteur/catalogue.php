<?php require_once(__DIR__ . '/../include/head.php'); 
      require_once(__DIR__ . '/../include/header.php'); ?>

<?php
    if (!isset($_GET["categorie"])){
        $categorie = htmlentities($_GET["categorie"]);

        $stmt = $conn->prepare("SELECT * FROM Categorie WHERE nom_categorie=?");
        $res = $stmt->execute([$categorie]);

        $id = $res->fetch();
    }

?>

<!-- contenu principal -->
<main role="main" class="container py-4 flex-grow-1">
    <h2>Nos produits</h2>
</main>


<?php require_once(__DIR__ . '/../include/footer.php'); ?>