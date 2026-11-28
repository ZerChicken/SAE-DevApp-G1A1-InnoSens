<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InnoSens | Beauté naturelle</title>
    <!-- Polices -->
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500&family=Newsreader:ital,wght@0,400;1,400&display=swap" rel="stylesheet">
    <!-- Lien vers le fichier CSS de Bootstrap -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Lien vers le fichier CSS du thème Bootswatch -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootswatch/4.5.2/cerulean/bootstrap.min.css">
	<style>
			/* Couleurs de la marque InnoSens */
			:root {
				--inno-creme: #f7f3eb;
				--inno-sauge: #989c88;
				--inno-vert: #3a453c;
			}
			body { 
				background-color: #fff; 
				color: var(--inno-vert); 
				font-family: 'DM Sans', sans-serif; 
			}
			h1, h2, h3, h4, h5, h6 { 
				color: var(--inno-vert); 
				font-family: 'Newsreader', serif; 
				font-weight: 400; 
			}
			.bg-white { 
				background-color: #fff !important; 
			}
			.bg-light { 
				background-color: var(--inno-creme) !important; 
			}
			.nav-link { 
				font-family: 'DM Sans', sans-serif !important; 
				font-size: 0.8rem; 
			}
			.navbar-brand span.fs-3 { 
				font-family: 'Newsreader', serif !important; 
				font-size: 1.7rem; color: var(--inno-vert); 
			}
			.header-icons a { color: var(--inno-vert); margin-left: 1.1rem; }

			/* Hero accueil */
			.hero { 
				min-height: 420px; 
			}
			.hero-texte { 
				background-color: var(--inno-creme); 
				padding: 4rem 3.5rem !important; 
			}
			.hero-eyebrow { 
				font-size: 0.68rem; 
				letter-spacing: 2px; 
				text-transform: uppercase; 
			}
			.hero-texte h1 { 
				font-size: clamp(2rem, 3.6vw, 3.2rem); 
				line-height: 1.1; 
				margin: 1.5rem 0; 
			}
			.hero-texte h1 em { 
				font-style: italic; 
			}
			.hero-texte p.hero-desc { 
				color: var(--inno-sauge); 
				max-width: 380px; 
			}
			.hero-lien { 
				color: var(--inno-vert); 
				border-bottom: 1px solid var(--inno-vert); 
				margin-left: 1.5rem; font-size: 0.85rem; 
				text-decoration: none; 
				padding-bottom: 2px; 
			}
			.hero-lien:hover { 
				color: var(--inno-vert); 
				text-decoration: none; 
			}
			.hero-image { 
				background-color: #e9e4e0; 
				position: relative; 
				padding: 0; 
				overflow: hidden; 
			}
			.hero-image img { 
				width: 100%; 
				height: 100%; 
				object-fit: cover; 
				display: block; 
			}
			.hero-carte { 
				position: absolute; 
				left: 1.2rem; 
				right: 1.2rem; 
				bottom: 1.2rem; 
				background: var(--inno-creme); 
				padding: 1.2rem 1.5rem; 
			}
			.hero-carte small { 
				letter-spacing: 2px; 
				text-transform: uppercase; 
				font-size: 0.65rem; 
				color: var(--inno-sauge); 
			}
			.hero-carte h3 { 
				font-size: 1.4rem; 
				margin: 0.4rem 0 0; 
			}
			.bandeau-atouts { 
				border-bottom: 1px solid #eee; 
				font-size: 0.78rem; 
			}

			.text-dark, .navbar-brand, .nav-link { 
				color: var(--inno-vert) !important; 
			}
			.text-muted { 
				color: var(--inno-sauge) !important; 
			}
			.nav-link.active { 
				border-bottom: 2px solid var(--inno-sauge); 
			}
			.bg-white, .bg-light, .btn-primary { 
				background-image: none !important; 
			}
			section.bg-light { 
				background-color: var(--inno-sauge) !important; 
			}
			section.bg-light h1, section.bg-light h2, section.bg-light p { color: var(--inno-creme); }
			.btn-primary { 
				background-color: var(--inno-vert); 
				border-color: var(--inno-vert); 
				color: var(--inno-creme); 
			}
			.btn-primary:hover, .btn-primary:focus { 
				background-color: var(--inno-sauge); 
				border-color: var(--inno-sauge);
				color: var(--inno-vert); 
			}
			.card { 
				background-color: #fff; 
				border-color: var(--inno-sauge); 
			}
			footer.bg-dark { 
				background-color: var(--inno-vert) !important; 
				color: var(--inno-creme) !important; 
			}
			/* Centrer les tableaux et leur contenu */
			table {
				margin-left: auto;
				margin-right: auto;
				/* optionnel : limiter la largeur pour un rendu plus propre */
				width: auto;
			}
			table, th, td {
				text-align: center !important;
				vertical-align: middle !important;
			}
			/* Centrer les images et blocs à l'intérieur des cellules */
			table td img, table td .img, table td .centered {
				display: block;
				margin-left: auto;
				margin-right: auto;
			}
	 </style>
 </head>