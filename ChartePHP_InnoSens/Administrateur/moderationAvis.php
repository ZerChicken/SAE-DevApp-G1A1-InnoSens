<?php
    // Modération des avis : US41 - masquer, supprimer et répondre aux avis
    require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
    require_once(__DIR__ . '/../include/connectBd.php');
    require_once(__DIR__ . '/../include/interactionBD.php');

    // Longueur maximale d'une réponse de la boutique
    define('LONGUEUR_MAX_REPONSE', 500);

    $listeAvis = BD_avis_moderation($conn);

    // Nombre d'avis masqués, pour le résumé en haut de page
    $nbMasques = 0;
    foreach ($listeAvis as $a) {
        if ($a['masque']) {
            $nbMasques++;
        }
    }

    require_once(__DIR__ . '/../include/head.php');
    require_once(__DIR__ . '/../include/header.php');
?>
<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <a href="tableauBordAdmin.php" class="btn btn-primary btn-sm rounded-0">&larr; Tableau de bord</a>
        <h1 class="h3 mt-3 mb-2">Modération des avis</h1>
        <p class="text-muted mb-4"><?php echo count($listeAvis); ?> avis, dont <?php echo $nbMasques; ?> masqué(s). Un avis masqué n'apparaît plus sur la fiche produit et n'est plus compté dans la note moyenne.</p>
        <?php
            if (isset($_GET['msgSucces'])) { echo '<div class="alert alert-success rounded-0">' . htmlentities($_GET['msgSucces']) . '</div>'; }
            if (isset($_GET['msgErreur'])) { echo '<div class="alert alert-danger rounded-0">' . htmlentities($_GET['msgErreur']) . '</div>'; }
        ?>

        <?php if (empty($listeAvis)) { ?>
            <p class="p-4 bg-white text-center">Aucun avis pour le moment.</p>
        <?php } else { ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle bg-white">
                <thead class="table-light">
                    <tr>
                        <th>Produit</th>
                        <th>Client</th>
                        <th>Note</th>
                        <th>Date</th>
                        <th>Avis</th>
                        <th>État</th>
                        <th>Réponse de la boutique</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($listeAvis as $a) {
                    $id = (int) $a['id_avis'];
                    $note = (int) $a['note'];
                ?>
                    <tr class="<?php echo $a['masque'] ? 'table-secondary' : ''; ?>">
                        <td>
                            <a href="../visiteur/ficheProduit.php?id=<?php echo (int) $a['id_type_produit']; ?>#avis" target="_blank"><?php echo htmlentities($a['nom_produit']); ?></a>
                        </td>
                        <td><?php echo htmlentities($a['prenom'] . ' ' . $a['nom']); ?></td>
                        <td class="text-nowrap"><?php echo str_repeat('★', $note) . str_repeat('☆', 4 - $note); ?><br><small><?php echo $note; ?> / 4</small></td>
                        <td class="text-nowrap"><?php echo date('d/m/Y', strtotime($a['date_avis'])); ?></td>
                        <td style="min-width: 220px;">
                            <?php if (!empty($a['titre'])) { echo '<strong>' . htmlentities($a['titre']) . '</strong><br>'; } ?>
                            <?php echo nl2br(htmlentities(isset($a['description']) ? $a['description'] : '')); ?>
                            <?php if ($a['nb_photos'] > 0) { echo '<br><small class="text-muted">' . (int) $a['nb_photos'] . ' photo(s)</small>'; } ?>
                        </td>
                        <td>
                            <?php if ($a['masque']) { ?>
                                <span class="badge bg-secondary">Masqué</span>
                            <?php } else { ?>
                                <span class="badge bg-success">Visible</span>
                            <?php } ?>
                        </td>
                        <td style="min-width: 240px;">
                            <?php if (!empty($a['reponse_admin'])) { ?>
                                <small class="text-muted">Le <?php echo date('d/m/Y', strtotime($a['date_reponse'])); ?></small><br>
                                <?php echo nl2br(htmlentities($a['reponse_admin'])); ?>
                            <?php } else { ?>
                                <form method="post" action="traitModerationAvis.php">
                                    <input type="hidden" name="id_avis" value="<?php echo $id; ?>">
                                    <textarea class="form-control form-control-sm mb-2" name="reponse" rows="3" maxlength="<?php echo LONGUEUR_MAX_REPONSE; ?>" required placeholder="Répondre au client (<?php echo LONGUEUR_MAX_REPONSE; ?> caractères maximum)"></textarea>
                                    <button type="submit" name="action" value="repondre" class="btn btn-primary btn-sm rounded-0">Publier la réponse</button>
                                </form>
                            <?php } ?>
                        </td>
                        <td class="text-nowrap">
                            <form method="post" action="traitModerationAvis.php" class="mb-2">
                                <input type="hidden" name="id_avis" value="<?php echo $id; ?>">
                                <?php if ($a['masque']) { ?>
                                    <button type="submit" name="action" value="afficher" class="btn btn-outline-success btn-sm rounded-0">Réafficher</button>
                                <?php } else { ?>
                                    <button type="submit" name="action" value="masquer" class="btn btn-outline-secondary btn-sm rounded-0">Masquer</button>
                                <?php } ?>
                            </form>
                            <form method="post" action="traitModerationAvis.php"
                                  onsubmit="return confirm('Supprimer définitivement cet avis et ses photos ?');">
                                <input type="hidden" name="id_avis" value="<?php echo $id; ?>">
                                <button type="submit" name="action" value="supprimer" class="btn btn-outline-danger btn-sm rounded-0">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>
</main>

<?php
    require_once(__DIR__ . '/../include/footer.php');
?>
