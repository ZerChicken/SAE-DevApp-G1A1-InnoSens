        
<?php 
require_once(__DIR__ . '/connectBd.php');
require_once(__DIR__ . '/interactionBD.php');
$arbreCategories = BD_trouver_arbre_categories($conn);

function afficher_menu_categories($categories, $racineSite) {
    echo '<div class="dropdown-menu">';
    foreach ($categories as $c) {
        $id = (int) $c['id_categorie'];
        $nom = htmlentities($c['nom_categorie']);
        $lien = $racineSite . 'visiteur/catalogue.php?id_cat=' . $id;

        if (!empty($c['enfants'])) {
            echo '<div class="dropdown-submenu">';
            echo '<a class="dropdown-item d-flex justify-content-between align-items-center" href="' . $lien . '">' . $nom . ' <span>&rsaquo;</span></a>';
            afficher_menu_categories($c['enfants'], $racineSite);
            echo '</div>';
        } else {
            echo '<a class="dropdown-item" href="' . $lien . '">' . $nom . '</a>';
        }
    }
    echo '</div>';
}
?>
<nav id="horizontalbar" class="navbar d-md-block ">
    <div class="collapse navbar-collapse" id="menuCentral">
        <ul class="navbar-nav mx-auto gap-3">
            <li class="nav-item dropdown">
                <a class="nav-link text-dark" href="<?= $racineSite ?>visiteur/catalogue.php">Nos produits</a>
                <?php afficher_menu_categories($arbreCategories, $racineSite); ?>
            </li>
            <li class="nav-item dropdown">
                <a class="nav-link text-dark" href="<?= $racineSite ?>visiteur/parfums.php">Nos parfums</a>
                <div class="dropdown-menu">
                    <a class="dropdown-item" href="<?= $racineSite ?>visiteur/parfums.php">Femme</a>
                    <a class="dropdown-item" href="<?= $racineSite ?>visiteur/parfums.php">Homme</a>
                    <a class="dropdown-item" href="<?= $racineSite ?>visiteur/parfums.php">Mixte</a>
                </div>
            </li>
            <li class="nav-item">
                <a class="nav-link text-dark" href="<?= $racineSite ?>client/parfumPerso.php">Parfum personnalisé</a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-dark" href="<?= $racineSite ?>visiteur/philosophie.php">Notre philosophie</a>
            </li>
        </ul>
    </div>
</nav>

<!-- Script JavaScript pour ajouter la classe 'active' -->
<script>
  // Récupère l'URL actuelle de la page
  const currentPage = window.location.pathname;

  // Sélectionne tous les liens du menu
  const navLinks = document.querySelectorAll('.nav-link');

  // Parcourt les liens et compare leur attribut 'href' avec l'URL actuelle
  navLinks.forEach(link => {
    if (link.getAttribute('href').split("/").pop() === currentPage.split("/").pop()) {
      link.classList.add('active');
    }
  });
</script>
