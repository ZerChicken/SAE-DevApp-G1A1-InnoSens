<?php

/**
 * Renvoie les produits vendables d'une catégorie (ou tous si aucune catégorie n'est précisée)
 * @author Ewen
 */
function BD_produits_par_categorie($conn, $categorie = null) {
    $joins = "";
    $where = "WHERE tp.vendable_seul = TRUE";
    $params = [];

    if (!empty($categorie)) {
        $joins = "
            JOIN Categorie_Produit cp ON tp.id_type_produit = cp.id_type_produit
            JOIN Categorie c ON cp.id_categorie = c.id_categorie
            LEFT JOIN Categorie c_parent ON c.id_categorie_parent = c_parent.id_categorie
        ";
        $where .= " AND (c.nom_categorie = ? OR c_parent.nom_categorie = ?)";
        $params = [$categorie, $categorie];
    }

    $sql = "
        SELECT tp.*,
               MIN(ROUND(vp.prix_initial * (1 - vp.pourcentage_solde / 100), 2)) AS prix_min,
               MAX(vp.pourcentage_solde) AS solde_max,
               MAX(p.chemin_photo) AS chemin_photo,
               MAX(p.alt_photo) AS alt_photo
        FROM Type_Produit tp
        $joins
        LEFT JOIN Variante_Produit vp ON tp.id_type_produit = vp.id_type_produit
        LEFT JOIN Photos p ON vp.id_article = p.id_variante AND p.photo_principale = TRUE
        $where
        GROUP BY tp.id_type_produit
        ORDER BY tp.nom_produit
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Renvoie tous les produits vendables
 * @author Ewen
 */
function BDtous_les_produits($conn) {
    // si on met catégorie vide dans BD_produits_par_categorie, on obtient les produits qu'importe leur catégorie
    return BD_produits_par_categorie($conn,"");
}
?>