<?php
require_once(__DIR__ . '/../include/verifConnexionAdmin.php');
require_once(__DIR__ . '/../include/connectBd.php');
require_once(__DIR__ . '/../include/interactionBD.php');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$messageOk = '';
$messageErreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenPost = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $tokenPost)) {
        $messageErreur = "Jeton de sécurité invalide. Rechargez la page et réessayez.";
    } elseif ((isset($_POST['action']) ? $_POST['action'] : '') === 'bloquer_comptes') {
        // TS16.3 : procédure stockée bloquerComptes (désactive les clients qui ont trop de commandes impayées)
        $seuil = trim(isset($_POST['seuil']) ? $_POST['seuil'] : '');
        if (!preg_match('#^[0-9]{1,3}$#', $seuil)) {
            $messageErreur = "Le seuil doit être un nombre entier.";
        } else {
            try {
                $nbBloques = BD_bloquer_comptes($conn, $_SESSION['id_admin'], (int) $seuil);
                if ($nbBloques === 0) {
                    $messageOk = "Aucun compte bloqué : aucun client actif n'a " . (int) $seuil . " commande(s) impayée(s) ou plus.";
                } else {
                    $messageOk = $nbBloques . " compte(s) bloqué(s) : clients avec " . (int) $seuil . " commande(s) impayée(s) ou plus. Chaque blocage est noté dans le journal des actions.";
                }
            } catch (PDOException $e) {
                // Les erreurs levées par la procédure ont leur propre numéro (MYSQL_ERRNO)
                $codeErreur = isset($e->errorInfo[1]) ? $e->errorInfo[1] : 0;
                if ($codeErreur == 20021) {
                    $messageErreur = "Le seuil d'impayés doit être au moins 1.";
                } elseif ($codeErreur == 20022) {
                    $messageErreur = "Administrateur inconnu : reconnectez-vous puis recommencez.";
                } else {
                    $messageErreur = "Le blocage des comptes n'a pas pu être lancé.";
                }
            }
        }
    } elseif (isset($_POST['action'], $_POST['id_client'])) {
        $idClient = (int) $_POST['id_client'];
        $action = $_POST['action'];

        if ($idClient <= 0) {
            $messageErreur = "Identifiant client invalide.";
        } elseif ($action === 'toggle_actif') {
            $stmt = $conn->prepare('UPDATE Client SET compte_actif = NOT compte_actif WHERE id_client = :id');
            $stmt->execute([':id' => $idClient]);

            // On enregistre l'action dans le journal, seulement si un compte a été modifié
            if ($stmt->rowCount() > 0) {
                BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Modification', 'statut du compte du client n°' . $idClient);
            }
            $messageOk = "Le statut du compte client #" . $idClient . " a été mis à jour.";
        } elseif ($action === 'supprimer') {
            $stmtCmd = $conn->prepare('SELECT COUNT(*) FROM Commande WHERE id_client = :id');
            $stmtCmd->execute([':id' => $idClient]);
            $nbCommandes = (int) $stmtCmd->fetchColumn();

            $stmtAvis = $conn->prepare('SELECT COUNT(*) FROM Avis WHERE id_client = :id');
            $stmtAvis->execute([':id' => $idClient]);
            $nbAvis = (int) $stmtAvis->fetchColumn();

            if ($nbCommandes > 0 || $nbAvis > 0) {
                $messageErreur = "Suppression impossible : ce client a " . $nbCommandes . " commande(s) et " . $nbAvis . " avis lié(s). Désactivez plutôt son compte.";
            } else {
                $conn->beginTransaction();
                try {
                    $conn->prepare('DELETE FROM Client_Adresse WHERE id_client = :id')->execute([':id' => $idClient]);
                    $conn->prepare('DELETE FROM Favoris WHERE id_client = :id')->execute([':id' => $idClient]);
                    $conn->prepare('DELETE FROM Carte_Bancaire WHERE id_client = :id')->execute([':id' => $idClient]);
                    $stmtDel = $conn->prepare('DELETE FROM Client WHERE id_client = :id');
                    $stmtDel->execute([':id' => $idClient]);

                    // On enregistre l'action dans le journal, seulement si un client a été supprimé
                    if ($stmtDel->rowCount() > 0) {
                        BD_ajouter_action_journal($conn, $_SESSION['id_admin'], 'Suppression', 'client n°' . $idClient);
                    }
                    $conn->commit();
                    $messageOk = "Client #" . $idClient . " supprimé.";
                } catch (Throwable $e) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    $messageErreur = "Impossible de supprimer ce client (données liées existantes).";
                }
            }
        } else {
            $messageErreur = "Action non reconnue.";
        }
    }
}

// fiche client si demandé
$clientSelectionne = null;
$adressesClient = [];
$commandesClient = [];
$idVoir = isset($_GET['id_client']) ? (int) $_GET['id_client'] : 0;

if ($idVoir > 0) {
    $stmtC = $conn->prepare('SELECT * FROM Client WHERE id_client = :id');
    $stmtC->execute([':id' => $idVoir]);
    $clientSelectionne = $stmtC->fetch();

    if ($clientSelectionne) {
        $stmtA = $conn->prepare('
            SELECT a.*
            FROM Adresse a
            JOIN Client_Adresse ca ON ca.id_adresse = a.id_adresse
            WHERE ca.id_client = :id
        ');
        $stmtA->execute([':id' => $idVoir]);
        $adressesClient = $stmtA->fetchAll();

        $stmtO = $conn->prepare('
            SELECT id_commande, date_commande, statut_commande, montant_total
            FROM Commande
            WHERE id_client = :id
            ORDER BY date_commande DESC
        ');
        $stmtO->execute([':id' => $idVoir]);
        $commandesClient = $stmtO->fetchAll();
    }
}

// liste des clients
$clients = $conn->query('
    SELECT id_client, nom, prenom, email, ca_cumule, compte_actif, date_inscription
    FROM Client
    ORDER BY date_inscription DESC
')->fetchAll();

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>

<main class="flex-grow-1 bg-light py-5">
    <div class="container">
        <div class="mb-4">
            <a href="tableauBordAdmin.php" class="btn btn-primary btn-sm rounded-0">&larr; Tableau de bord</a>
            <h1 class="h3 mt-3 mb-0">Gestion des comptes clients</h1>
        </div>

        <?php if ($messageOk !== '') { ?>
            <div class="alert alert-success rounded-0"><?= htmlentities($messageOk) ?></div>
        <?php } ?>

        <?php if ($messageErreur !== '') { ?>
            <div class="alert alert-danger rounded-0"><?= htmlentities($messageErreur) ?></div>
        <?php } ?>

        <div class="card rounded-0 mb-4">
            <div class="card-body">
                <h2 class="h6">Bloquer les mauvais payeurs</h2>
                <p class="small text-muted">Désactive les comptes des clients qui ont au moins ce nombre de commandes impayées (paiement refusé, ou virement en attente depuis plus de 7 jours).</p>
                <form method="post" class="d-flex flex-wrap align-items-end gap-2"
                      onsubmit="return confirm('Bloquer tous les comptes qui atteignent ce nombre d\'impayés ?');">
                    <input type="hidden" name="csrf_token" value="<?= htmlentities($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="bloquer_comptes">
                    <div>
                        <label for="seuil" class="form-label small mb-1">Nombre d'impayés</label>
                        <input type="number" class="form-control form-control-sm rounded-0" id="seuil" name="seuil" min="1" step="1" value="2" required style="width: 120px;">
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-0">Bloquer les comptes</button>
                </form>
            </div>
        </div>

        <?php if ($clientSelectionne) { ?>
            <div class="card rounded-0 mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>
                        Fiche client #<?= (int) $clientSelectionne['id_client'] ?> —
                        <?= htmlentities($clientSelectionne['prenom'] . ' ' . $clientSelectionne['nom']) ?>
                    </span>
                    <a href="gestionClients.php" class="btn btn-sm btn-outline-secondary rounded-0">Fermer</a>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>E-mail :</strong> <?= htmlentities($clientSelectionne['email']) ?></p>
                    <p class="mb-1"><strong>Téléphone :</strong> <?= htmlentities($clientSelectionne['telephone'] ?? '—') ?></p>
                    <p class="mb-3"><strong>CA cumulé :</strong> <?= number_format((float) $clientSelectionne['ca_cumule'], 2, ',', ' ') ?> €</p>

                    <h2 class="h6">Adresses</h2>
                    <?php if (empty($adressesClient)) { ?>
                        <p class="text-muted small">Aucune adresse enregistrée.</p>
                    <?php } else { ?>
                        <ul class="small mb-3">
                            <?php foreach ($adressesClient as $adr) { ?>
                                <li>
                                    <?= htmlentities($adr['rue']) ?>
                                    <?php if (!empty($adr['complement'])) { ?>
                                        (<?= htmlentities($adr['complement']) ?>)
                                    <?php } ?>
                                    — <?= htmlentities($adr['code_postal'] . ' ' . $adr['ville'] . ', ' . $adr['pays']) ?>
                                </li>
                            <?php } ?>
                        </ul>
                    <?php } ?>

                    <h2 class="h6">Historique des commandes</h2>
                    <?php if (empty($commandesClient)) { ?>
                        <p class="text-muted small mb-0">Aucune commande.</p>
                    <?php } else { ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr><th>N°</th><th>Date</th><th>Statut</th><th>Montant</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($commandesClient as $o) { ?>
                                        <tr>
                                            <td>#<?= (int) $o['id_commande'] ?></td>
                                            <td><?= date('d/m/Y', strtotime($o['date_commande'])) ?></td>
                                            <td><?= htmlentities($o['statut_commande']) ?></td>
                                            <td><?= number_format((float) $o['montant_total'], 2, ',', ' ') ?> €</td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>

        <div class="card rounded-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>E-mail</th>
                                <th>CA cumulé</th>
                                <th>État</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clients)) { ?>
                                <tr><td colspan="5" class="p-4 text-center text-muted">Aucun client enregistré.</td></tr>
                            <?php } else { ?>
                                <?php foreach ($clients as $cl) {
                                    $estActif = ((int) $cl['compte_actif'] === 1);
                                ?>
                                    <tr>
                                        <td><?= htmlentities($cl['nom'] . ' ' . $cl['prenom']) ?></td>
                                        <td><?= htmlentities($cl['email']) ?></td>
                                        <td><?= number_format((float) $cl['ca_cumule'], 2, ',', ' ') ?> €</td>
                                        <td>
                                            <?php if ($estActif) { ?>
                                                <span class="badge bg-success rounded-0">Actif</span>
                                            <?php } else { ?>
                                                <span class="badge bg-secondary rounded-0">Désactivé</span>
                                            <?php } ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="gestionClients.php?id_client=<?= (int) $cl['id_client'] ?>" class="btn btn-sm btn-outline-dark rounded-0">Profil</a>

                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?= htmlentities($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="toggle_actif">
                                                <input type="hidden" name="id_client" value="<?= (int) $cl['id_client'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-0">
                                                    <?php if ($estActif) { ?>Désactiver<?php } else { ?>Réactiver<?php } ?>
                                                </button>
                                            </form>

                                            <form method="post" class="d-inline" onsubmit="return confirm('Supprimer définitivement ce compte client ?');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlentities($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="supprimer">
                                                <input type="hidden" name="id_client" value="<?= (int) $cl['id_client'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-0">Supprimer</button>
                                            </form>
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

