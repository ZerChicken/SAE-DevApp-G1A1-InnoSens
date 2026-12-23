<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Fiche produit : US14-fiche détaillée et US15-choix d'une variante
// Exemple : ficheProduit.php?id=2&variante=4
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

//  Paramètre de l'id du produit de l'URL 
$idProduit = 0;
if (isset($_GET['id'])) {
    $idProduit = (int) $_GET['id'];
}

$idVariante = 0;
if (isset($_GET['variante'])) {
    $idVariante = (int) $_GET['variante'];
}

// Le produit et sa catégorie 
$req = $conn->prepare("SELECT TP.*, C.nom_categorie
                       FROM Type_Produit TP LEFT JOIN Categorie_Produit CP ON CP.id_type_produit = TP.id_type_produit
                                            LEFT JOIN Categorie C ON C.id_categorie = CP.id_categorie
                       WHERE TP.id_type_produit = :id");
$req->execute(['id' => $idProduit]);
$produit = $req->fetch(PDO::FETCH_ASSOC);

// Toutes les variantes du produit 
$req = $conn->prepare("SELECT * FROM Variante_Produit WHERE id_type_produit = :id ORDER BY id_article");
$req->execute(['id' => $idProduit]);
$variantes = $req->fetchAll(PDO::FETCH_ASSOC);

// Produit inconnu ou retiré de la vente : message d'erreur et fin de la page
if (!$produit || !$variantes || !$produit['actif']) {
    http_response_code(404);
    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
    echo '<main class="container py-5 flex-grow-1"><h1>Produit introuvable</h1><a href="catalogue.php">Retour aux produits</a></main>';
    require_once(__DIR__ . '/../include/footer.php');
    exit();
}

//  La variante choisie on prends la première par défaut
$variante = $variantes[0];
$idChoisi = 0;   // 0 = aucune variante sélectionnée
foreach ($variantes as $v) {
    if ($v['quantite'] > 0) {
        // Première disponible, ou celle demandée dans l'URL
        if ($idChoisi == 0 || $v['id_article'] == $idVariante) {
            $variante = $v;
            $idChoisi = $v['id_article'];
        }
    }
}

// Les photos de la variante, la principale en premier 
$req = $conn->prepare("SELECT chemin_photo, alt_photo FROM Photos
                       WHERE id_variante = :id ORDER BY photo_principale DESC, id_photo");
$req->execute(['id' => $variante['id_article']]);
$photos = $req->fetchAll(PDO::FETCH_ASSOC);

// Le badge (Nouveautés, Soldes, ...) 
$req = $conn->prepare("SELECT R.nom_regroupement
                       FROM Regroupement R INNER JOIN Produit_Regroupement PR ON PR.id_regroupement = R.id_regroupement
                       WHERE PR.id_type_produit = :id");
$req->execute(['id' => $idProduit]);
$badge = $req->fetchColumn();

//  La note moyenne 
$req = $conn->prepare("SELECT COUNT(*) AS nb, AVG(note) AS moyenne FROM Avis
                       WHERE id_type_produit = :id AND masque = FALSE");
$req->execute(['id' => $idProduit]);
$avis = $req->fetch(PDO::FETCH_ASSOC);

// La liste des avis, du plus récent au plus ancien
$req = $conn->prepare("SELECT A.*, C.prenom
                       FROM Avis A INNER JOIN Client C ON C.id_client = A.id_client
                       WHERE A.id_type_produit = :id AND A.masque = FALSE
                       ORDER BY A.date_avis DESC, A.id_avis DESC");
$req->execute(['id' => $idProduit]);
$listeAvis = $req->fetchAll(PDO::FETCH_ASSOC);

// Les photos déposées par les clients, sauf celles des avis masqués
$req = $conn->prepare("SELECT P.id_avis, P.chemin_photo, P.alt_photo
                       FROM Photos P INNER JOIN Avis A ON A.id_avis = P.id_avis
                       WHERE A.id_type_produit = :id AND A.masque = FALSE
                       ORDER BY A.date_avis DESC, A.id_avis DESC, P.id_photo");
$req->execute(['id' => $idProduit]);
$photosAvis = $req->fetchAll(PDO::FETCH_ASSOC);

// On vérifie si le client connecté a déjà ce produit en favori
$estFavori = false;
if (isset($_SESSION['email'])) {
    $idClient = BD_id_client($conn, $_SESSION['email']);
    $estFavori = BD_est_favori($conn, $idClient, $idProduit);
}

//  Le prix, avec la solde éventuelle 
$prixFinal = $variante['prix_initial'] * (1 - $variante['pourcentage_solde'] / 100);

//  Les couleurs des pastilles 
$couleurs = [
    'Noir intense' => '#1f1c1b', 'Brun profond' => '#6b4432', 'Sable doré' => '#d9b485',
    'Terre cuivrée' => '#b96f4a', 'Rose pétale' => '#dc9a9c', 'Corail doux' => '#e58b73',
    'Pêche' => '#f0b08c', 'Clair' => '#efd3b8', 'Medium' => '#d9ae87', 'Hâlé' => '#b98359',
    'Ivoire' => '#f3e6d2', 'Beige' => '#dfc0a0', 'Noisette' => '#a87650',
    'Porcelaine' => '#f4dfcd', 'Beige sable' => '#dcb995', 'Caramel' => '#b07a4b',
    'Nacre dorée' => '#ead2a0', 'Rosé perlé' => '#e9c3bd', 'Nude' => '#c99a84',
    'Rose thé' => '#cf8580', 'Brique' => '#9c4a3a', 'Blond' => '#c6a273',
    'Châtain' => '#7d5a41', 'Brun' => '#4c3529', 'Vert sauge' => '#989c88',
    // Teintes du jeu de données InnoSens
    'Noir' => '#1f1c1b', 'Framboise' => '#b5385a', 'Médium' => '#d9ae87', 'Doré' => '#c99a63',
    'Beige naturel' => '#dcb995', 'Ambre' => '#b9834f', 'Moka' => '#6f4a35',
    'Champagne' => '#ecd9b9', 'Or rose' => '#dda58f', 'Rose ancien' => '#b97a78',
    'Rouge brique' => '#9c3f30', 'Sauge' => '#989c88'
];

// On récupère la partie description dans le nom du produit "Bronzer crème - Terre cuivrée" devient "Terre cuivrée"
function nomSansNomProduit($nomVariante)
{
    $morceaux = explode(' - ', $nomVariante, 2);
    if (isset($morceaux[1])) {
        return $morceaux[1];
    }
    return $nomVariante;
}

// Nom et contenance, sans répétition : "Cheveux secs 250 ml", mais "30 ml" et pas "30 ml 30 ml"
function nomAvecContenance($variante)
{
    $nom = nomSansNomProduit($variante['nom_variante']);
    if ($nom == $variante['contenance_taille']) { return $nom;}
    return $nom . ' ' . $variante['contenance_taille'];
}

// Protège l'affichage contre la faille XSS
function verifieTexte($texte)
{
    if ($texte === null) { return '';}
    return htmlspecialchars($texte);
}

// Affiche une photo de client, qui s'ouvre en grand dans un nouvel onglet
function affichePhotoAvis($photo, $racineSite)
{
    $chemin = verifieTexte($racineSite . $photo['chemin_photo']);
    $alt = 'Photo déposée par un client';
    if ($photo['alt_photo']) { $alt = verifieTexte($photo['alt_photo']);}
    echo '<a href="' . $chemin . '" target="_blank"><img src="' . $chemin . '" alt="' . $alt . '"></a>';
}

$nomVariante = nomSansNomProduit($variante['nom_variante']);
$estTeinte = isset($couleurs[$nomVariante]);

if ($estTeinte) {
    // Maquillage : la teinte en grand, le produit en petit
    $titre = $nomVariante;
    $sousTitre = $produit['nom_produit'];
    $texteChoix = 'Choisir une teinte';
    $nomChoisi = $nomVariante;
    $motVariantes = 'teintes';
} else {
    // Autres produits : le produit en grand, la variante en petit
    $titre = $produit['nom_produit'];
    $sousTitre = $nomVariante;
    $texteChoix = 'Choisir une variante';
    $nomChoisi = nomAvecContenance($variante);
    $motVariantes = 'variantes';
}

// Toutes les variantes sont en rupture : aucune n'est sélectionnée
if ($idChoisi == 0) {
    $nomChoisi = 'aucune disponible';
}

// Le nombre d'étoiles pleines 
$etoilesPleines = 0;
if ($avis['nb'] > 0) {
    $etoilesPleines = (int) round($avis['moyenne']);
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>
<main role="main" class="container py-4 flex-grow-1 fiche-produit">
    <?php if (isset($_SESSION['msgPanier'])) { ?>
        <div class="alert alert-success rounded-0 d-flex justify-content-between align-items-center mb-4">
            <span><?= verifieTexte($_SESSION['msgPanier']) ?></span>
            <a href="panier.php" class="btn btn-sm btn-outline-success rounded-0">Voir mon panier</a>
        </div>
        <?php unset($_SESSION['msgPanier']); ?>
    <?php } ?>
    <!-- Fil d'Ariane -->
    <nav class="fil-ariane" aria-label="Fil d'Ariane">
        <a href="accueil.php">Accueil</a> <span>/</span>
        <a href="catalogue.php">Nos produits</a> <span>/</span>
        <?php
            if ($produit['nom_categorie']) {
                echo verifieTexte($produit['nom_categorie']) . ' <span>/</span>';
            }
        ?>
        <strong><?php echo verifieTexte($titre); ?></strong>
    </nav>
    <?php if (!empty($_SESSION['msgPanier'])) { ?>
    <div class="alert alert-success">
        <?= verifieTexte($_SESSION['msgPanier']) ?>
        <a href="panier.php" class="alert-link ms-2">Voir mon panier</a>
    </div>
    <?php unset($_SESSION['msgPanier']); ?>
    <?php } ?>
    <div class="row gx-lg-5">
        <div class="col-lg-6">
            <!-- Grande photo et badge -->
            <div class="photo-principale">
                <?php
                    if ($badge) {
                        echo '<span class="badge-produit">' . verifieTexte($badge) . '</span>';
                    }
                    if ($photos) {
                        $chemin = verifieTexte($racineSite . $photos[0]['chemin_photo']);
                        $alt = verifieTexte($photos[0]['alt_photo']);
                        echo '<img id="grandePhoto" src="' . $chemin . '" alt="' . $alt . '">';
                    } else {
                        echo '<span>Photo à venir</span>';
                    }
                ?>
            </div>

            <!-- Miniatures -->
            <?php
                if (count($photos) > 1) {
                    echo '<div class="miniatures">';
                    foreach ($photos as $i => $photo) {
                        // La première miniature est sélectionnée au départ
                        $classe = 'miniature';
                        if ($i == 0) {
                            $classe = 'miniature active';
                        }
                        $chemin = verifieTexte($racineSite . $photo['chemin_photo']);
                        $alt = verifieTexte($photo['alt_photo']);
                        echo '<button type="button" class="' . $classe . '">';
                        echo '<img src="' . $chemin . '" alt="' . $alt . '">';
                        echo '</button>';
                    }
                    echo '</div>';
                }
            ?>
        </div>

        <div class="col-lg-6 infos-produit">
            <!--Catégorie, sous-titre et titre -->
            <p class="produit-categorie"><?php echo verifieTexte($produit['nom_categorie']); ?> · INNOSENS</p>
            <p class="produit-type"><?php echo verifieTexte($sousTitre); ?></p>
            <h1><?php echo verifieTexte($titre); ?></h1>

            <!-- Étoiles (notes de 0 à 4) -->
            <p class="produit-note">
                <?php
                    if ($avis['nb'] > 0) {
                        echo '<span class="etoiles" aria-hidden="true">';
                        echo str_repeat('★', $etoilesPleines);
                        echo str_repeat('☆', 4 - $etoilesPleines);
                        echo '</span>';
                        echo number_format($avis['moyenne'], 1, ',', '') . '/4 (' . $avis['nb'] . ' avis)';
                    } else {
                        echo 'Aucun avis pour le moment';
                    }
                ?>
            </p>

            <!-- Description -->
            <p class="produit-description"><?php echo verifieTexte($produit['description_generale']); ?></p>

            <!-- Prix et contenance -->
            <p class="produit-prix">
                <strong><?php echo number_format($prixFinal, 2, ',', ' '); ?> €</strong>
                <?php
                    if ($variante['pourcentage_solde'] > 0) {
                        echo '<del>' . number_format($variante['prix_initial'], 2, ',', ' ') . ' €</del> ';
                        echo '<span>-' . $variante['pourcentage_solde'] . ' %</span>';
                    }
                ?>
                <span>· <?php echo verifieTexte($variante['contenance_taille']); ?></span>
            </p>

            <!-- Choix de la variante -->
            <p class="choix-titre">
                <?php echo $texteChoix; ?> :
                <strong><?php echo verifieTexte($nomChoisi); ?></strong>
            </p>
            <div class="choix-variantes">
                <?php
                    foreach ($variantes as $v) {
                        $nom = nomSansNomProduit($v['nom_variante']);
                        // La variante choisie est mise en évidence
                        $classe = 'choix-variante';
                        if ($v['id_article'] == $idChoisi) {
                            $classe = 'choix-variante active';
                        }
                        $lien = 'ficheProduit.php?id=' . $idProduit . '&amp;variante=' . $v['id_article'];

                        // En rupture : un simple texte grisé, sans lien
                        if ($v['quantite'] > 0) {
                            echo '<a href="' . $lien . '" class="' . $classe . '">';
                        } else {
                            echo '<span class="choix-variante en-rupture">';
                        }

                        if (isset($couleurs[$nom])) {
                            echo '<span class="pastille" style="background-color: ' . $couleurs[$nom] . '"></span> ';
                            echo verifieTexte($nom);
                        } else {
                            echo '<span class="etiquette">' . verifieTexte(nomAvecContenance($v)) . '</span>';
                        }

                        if ($v['quantite'] > 0) {
                            echo '</a>';
                        } else {
                            echo ' (rupture)</span>';
                        }
                    }
                ?>
            </div>
            <p class="variante-description"><?php echo verifieTexte($variante['description']); ?></p>

            <!-- Disponibilité -->
            <?php
                if ($variante['quantite'] == 0) {
                    echo '<p class="disponibilite rupture">Rupture de stock</p>';
                } elseif ($variante['quantite'] <= $variante['seuil_alerte_stock']) {
                    echo '<p class="disponibilite faible">Plus que ' . $variante['quantite'] . ' en stock</p>';
                } else {
                    echo '<p class="disponibilite">En stock</p>';
                }
            ?>
            
            <!-- Quantité et ajout au panier -->
            <form action="ajoutPanier.php" method="post" class="ajout-panier">
                <input type="hidden" name="id_produit" value="<?php echo (int) $idProduit; ?>">
                <input type="hidden" name="id_article" value="<?php echo (int) $variante['id_article']; ?>">
                <div class="quantite">
                    <button type="button" id="moins" aria-label="Diminuer la quantité">-</button>
                    <input type="number" id="quantite" name="quantite" value="1" min="1"
                        max="<?php echo max(1, (int) $variante['quantite']); ?>" aria-label="Quantité">
                    <button type="button" id="plus" aria-label="Augmenter la quantité">+</button>
                </div>
                <?php $estEnStock = isset($variante['quantite']) && (int) $variante['quantite'] > 0; ?>
                <button type="submit"
                        name="ajouter_panier"
                        class="btn rounded-0 px-4 py-2 <?= $estEnStock ? 'btn-primary' : 'btn-secondary opacity-50' ?>"
                        <?= $estEnStock ? '' : 'disabled aria-disabled="true"' ?>>
                    <?= $estEnStock ? 'Ajouter au panier' : 'Rupture de stock' ?>
                </button>
            </form>

            <!-- Favoris -->
            <?php
                echo '<form action="../client/traitFavori.php" method="post" class="mt-3">';
                echo '<input type="hidden" name="id_produit" value="' . $idProduit . '">';
                echo '<input type="hidden" name="variante" value="' . $variante['id_article'] . '">';

                // Cœur plein si le produit est déjà en favori, cœur vide sinon
                if ($estFavori) {
                    echo '<button type="submit" name="retirer" class="bouton-favori actif"><span>♥</span> Retirer de mes favoris</button>';
                } else {
                    echo '<button type="submit" name="ajouter" class="bouton-favori"><span>♡</span> Ajouter à mes favoris</button>';
                }
                echo '</form>';
            ?>

            <!-- Informations complémentaires -->
            <ul class="atouts-produit">
                <?php
                    if ($produit['conseils_utilisation']) {
                        echo '<li><span>✻</span><div><strong>Un rituel simple</strong>' . verifieTexte($produit['conseils_utilisation']) . '</div></li>';
                    }

                    if ($produit['composition_inci']) {
                        echo '<li><span>◇</span><div><strong>Composition transparente</strong>' . verifieTexte($produit['composition_inci']) . '</div></li>';
                    }

                    if ($produit['aspects_techniques']) {
                        echo '<li><span>⚙</span><div><strong>Aspects techniques</strong>' . verifieTexte($produit['aspects_techniques']) . '</div></li>';
                    }

                    if ($produit['commentaire_entretien']) {
                        echo '<li><span>♺</span><div><strong>Entretien</strong>' . verifieTexte($produit['commentaire_entretien']) . '</div></li>';
                    }

                    if (count($variantes) > 1) {
                        echo '<li><span>♡</span><div><strong>Une beauté qui vous ressemble</strong>' . count($variantes) . ' ' . $motVariantes . ' au choix.</div></li>';
                    }
                ?>
            </ul>
        </div>
    </div>
    <!-- Avis des clients -->
    <section class="avis-clients" id="avis">
        <h2>Avis des clients</h2>
        <?php
            // Message de confirmation après le dépôt d'un avis
            if (isset($_SESSION['msgAvis'])) {
                echo '<div class="alert alert-success">' . verifieTexte($_SESSION['msgAvis']) . '</div>';
                unset($_SESSION['msgAvis']);
            }

            // La photothèque : toutes les photos des clients
            if (count($photosAvis) > 0) {
                echo '<h3>Photos des clients</h3>';
                echo '<div class="phototheque">';
                foreach ($photosAvis as $photo) {
                    affichePhotoAvis($photo, $racineSite);
                }
                echo '</div>';
            }

            if (count($listeAvis) == 0) {
                echo '<p>Aucun avis pour le moment</p>';
            }
            foreach ($listeAvis as $unAvis) {
                $dateAvis = date('d/m/Y', strtotime($unAvis['date_avis']));

                echo '<article class="un-avis">';
                // La note en étoiles
                echo '<p class="etoiles">';
                echo str_repeat('★', $unAvis['note']);
                echo str_repeat('☆', 4 - $unAvis['note']);
                echo '</p>';

                // Le titre est facultatif
                if ($unAvis['titre']) {
                    echo '<h3>' . verifieTexte($unAvis['titre']) . '</h3>';
                }

                echo '<p class="avis-auteur">' . verifieTexte($unAvis['prenom']) . ', le ' . $dateAvis . '</p>';
                echo '<p>' . verifieTexte($unAvis['description']) . '</p>';

                // Les photos de cet avis
                echo '<div class="avis-photos">';
                foreach ($photosAvis as $photo) {
                    if ($photo['id_avis'] == $unAvis['id_avis']) {
                        affichePhotoAvis($photo, $racineSite);
                    }
                }
                echo '</div>';

                // La réponse de la boutique, si elle existe
                if ($unAvis['reponse_admin']) {
                    $dateReponse = date('d/m/Y', strtotime($unAvis['date_reponse']));
                    echo '<div class="avis-reponse">';
                    echo '<strong>Réponse d\'InnoSens, le ' . $dateReponse . '</strong>';
                    echo '<p>' . verifieTexte($unAvis['reponse_admin']) . '</p>';
                    echo '</div>';
                }

                echo '</article>';
            }
        ?>
    </section>
</main>

<!-- JavaScript : boutons - / + et clic sur les miniatures -->
<script>
    const quantite = document.getElementById('quantite');
    document.getElementById('moins').addEventListener('click', () => quantite.stepDown());
    document.getElementById('plus').addEventListener('click', () => quantite.stepUp());

    const miniatures = document.querySelectorAll('.miniature');
    miniatures.forEach(miniature => {
        miniature.addEventListener('click', () => {
            const image = miniature.querySelector('img');
            const grandePhoto = document.getElementById('grandePhoto');
            grandePhoto.src = image.src;
            grandePhoto.alt = image.alt;
            miniatures.forEach(m => m.classList.remove('active'));
            miniature.classList.add('active');
        });
    });
</script>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
