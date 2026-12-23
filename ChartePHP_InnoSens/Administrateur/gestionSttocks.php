<?php
    require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
    require_once(__DIR__ . '/../include/connectBd.php');

    // Toutes les variantes, avec le nom de leur produit
    $req = $conn->prepare('SELECT v.id_article, t.nom_produit, v.nom_variante, v.contenance_taille, v.quantite, v.seuil_alerte_stock
                           FROM Variante_Produit v
                           JOIN Type_Produit t ON t.id_type_produit = v.id_type_produit
                           ORDER BY t.nom_produit, v.nom_variante');
    $req->execute();
    $variantes = $req->fetchAll();

    // Nombre de variantes sous le stock minimum, pour le message d'alerte
    $nbAlertes = 0;
    foreach ($variantes as $v) {
        if ($v['quantite'] < $v['seuil_alerte_stock']) {
            $nbAlertes++;
        }
    }

    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
?>
<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <h1 class="h3 mb-4">Gestion des stocks</h1>
        <?php
            if (isset($_GET['msgSucces'])) { echo '<div class="alert alert-success">' . htmlentities($_GET['msgSucces']) . '</div>'; }
            if (isset($_GET['msgErreur'])) { echo '<div class="alert alert-danger">' . htmlentities($_GET['msgErreur']) . '</div>'; }
            if ($nbAlertes > 0) {
                echo '<div class="alert alert-warning">' . $nbAlertes . ' variante(s) sous le stock minimum : pensez au réapprovisionnement.</div>';
            }
        ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle bg-white">
                <thead class="table-light">
                    <tr>
                        <th>Produit</th>
                        <th>Variante</th>
                        <th>Stock actuel</th>
                        <th>Stock minimum</th>
                        <th>État</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($variantes as $v) {
                    $id = (int) $v['id_article'];
                    $sousMinimum = $v['quantite'] < $v['seuil_alerte_stock'];
                    $classeLigne = ($v['quantite'] == 0 || $sousMinimum) ? 'table-danger' : '';
                ?>
                    <tr class="<?php echo $classeLigne; ?>">
                        <td><?php echo htmlentities($v['nom_produit']); ?></td>
                        <td><?php echo htmlentities($v['nom_variante'] . ' ' . ($v['contenance_taille'] ?? '')); ?></td>
                        <td>
                            <input type="number" class="form-control form-control-sm" name="quantite" min="0" step="1"
                                   value="<?php echo (int) $v['quantite']; ?>" form="stock<?php echo $id; ?>" required>
                        </td>
                        <td>
                            <input type="number" class="form-control form-control-sm" name="seuil" min="0" step="1"
                                   value="<?php echo (int) $v['seuil_alerte_stock']; ?>" form="stock<?php echo $id; ?>" required>
                        </td>
                        <td>
                            <?php
                                if ($v['quantite'] == 0) {
                                    echo '<span class="badge bg-danger">Rupture</span>';
                                } elseif ($sousMinimum) {
                                    echo '<span class="badge bg-warning text-dark">Sous le minimum</span>';
                                } else {
                                    echo '<span class="badge bg-success">OK</span>';
                                }
                            ?>
                        </td>
                        <td>
                            <form id="stock<?php echo $id; ?>" method="post" action="traitStocks.php">
                                <input type="hidden" name="id_article" value="<?php echo $id; ?>">
                                <button type="submit" name="Valider" class="btn btn-primary btn-sm rounded-0">Enregistrer</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <a href="tableauBordAdmin.php" class="btn btn-primary btn-sm rounded-0">Retour au tableau de bord</a>
    </div>
</main>

<?php
    require_once(__DIR__ . '/../include/footer.php');
?>
