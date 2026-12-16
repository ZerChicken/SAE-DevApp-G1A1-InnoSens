        <!-- Menu de navigation horizontal -->
        <nav id="horizontalbar" class="navbar d-md-block ">
            <div class="collapse navbar-collapse" id="menuCentral">
                <ul class="navbar-nav mx-auto gap-3">
                    <li class="nav-item dropdown">
                        <a class="nav-link text-dark" href="<?= $racineSite ?>visiteur/catalogue.php">Nos produits</a>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="<?= $racineSite ?>visiteur/catalogue.php?categorie=Maquillage">Maquillage</a>
                            <a class="dropdown-item" href="<?= $racineSite ?>visiteur/catalogue.php?categorie=Parfums">Parfums</a>
                            <a class="dropdown-item" href="<?= $racineSite ?>visiteur/catalogue.php?categorie=SoinsPeau">Soins de la peau</a>
                            <a class="dropdown-item" href="<?= $racineSite ?>visiteur/catalogue.php?categorie=Accessoires">Accessoires</a>
                            <a class="dropdown-item" href="<?= $racineSite ?>visiteur/catalogue.php?categorie=SoinsCapillaires">Soins capillaires</a>
                        </div>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link text-dark" href="<?= $racineSite ?>visiteur/parfums.php">Nos parfums</a>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href=<?= $racineSite ?>visiteur/parfums.php">Femme</a>
                            <a class="dropdown-item" href=<?= $racineSite ?>visiteur/parfums.php">Homme</a>
                            <a class="dropdown-item" href=<?= $racineSite ?>visiteur/parfums.php">Mixte</a>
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
