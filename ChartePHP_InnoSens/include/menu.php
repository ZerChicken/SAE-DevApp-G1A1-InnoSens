        <!-- Menu vertical sur la gauche -->
        <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
            <div class="position-sticky">
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"> Accueil </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="page1.php"> Page 1 </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="page2.php"> Page 2 </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="page3.php"> Page 3 </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="page4.php"> Page 4 </a>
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