        <!-- Menu vertical sur la gauche -->
        <nav id="horizontalbar" class="navbar d-md-block ">
            <div class="collapse navbar-collapse" id="menuCentral">
                <ul class="navbar-nav mx-auto gap-3">
                    <li class="nav-item">
                        <a class="nav-link text-dark" style="font-family: serif;" href="index.php">Nos produits</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-dark" style="font-family: serif;" href="page1.php">Nos parfums</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-dark" style="font-family: serif;" href="page2.php">Parfum personnalisé</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-dark" style="font-family: serif;" href="page3.php">Notre philosophie</a>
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
    if (link.getAttribute('href') === currentPage.split("/").pop()) {
      link.classList.add('active');
    }
  });
</script>