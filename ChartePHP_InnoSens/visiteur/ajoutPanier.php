<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../include/connectBd.php');

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

if (isset($_POST['id_article'])) {
    $idArticle = (int) $_POST['id_article'];
    $quantite = (int) ($_POST['quantite'] ?? 1);

    if ($idArticle > 0 && $quantite > 0) {
        $req = $conn->prepare('SELECT quantite FROM Variante_Produit WHERE id_article = :id');
        $req->execute([':id' => $idArticle]);
        $stock = $req->fetchColumn();

        if ($stock !== false && (int) $stock > 0) {
            $qteActuelle = 0;
            if (isset($_SESSION['panier'][$idArticle])) {
                $qteActuelle = (int) $_SESSION['panier'][$idArticle];
            }

            $nouvelleQte = $qteActuelle + $quantite;

            if ($nouvelleQte > (int) $stock) {
                $nouvelleQte = (int) $stock;
                $_SESSION['msgPanier'] = "L'article a été ajouté (quantité limitée au stock disponible).";
            } else {
                $_SESSION['msgPanier'] = "Le produit a bien été ajouté à votre panier.";
            }

            $_SESSION['panier'][$idArticle] = $nouvelleQte;
        } else {
            $_SESSION['msgPanier'] = "Ce produit n'est plus en stock.";
        }
    }
}

$idProduit = (int) ($_POST['id_produit'] ?? 0);

if ($idProduit > 0) {
    header('Location: ficheProduit.php?id=' . $idProduit);
} elseif (!empty($_SERVER['HTTP_REFERER'])) {
    header('Location: ' . $_SERVER['HTTP_REFERER']);
} else {
    header('Location: catalogue.php');
}
exit();
