        <!-- Menu de navigation horizontal -->
        <nav id="horizontalbar" class="navbar d-md-block ">
            <div class="collapse navbar-collapse" id="menuCentral">
                <ul class="navbar-nav mx-auto gap-3">
                    <li class="nav-item">
                        <a class="nav-link text-dark" href="<?= $racineSite ?>visiteur/catalogue.php">Nos produits</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link text-dark" href="<?= $racineSite ?>visiteur/parfums.php">Nos parfums</a>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="#">Femme</a>
                            <a class="dropdown-item" href="#">Homme</a>
                            <a class="dropdown-item" href="#">Mixte</a>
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
