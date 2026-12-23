<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fiche lot : US16-consulter un lot et ses produits
// Exemple : ficheLot.php?id=102
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

// Paramètre de l'id du lot de l'URL
$idLot = 0;
if (isset($_GET['id'])) {
    $idLot = (int) $_GET['id'];
}

// Le lot et sa photo
$req = $conn->prepare("SELECT L.*, P.chemin_photo, P.alt_photo
                       FROM Lot_Produits L LEFT JOIN Photos P ON P.id_lot = L.id_article
                       WHERE L.id_article = :id
                       ORDER BY P.photo_principale DESC");
$req->execute(['id' => $idLot]);
$lot = $req->fetch(PDO::FETCH_ASSOC);

// Lot inconnu : message d'erreur et fin de la page
if (!$lot) {
    http_response_code(404);
    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
    echo '<main class="container py-5 flex-grow-1"><h1>Lot introuvable</h1><a href="catalogue.php">Retour aux produits</a></main>';
    require_once(__DIR__ . '/../include/footer.php');
    exit();
}

// Les produits du lot, avec leur quantité dans le lot
$req = $conn->prepare("SELECT CL.quantite AS quantite_lot, V.nom_variante, V.contenance_taille, V.quantite AS stock,
                              TP.nom_produit, TP.description_generale, TP.aspects_techniques, P.chemin_photo, P.alt_photo
                       FROM Composition_Lot CL INNER JOIN Variante_Produit V ON V.id_article = CL.id_variante
                                               INNER JOIN Type_Produit TP ON TP.id_type_produit = V.id_type_produit
                                               LEFT JOIN Photos P ON P.id_variante = V.id_article AND P.photo_principale = TRUE
                       WHERE CL.id_lot = :id
                       ORDER BY TP.nom_produit");
$req->execute(['id' => $idLot]);
$composants = $req->fetchAll(PDO::FETCH_ASSOC);

// Le badge (Nouveautés, Soldes, ...)
$req = $conn->prepare("SELECT R.nom_regroupement
                       FROM Regroupement R INNER JOIN Lot_Regroupement LR ON LR.id_regroupement = R.id_regroupement
                       WHERE LR.id_lot = :id");
$req->execute(['id' => $idLot]);
$badge = $req->fetchColumn();

// Le stock du lot dépend du produit le plus limitant
$stockLot = (int) BD_stock_article($conn, $idLot);

// Le prix est celui du lot, pas la somme des produits
$prixFinal = $lot['prix_vente'];
if ($lot['prix_solde']) {
    $prixFinal = $lot['prix_solde'];
}

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>
<main role="main" class="container py-4 flex-grow-1 fiche-produit">
    <!-- Message après l'ajout au panier -->
    <?php if (isset($_SESSION['msgPanier'])) { ?>
        <div class="alert alert-success rounded-0 d-flex justify-content-between align-items-center mb-4">
            <span><?php echo htmlspecialchars($_SESSION['msgPanier']); ?></span>
            <a href="panier.php" class="btn btn-sm btn-outline-success rounded-0">Voir mon panier</a>
        </div>
        <?php unset($_SESSION['msgPanier']); ?>
    <?php } ?>

    <!-- Fil d'Ariane -->
    <nav class="fil-ariane" aria-label="Fil d'Ariane">
        <a href="accueil.php">Accueil</a> <span>/</span>
        <a href="catalogue.php">Nos produits</a> <span>/</span>
        <strong><?php echo htmlspecialchars($lot['nom_lot']); ?></strong>
    </nav>

    <div class="row gx-lg-5">
        <div class="col-lg-6">
            <!-- Photo du lot et badge -->
            <div class="photo-principale">
                <?php
                    if ($badge) {
                        echo '<span class="badge-produit">' . htmlspecialchars($badge) . '</span>';
                    }
                    if ($lot['chemin_photo']) {
                        $chemin = htmlspecialchars($racineSite . $lot['chemin_photo']);
                        $alt = htmlspecialchars($lot['alt_photo'] ?? $lot['nom_lot']);
                        echo '<img src="' . $chemin . '" alt="' . $alt . '">';
                    } else {
                        echo '<span>Photo à venir</span>';
                    }
                ?>
            </div>
        </div>

        <div class="col-lg-6 infos-produit">
            <p class="produit-categorie">Lot · INNOSENS</p>
            <h1><?php echo htmlspecialchars($lot['nom_lot']); ?></h1>
            <p class="produit-description"><?php echo htmlspecialchars($lot['description'] ?? ''); ?></p>

            <!-- Prix du lot -->
            <p class="produit-prix">
                <strong><?php echo number_format($prixFinal, 2, ',', ' '); ?> €</strong>
                <?php
                    if ($lot['prix_solde']) {
                        $pourcentage = round((1 - $lot['prix_solde'] / $lot['prix_vente']) * 100);
                        echo '<del>' . number_format($lot['prix_vente'], 2, ',', ' ') . ' €</del> ';
                        echo '<span>-' . $pourcentage . ' %</span>';
                    }
                ?>
                <span>· <?php echo count($composants); ?> produits</span>
            </p>

            <!-- Disponibilité du lot -->
            <?php
                if ($stockLot == 0) {
                    echo '<p class="disponibilite rupture">Rupture de stock : un produit du lot n\'est plus disponible</p>';
                } else {
                    echo '<p class="disponibilite">En stock : ' . $stockLot . ' lots disponibles</p>';
                }
            ?>

            <!-- Quantité et ajout au panier -->
            <form action="ajoutPanier.php" method="post" class="ajout-panier">
                <input type="hidden" name="id_article" value="<?php echo $idLot; ?>">
                <div class="quantite">
                    <button type="button" id="moins" aria-label="Diminuer la quantité">-</button>
                    <input type="number" id="quantite" name="quantite" value="1" min="1"
                           max="<?php echo max(1, $stockLot); ?>" aria-label="Quantité">
                    <button type="button" id="plus" aria-label="Augmenter la quantité">+</button>
                </div>
                <button type="submit" name="ajouter" class="btn btn-primary rounded-0" <?php if ($stockLot == 0) { echo 'disabled'; } ?>>
                    Ajouter le lot au panier
                </button>
            </form>
        </div>
    </div>

    <!-- Les produits du lot : pas de prix et pas de lien, ils sont vendus avec le lot -->
    <section class="composants-lot">
        <h2>Dans ce lot</h2>
        <?php
            foreach ($composants as $composant) {
                // Nom et contenance, sans répétition quand la variante porte déjà la contenance
                $nom = $composant['nom_produit'] . ' - ' . $composant['nom_variante'];
                if ($composant['contenance_taille'] && $composant['contenance_taille'] != $composant['nom_variante']) {
                    $nom = $nom . ' ' . $composant['contenance_taille'];
                }

                echo '<article class="composant">';
                if ($composant['chemin_photo']) {
                    $chemin = htmlspecialchars($racineSite . $composant['chemin_photo']);
                    $alt = htmlspecialchars($composant['alt_photo'] ?? $nom);
                    echo '<img src="' . $chemin . '" alt="' . $alt . '">';
                }
                echo '<div>';
                echo '<h3>' . htmlspecialchars($nom) . '</h3>';
                echo '<p>' . htmlspecialchars($composant['description_generale']) . '</p>';
                if ($composant['aspects_techniques']) {
                    echo '<p><strong>Aspects techniques :</strong> ' . htmlspecialchars($composant['aspects_techniques']) . '</p>';
                }
                echo '<p>Quantité dans le lot : <strong>' . $composant['quantite_lot'] . '</strong></p>';

                // En rupture s'il n'y en a plus assez pour faire un lot
                if ($composant['stock'] < $composant['quantite_lot']) {
                    echo '<p class="disponibilite rupture">Rupture de stock</p>';
                } else {
                    echo '<p class="disponibilite">' . $composant['stock'] . ' en stock</p>';
                }
                echo '</div>';
                echo '</article>';
            }
        ?>
    </section>
</main>

<!-- JavaScript : boutons - / + -->
<script>
    const quantite = document.getElementById('quantite');
    document.getElementById('moins').addEventListener('click', () => quantite.stepDown());
    document.getElementById('plus').addEventListener('click', () => quantite.stepUp());
</script>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>
