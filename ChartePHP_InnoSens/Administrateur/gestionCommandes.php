<?php
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

$messageOk = '';
$messageErreur = '';

// Avancement d'une commande
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_commande'])) {
    $idCommande = (int) $_POST['id_commande'];

    if ($idCommande <= 0) {
        $messageErreur = "Numéro de commande invalide.";
    } else {
        $req = $conn->prepare('SELECT statut_commande FROM Commande WHERE id_commande = :id');
        $req->execute([':id' => $idCommande]);
        $commande = $req->fetch();

        if (!$commande) {
            $messageErreur = "Commande introuvable.";
        } else {
            $statutActuel = $commande['statut_commande'];
            $prochainStatut = '';

            if ($statutActuel === 'devis') {
                $prochainStatut = 'réglée';
            } elseif ($statutActuel === 'réglée') {
                $prochainStatut = 'expédiée';
            } elseif ($statutActuel === 'expédiée') {
                $prochainStatut = 'livrée';
            } elseif ($statutActuel === 'livrée') {
                $messageErreur = "Cette commande est déjà livrée.";
            } elseif ($statutActuel === 'impaye') {
                $messageErreur = "Commande en impayé : à régulariser avant de changer le statut.";
            } else {
                $messageErreur = "Statut non géré (" . $statutActuel . ").";
            }

            if ($prochainStatut !== '') {
                $maj = $conn->prepare('UPDATE Commande SET statut_commande = :statut WHERE id_commande = :id');
                $maj->execute([
                    ':statut' => $prochainStatut,
                    ':id'     => $idCommande,
                ]);

                // On enregistre l'action dans le journal
                $element = 'commande n°' . $idCommande . ' passée de ' . $statutActuel . ' à ' . $prochainStatut;
                BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', $element);

                $messageOk = "Commande #" . $idCommande . " passée de « " . $statutActuel . " » à « " . $prochainStatut . " ».";
            }
        }
    }
}

// filtrer par statut
$filtre = '';
if (isset($_GET['statut'])) {
    $statutDemande = $_GET['statut'];
    if (
        $statutDemande === 'devis'
        || $statutDemande === 'réglée'
        || $statutDemande === 'expédiée'
        || $statutDemande === 'livrée'
        || $statutDemande === 'impaye'
    ) {
        $filtre = $statutDemande;
    }
}

if ($filtre !== '') {
    $reqCommandes = $conn->prepare('
        SELECT c.id_commande, c.date_commande, c.statut_commande, c.montant_total,
               cl.nom, cl.prenom, cl.email
        FROM Commande c
        JOIN Client cl ON cl.id_client = c.id_client
        WHERE c.statut_commande = :statut
        ORDER BY c.date_commande DESC
    ');
    $reqCommandes->execute([':statut' => $filtre]);
} else {
    $reqCommandes = $conn->query('
        SELECT c.id_commande, c.date_commande, c.statut_commande, c.montant_total,
               cl.nom, cl.prenom, cl.email
        FROM Commande c
        JOIN Client cl ON cl.id_client = c.id_client
        ORDER BY c.date_commande DESC
    ');
}
$commandes = $reqCommandes->fetchAll();

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <a href="tableauBordAdmin.php" class="btn btn-primary btn-sm rounded-0">&larr; Tableau de bord</a>
                <h1 class="h3 mt-3 mb-0">Gestion des commandes</h1>
            </div>

            <form method="get" class="d-flex align-items-center gap-2">
                <label for="statut" class="form-label mb-0 small">Filtrer :</label>
                <select name="statut" id="statut" class="form-select form-select-sm rounded-0" onchange="this.form.submit()">
                    <option value="">Toutes</option>
                    <option value="devis" <?php if ($filtre === 'devis') { echo 'selected'; } ?>>Devis</option>
                    <option value="réglée" <?php if ($filtre === 'réglée') { echo 'selected'; } ?>>Réglée</option>
                    <option value="expédiée" <?php if ($filtre === 'expédiée') { echo 'selected'; } ?>>Expédiée</option>
                    <option value="livrée" <?php if ($filtre === 'livrée') { echo 'selected'; } ?>>Livrée</option>
                    <option value="impaye" <?php if ($filtre === 'impaye') { echo 'selected'; } ?>>Impayé</option>
                </select>
            </form>
        </div>

        <?php if ($messageOk !== '') { ?>
            <div class="alert alert-success rounded-0"><?= htmlentities($messageOk) ?></div>
        <?php } ?>

        <?php if ($messageErreur !== '') { ?>
            <div class="alert alert-danger rounded-0"><?= htmlentities($messageErreur) ?></div>
        <?php } ?>

        <div class="card rounded-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($commandes)) { ?>
                                <tr>
                                    <td colspan="6" class="p-4 text-center text-muted">Aucune commande pour ce filtre.</td>
                                </tr>
                            <?php } else { ?>
                                <?php foreach ($commandes as $cmd) {
                                    $statut = $cmd['statut_commande'];
                                ?>
                                    <tr>
                                        <td>#<?= (int) $cmd['id_commande'] ?></td>
                                        <td>
                                            <?= htmlentities($cmd['prenom'] . ' ' . $cmd['nom']) ?><br>
                                            <small class="text-muted"><?= htmlentities($cmd['email']) ?></small>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($cmd['date_commande'])) ?></td>
                                        <td><?= number_format((float) $cmd['montant_total'], 2, ',', ' ') ?> €</td>
                                        <td><span class="badge bg-secondary rounded-0"><?= htmlentities($statut) ?></span></td>
                                        <td class="text-end">
                                            <?php if ($statut === 'devis') { ?>
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="id_commande" value="<?= (int) $cmd['id_commande'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-primary rounded-0">Passer à réglée</button>
                                                </form>
                                            <?php } elseif ($statut === 'réglée') { ?>
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="id_commande" value="<?= (int) $cmd['id_commande'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-primary rounded-0">Passer à expédiée</button>
                                                </form>
                                            <?php } elseif ($statut === 'expédiée') { ?>
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="id_commande" value="<?= (int) $cmd['id_commande'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-primary rounded-0">Passer à livrée</button>
                                                </form>
                                            <?php } elseif ($statut === 'livrée') { ?>
                                                <span class="text-muted small">Terminée</span>
                                            <?php } elseif ($statut === 'impaye') { ?>
                                                <span class="text-danger small">Impayé</span>
                                            <?php } else { ?>
                                                <span class="text-muted small">À vérifier</span>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../include/footer.php'); ?>