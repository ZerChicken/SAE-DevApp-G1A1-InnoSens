<?php
// Formulaire d'avis : US31-déposer un avis
// Exemple : fromAvis.php?commande=14 ou fromAvis.php?commande=14&produit=3
require_once(__DIR__ . '/../include/verifConnexion.php');
require_once(__DIR__ . '/../include/connectBd.php');

$idCommande = (int) ($_GET['commande'] ?? 0);

// La commande doit appartenir au client connecté et être livrée
$req = $conn->prepare("SELECT C.id_commande
                       FROM Commande C INNER JOIN Client CL ON CL.id_client = C.id_client
                       WHERE C.id_commande = :id AND CL.email = :email AND C.statut_commande = 'livrée'");
$req->execute(['id' => $idCommande, 'email' => $_SESSION['email']]);
$commande = $req->fetch(PDO::FETCH_ASSOC);

// Les produits de la commande (achetés seuls ou dans un lot) qui n'ont pas encore d'avis
$req = $conn->prepare("SELECT DISTINCT TP.id_type_produit, TP.nom_produit
                       FROM Ligne_Commande LC LEFT JOIN Composition_Lot CO ON CO.id_lot = LC.id_article
                                              INNER JOIN Variante_Produit V ON V.id_article = LC.id_article OR V.id_article = CO.id_variante
                                              INNER JOIN Type_Produit TP ON TP.id_type_produit = V.id_type_produit
                       WHERE LC.id_commande = :id
                         AND TP.id_type_produit NOT IN (SELECT id_type_produit FROM Avis WHERE id_commande = :id2)
                       ORDER BY TP.nom_produit");
$req->execute(['id' => $idCommande, 'id2' => $idCommande]);
$produits = $req->fetchAll(PDO::FETCH_ASSOC);

// Après une erreur, on remet ce que le client avait saisi
// Le produit peut être déjà choisi depuis le détail de la commande (avec le lien "Laisser un avis")
$produitChoisi = isset($_GET['produit']) ? (int) $_GET['produit'] : 0;
$saisie = isset($_SESSION['saisieAvis']) ? $_SESSION['saisieAvis'] : ['produit' => $produitChoisi, 'note' => '', 'titre' => '', 'commentaire' => ''];
unset($_SESSION['saisieAvis']);

require_once(__DIR__ . '/../include/head.php');
require_once(__DIR__ . '/../include/header.php');
?>
<main class="flex-grow-1 bg-light py-5">
    <div class="carte-connexion">
        <h1 class="h3 text-center mb-4">Donner mon avis</h1>
        <?php if (isset($_GET['msgErreur'])) { echo '<div class="alert alert-danger">' . htmlentities($_GET['msgErreur']) . '</div>'; } ?>

        <?php if (!$commande) { ?>
            <div class="alert alert-danger">Vous pouvez donner un avis seulement sur les produits d'une de vos commandes livrées.</div>
        <?php } elseif (!$produits) { ?>
            <p class="text-center">Vous avez déjà donné votre avis sur tous les produits de cette commande.</p>
        <?php } else { ?>
            <!-- enctype est obligatoire pour envoyer des fichiers -->
            <form method="post" action="traitAvis.php" enctype="multipart/form-data">
                <input type="hidden" name="id_commande" value="<?= $idCommande ?>">
                <div class="mb-3">
                    <label for="produit" class="form-label">Produit</label><span class="etoilerouge">*</span>
                    <select class="form-select" id="produit" name="produit" required>
                        <option value="">Choisir un produit</option>
                        <?php foreach ($produits as $p) { ?>
                            <option value="<?= (int) $p['id_type_produit'] ?>" <?= $p['id_type_produit'] == $saisie['produit'] ? 'selected' : '' ?>><?= htmlentities($p['nom_produit']) ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="note" class="form-label">Note</label><span class="etoilerouge">*</span>
                    <select class="form-select" id="note" name="note" required>
                        <option value="">Choisir une note</option>
                        <?php for ($i = 4; $i >= 0; $i--) { ?>
                            <option value="<?= $i ?>" <?= (string) $i === $saisie['note'] ? 'selected' : '' ?>><?= $i ?> / 4 <?= str_repeat('★', $i) . str_repeat('☆', 4 - $i) ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="titre" class="form-label">Titre</label>
                    <input type="text" class="form-control" id="titre" name="titre" maxlength="100" value="<?= htmlentities($saisie['titre']) ?>">
                </div>
                <div class="mb-3">
                    <label for="commentaire" class="form-label">Commentaire</label><span class="etoilerouge">*</span>
                    <textarea class="form-control" id="commentaire" name="commentaire" rows="5" maxlength="1000" required><?= htmlentities($saisie['commentaire']) ?></textarea>
                    <small class="text-muted">1000 caractères maximum</small>
                </div>
                <div class="mb-3">
                    <label for="photos" class="form-label">Photos</label>
                    <input type="file" class="form-control" id="photos" name="photos[]" accept=".jpg,.jpeg,.png,.webp" multiple>
                    <small class="text-muted">3 photos maximum, en jpg, png ou webp, 2 Mo maximum par photo</small>
                </div>
                <button type="submit" name="Valider" class="btn btn-primary w-100 rounded-0">Publier mon avis</button>
            </form>
        <?php } ?>
        <a href="historiqueCommandes.php" class="d-block text-center mt-3">Retour à mes commandes</a>
    </div>
</main>
<?php require_once(__DIR__ . '/../include/footer.php'); ?>
