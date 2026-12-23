<?php

/**
 * Renvoie les produits vendables d'une catégorie et de ses sous-catégories (jusqu'à 4 niveaux)
 * @author Ewen
 */
function BD_produits_par_categorie($conn, $idCategorie = null) {
    $stmt = $conn->prepare("SELECT tp.*,
                                MIN(ROUND(vp.prix_initial * (1 - vp.pourcentage_solde / 100), 2)) AS prix_min,
                                MAX(vp.pourcentage_solde) AS solde_max,
                                MAX(p.chemin_photo) AS chemin_photo,
                                MAX(p.alt_photo) AS alt_photo,
                                MIN(vp.prix_initial) AS prix_initial,
                                MAX(vp.quantite) AS stock_restant
                            FROM Type_Produit tp
                            JOIN Categorie_Produit cp ON tp.id_type_produit = cp.id_type_produit
                            JOIN Categorie c1 ON cp.id_categorie = c1.id_categorie
                            LEFT JOIN Categorie c2 ON c1.id_categorie_parent = c2.id_categorie
                            LEFT JOIN Categorie c3 ON c2.id_categorie_parent = c3.id_categorie
                            LEFT JOIN Categorie c4 ON c3.id_categorie_parent = c4.id_categorie
                            LEFT JOIN Variante_Produit vp ON tp.id_type_produit = vp.id_type_produit
                            LEFT JOIN Photos p ON vp.id_article = p.id_variante AND p.photo_principale = TRUE
                            WHERE tp.vendable_seul = TRUE
                              AND ? IN (c1.id_categorie, c2.id_categorie, c3.id_categorie, c4.id_categorie)
                            GROUP BY tp.id_type_produit
                            ORDER BY tp.nom_produit
    ");
    $stmt->execute([$idCategorie]);

    return $stmt->fetchAll();
}

/**
 * Renvoie la liste des produits qui contiennent le mot clé recherché.
 * Si le mot clé apparait dans la description le produit sera sélectionné mais vers la fin
 * @author Ewen
 */
function BD_appliquer_filtre_recherche($conn, $produits, $recherche){
    // le mot recherché est nettoyé et les caractères spéciaux de REGEX sont échappés :D
    $mot = preg_quote(trim($recherche));

    // c'est quoi l'intérêt de chercher des espaces ? en tout cas fin
    if ($mot === '') { return $produits;}

    // recherche par les noms de produits (priorité "primaire")
    $res= [];
    foreach($produits as $p){
        $nom = $p['nom_produit'];
        if (preg_match("#$mot#i", $nom)){
            $res[] = $p;
        }
    }

    // recherche dans la description (priorité "secondaire")
    $res= [];
    foreach($produits as $p){
        $desc = $p['description_generale'];
        if (preg_match("#$mot#i", $desc)){
            $res[] = $p;
        }
    }
    return $res;
}

/**
 * Renvoie la liste de produits avec uniquement des produits soldés
 * @author Ewen
 */
function BD_appliquer_filtre_soldes($conn, $produits) {
    $res = [];
    foreach ($produits as $p) {
        if ((int) $p['solde_max'] > 0) {
            $res[] = $p;
        }
    }
    return $res;
}

/**
* Renvoie la liste de produits ayant une note moyenne supérieure ou égale à $notemin
* @author Ewen
 */
function BD_appliquer_filtre_note($conn, $produits, $notemin = 1) {
    $stmt = $conn->prepare("SELECT id_type_produit
                            FROM Avis
                            WHERE masque = FALSE
                            GROUP BY id_type_produit
                            HAVING AVG(note) >= ?");
    $stmt->execute([(float) $notemin]);
    $ids = array_column($stmt->fetchAll(), 'id_type_produit');

    $res = [];
    foreach ($produits as $p) {
        if (in_array($p['id_type_produit'], $ids)) {
            $res[] = $p;
        }
    }
    return $res;
}

/**
* Renvoie la liste de produits dont le prix est compris entre $prixmin et $prixmax
* @author Ewen
 */
function BD_appliquer_filtre_prix($conn, $produits, $prixmin, $prixmax) {
    $res = [];
    foreach ($produits as $p) {
        if ($p['prix_min'] === null) {
            continue;
        }
        $prix = (float) $p['prix_min'];
        if ($prixmin !== null && $prixmin !== '' && $prix < (float) $prixmin) {
            continue;
        }
        if ($prixmax !== null && $prixmax !== '' && $prix > (float) $prixmax) {
            continue;
        }
        $res[] = $p;
    }
    return $res;
}

/**
* Renvoie la liste de produits avec uniquement des nouveautés
* @author Ewen
 */
function BD_appliquer_filtre_nouveautes($conn, $produits) {
    $stmt = $conn->prepare("SELECT pr.id_type_produit
                            FROM Produit_Regroupement pr
                            JOIN Regroupement r ON pr.id_regroupement = r.id_regroupement
                            WHERE r.nom_regroupement = 'Nouveautés'");
    $stmt->execute();
    $ids = array_column($stmt->fetchAll(), 'id_type_produit');

    $res = [];
    foreach ($produits as $p) {
        if (in_array($p['id_type_produit'], $ids)) {
            $res[] = $p;
        }
    }
    return $res;
}

/**
 * Renvoie la liste de produits triée par prix, les produits sans prix à la fin
 * @author Ewen
 */
function BD_appliquer_tri_prix($conn, $produits, $ordre) {
    usort($produits, function ($a, $b) use ($ordre) {
        if ($a['prix_min'] === null || $b['prix_min'] === null) {
            return ($a['prix_min'] === null) <=> ($b['prix_min'] === null);
        }
        $res = (float) $a['prix_min'] <=> (float) $b['prix_min'];
        return ($ordre === 'desc') ? -$res : $res;
    });
    return $produits;
}

/**
 * Renvoie la liste de produits triée par note moyenne, les produits sans avis à la fin
 * @author Ewen
 */
function BD_appliquer_tri_note($conn, $produits, $ordre) {
    $stmt = $conn->prepare("SELECT id_type_produit, AVG(note) AS moyenne
                            FROM Avis
                            WHERE masque = FALSE
                            GROUP BY id_type_produit");
    $stmt->execute();
    $notes = array_column($stmt->fetchAll(), 'moyenne', 'id_type_produit');

    usort($produits, function ($a, $b) use ($notes, $ordre) {
        $noteA = $notes[$a['id_type_produit']] ?? null;
        $noteB = $notes[$b['id_type_produit']] ?? null;
        if ($noteA === null || $noteB === null) {
            return ($noteA === null) <=> ($noteB === null);
        }
        $res = (float) $noteA <=> (float) $noteB;
        return ($ordre === 'desc') ? -$res : $res;
    });
    return $produits;
}

/**
* Renvoie uniquement les lots
* @author Ewen
 */
function BD_appliquer_filtre_lots($conn, $produits) {
    $stmt = $conn->prepare("SELECT lp.id_article AS id_type_produit,
                                   lp.nom_lot AS nom_produit,
                                   lp.description AS description_generale,
                                   '' AS type_peau_cheveux,
                                   lp.prix_vente AS prix_initial,
                                   COALESCE(lp.prix_solde, lp.prix_vente) AS prix_min,
                                   IF(lp.prix_solde IS NOT NULL, ROUND((1 - lp.prix_solde / lp.prix_vente) * 100), 0) AS solde_max,
                                   MAX(p.chemin_photo) AS chemin_photo,
                                   MAX(p.alt_photo) AS alt_photo
                            FROM Lot_Produits lp
                            LEFT JOIN Photos p ON lp.id_article = p.id_lot AND p.photo_principale = TRUE
                            GROUP BY lp.id_article
                            ORDER BY lp.nom_lot");
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Renvoie le stock d'un article (variante ou lot), ou false si l'article n'existe pas
 * Le stock d'un lot est celui de son produit le plus limitant
 */
function BD_stock_article($conn, $idArticle) {
    $stmt = $conn->prepare("SELECT quantite FROM Variante_Produit WHERE id_article = ?");
    $stmt->execute([$idArticle]);
    $stock = $stmt->fetchColumn();

    if ($stock === false) {
        // on cherche un lot
        $stmt = $conn->prepare("SELECT MIN(FLOOR(V.quantite / CL.quantite))
                                FROM Composition_Lot CL INNER JOIN Variante_Produit V ON V.id_article = CL.id_variante
                                WHERE CL.id_lot = ?");
        $stmt->execute([$idArticle]);
        $stock = $stmt->fetchColumn();
    }

    if ($stock === false || $stock === null) {
        // une création validée est faite à la demande, elle n'a pas de stock
        $stmt = $conn->prepare("SELECT COUNT(*) FROM Personnalisation WHERE id_article = ? AND statut_validation = 'validée'");
        $stmt->execute([$idArticle]);
        if ($stmt->fetchColumn() > 0) {
            return 99;
        }
        return false;
    }
    return (int) $stock;
}

/**
 * Renvoie tous les produits vendables
 * @author Ewen
 */
function BD_tous_les_produits($conn) {
    $stmt = $conn->prepare("SELECT tp.*,
                                MIN(ROUND(vp.prix_initial * (1 - vp.pourcentage_solde / 100), 2)) AS prix_min,
                                MAX(vp.pourcentage_solde) AS solde_max,
                                MAX(p.chemin_photo) AS chemin_photo,
                                MAX(p.alt_photo) AS alt_photo,
                                MAX(vp.quantite) AS stock_restant
                            FROM Type_Produit tp
                            JOIN Categorie_Produit cp ON tp.id_type_produit = cp.id_type_produit
                            LEFT JOIN Variante_Produit vp ON tp.id_type_produit = vp.id_type_produit
                            LEFT JOIN Photos p ON vp.id_article = p.id_variante AND p.photo_principale = TRUE
                            WHERE tp.vendable_seul = TRUE
                            GROUP BY tp.id_type_produit
                            ORDER BY tp.nom_produit
    ");
    $stmt->execute();

    return $stmt->fetchAll();
}
/**
 * Renvoie le nom de la catégorie en échange de l'identifiant de celle ci
 * @author Ewen
 */
function BD_trouver_nom_categorie($conn, $idcategorie) {
    $stmt = $conn->prepare("SELECT distinct nom_categorie FROM Categorie WHERE id_categorie=?");
    $stmt->execute([$idcategorie]);

    return $stmt->fetch()[0];
}



/**
 * Récupère toutes les catégories de la base et les organise en arbre (4 niveaux max)
 * @author Ewen
 */
function BD_trouver_arbre_categories($conn) {
    $stmt = $conn->prepare("SELECT * FROM Categorie ORDER BY nom_categorie ASC");
    $stmt-> execute();

    $categories = $stmt->fetchAll();

    return construire_arbre_categories($categories, null, 1);
}

/*
 * Construis récursivement l'arbre des catégories avec 4 niveaux max
 * @author Ewen
 */
function construire_arbre_categories($categories, $idParent, $profondeur) {
    if ($profondeur > 4) {
        return [];
    }

    $arbre = [];
    foreach ($categories as $cat) {
        if ($cat['id_categorie_parent'] == $idParent) {
            $cat['enfants'] = construire_arbre_categories($categories, $cat['id_categorie'], $profondeur + 1);
            $arbre[] = $cat;
        }
    }
    return $arbre;
}

/**
 * Renvoie le chemin des catégories de la racine jusqu'à la catégorie demandée
 * Fonctionnement : requête à la catégorie puis recherche de parent jusqu'à qu'aucun parent ne soit trouvé.
 *      à la fin la liste des chemins est inversée car on attends "Produits > Categorie 1 > Sous Categorie" pas l'inverse
 * @author Ewen
 */
function BD_fil_ariane($conn, $idcategorie) {
    $chemin = [];
    $stmt = $conn->prepare("SELECT id_categorie, nom_categorie, id_categorie_parent FROM Categorie WHERE id_categorie = ?");

    while (!empty($idcategorie)) {
        $stmt->execute([$idcategorie]);
        $res = $stmt->fetchAll();

        if (empty($res)) { break; }

        $cat = $res[0];
        $chemin[] = $cat;
        $idcategorie = $cat['id_categorie_parent'];
    }

    return array_reverse($chemin);
}

/** Vérifie si la connexion est valide.
 *  Le mail est vérifié comme existant dans la base
 *  la validité du mot de passe est vérifié une fois haché
 * @author Ewen
 */
function BD_connexion_valide($conn,$mailsaisi, $mdpsaisi): bool{
    $req = $conn->prepare('SELECT email, mdp_hashe FROM Client WHERE email = :email');
    $req->execute([':email' => $mailsaisi]);
    $client = $req->fetch();

    $emailtrouve = !empty($client['email']);
    $mdpcorrect = password_verify($mdpsaisi, $client['mdp_hashe']);

    return $emailtrouve && $mdpcorrect;
}

/** Récupère les informations stockées dans la BD sur le client
 * @author Ewen 
 */
function BD_recuperer_infos_client($conn, $email){
    $stmt = $conn->prepare("SELECT * FROM Client WHERE email = ?");
    $stmt -> execute([$email]);
    $client = $stmt->fetch();
    return $client;
}

/** Trouve si l'email saisi est disponible (n'existe pas déjà) pour un compte client.
 *  @author Ewen
 */
function BD_email_pour_compte_client_disponible($conn, $mail) : bool{
    $reqMail = $conn->prepare('SELECT email FROM Client WHERE email = :email');
    $reqMail->execute([':email' => $mail]);
    $res = $reqMail->fetch();

    return empty($res['email']);
}


/** Enregistrement d'un client dans la BD 
 *  - Debut transaction
 *  - Enregistrement du client
 *  - Enregistrement de l'adresse saisie
 *  - Enregistrement du lien Client-Adresse
 *  - Fin transaction
 *  Renvoie vrai si tout s'est bien déroulé et faux sinon.
 * 
 */
function BD_enregistrement_client($conn,
                                  $nom, $prenom, $mail, $mdp, $tel,
                                  $rue, $complement, $code_postal, $ville, $pays) : bool{

    // pour que les données soient commitées uniquement en cas de réussite COMPLETE
    $conn -> beginTransaction();
    try {
        // --- ENREGISTREMENT DU CLIENT DANS Client DANS LA BASE ---
        $reqClient = $conn->prepare('INSERT INTO Client (nom, prenom, email, mdp_hashe, telephone) 
                                VALUES (:nom, :prenom, :email, :mdp_hashe, :telephone)');
        $reqClient->execute([
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':email' => $mail,
            ':mdp_hashe' => password_hash($mdp, PASSWORD_DEFAULT),
            ':telephone' => $tel,
        ]);
        $idClient = $conn->lastInsertId();

        // --- ENREGISTREMENT DE L'ADRESSE DU CLIENT DANS Adresse ---
        $reqAdr = $conn->prepare('INSERT INTO Adresse (rue, complement, code_postal, ville, pays) 
                                VALUES (:rue, :complement, :code_postal, :ville, :pays)');
        $reqAdr->execute([
            ':rue' => $rue,
            ':complement' => $complement,
            ':code_postal' => $code_postal,
            ':ville' => $ville,
            ':pays' => $pays
        ]);
        $idAdr = $conn->lastInsertId();

        // --- ON RELIE LE CLIENT ET SON ADRESSE DANS Client_Adresse ---
        $reqClientAdr = $conn->prepare('INSERT INTO Client_Adresse (id_client, id_adresse) 
                                        VALUES (:id_client, :id_adresse)');
        $reqClientAdr->execute([
            ':id_client' => $idClient,
            ':id_adresse' => $idAdr
        ]);

        // FIN
        // là c'est bon, tout s'est déroulé sans erreur alors commit
        $conn->commit();
        return true;
    } catch (PDOException $e){
        // erreur inconnue : on remballe et on signale
        $conn->rollBack();
        return false;
    }
}

/**
 * Renvoie les produits à mettre en avant sur la page d'accueil : les nouveautés et les produits soldés 
 * Une liste vide veut dire que la section ne doit pas être affichée
 * @author Malan
 */
function BD_produits_accueil($conn) {
    $produits = BD_tous_les_produits($conn);

    return [ 'nouveautes' => BD_appliquer_filtre_nouveautes($conn, $produits), 'soldes'     => BD_appliquer_filtre_soldes($conn, $produits)];
}

/**
 * Renvoie l'identifiant du client à partir de son e-mail
 * @author Malan
 */
function BD_id_client($conn, $email) {
    $stmt = $conn->prepare("SELECT id_client FROM Client WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetchColumn();
}

/**
 * Renvoie true si le produit est déjà dans les favoris du client
 * @author Malan
 */
function BD_est_favori($conn, $idClient, $idProduit) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Favoris WHERE id_client = ? AND id_type_produit = ?");
    $stmt->execute([$idClient, $idProduit]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Ajoute un produit aux favoris du client
 * @author Malan
 */
function BD_ajouter_favori($conn, $idClient, $idProduit) {
    // Le produit doit exister
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Type_Produit WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);
    $produitExiste = $stmt->fetchColumn() > 0;

    // Pas de doublon : on n'ajoute pas un produit déjà en favori
    if ($produitExiste && !BD_est_favori($conn, $idClient, $idProduit)) {
        $stmt = $conn->prepare("INSERT INTO Favoris (id_client, id_type_produit) VALUES (?, ?)");
        $stmt->execute([$idClient, $idProduit]);
    }
}

/**
 * Retire un produit des favoris du client
 * @author Malan
 */
function BD_supprimer_favori($conn, $idClient, $idProduit) {
    $stmt = $conn->prepare("DELETE FROM Favoris WHERE id_client = ? AND id_type_produit = ?");
    $stmt->execute([$idClient, $idProduit]);
}

/**
 * Renvoie le nombre de favoris du client, pour incrémenter/décrementer le compteur de l'en-tête
 * @author Malan
 */
function BD_nb_favoris($conn, $idClient) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Favoris WHERE id_client = ?");
    $stmt->execute([$idClient]);
    return $stmt->fetchColumn();
}

/**
 * Renvoie les produits favoris du client, le dernier ajouté en premier
 * @author Malan
 */
function BD_favoris_client($conn, $idClient) {
    $stmt = $conn->prepare("SELECT tp.id_type_produit, tp.nom_produit,
                                MIN(ROUND(vp.prix_initial * (1 - vp.pourcentage_solde / 100), 2)) AS prix_min,
                                MAX(vp.pourcentage_solde) AS solde_max,
                                MAX(p.chemin_photo) AS chemin_photo,
                                MAX(p.alt_photo) AS alt_photo,
                                MAX(vp.quantite) AS stock_restant
                            FROM Favoris f
                            INNER JOIN Type_Produit tp ON tp.id_type_produit = f.id_type_produit
                            LEFT JOIN Variante_Produit vp ON vp.id_type_produit = tp.id_type_produit
                            LEFT JOIN Photos p ON p.id_variante = vp.id_article AND p.photo_principale = TRUE
                            WHERE f.id_client = ?
                            GROUP BY tp.id_type_produit, tp.nom_produit, f.date_ajout
                            ORDER BY f.date_ajout DESC, tp.nom_produit");
    $stmt->execute([$idClient]);
    return $stmt->fetchAll();
}

/**
 * Enregistre une action de l'administrateur dans le journal
 * La date et l'heure sont ajoutées automatiquement par la base
 * $type vaut 'Création', 'Modification' ou 'Suppression'
 * $element décrit ce qui a été modifié, par exemple 'commande n°12'
 * @author Malan
 */
function BD_ajouter_action_journal($conn, $idAdmin, $type, $element) {
    $description = $type . ' : ' . $element;
    $stmt = $conn->prepare("INSERT INTO Ligne_Journal_Action (description, id_admin) VALUES (?, ?)");
    $stmt->execute([$description, $idAdmin]);
}

/**
 * Renvoie toutes les actions du journal, de la plus récente à la plus ancienne
 * @author Malan
 */
function BD_actions_journal($conn) {
    $stmt = $conn->prepare("SELECT j.date_action, j.description, a.nom, a.prenom
                            FROM Ligne_Journal_Action j
                            INNER JOIN Admin a ON a.id_admin = j.id_admin
                            ORDER BY j.date_action DESC, j.id_ligne DESC");
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Renvoie tous les aromes présents dans la BD
 *  @author Ewen
 */
function BD_get_aromes($conn){
    $stmt = $conn->prepare("SELECT id_arome, nom_arome, famille_olfactive FROM Arome
                            ORDER BY famille_olfactive DESC");
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Enregistre une création et ses aromes, renvoie false si echec de l'ajout (nom déjà existant) ou true sinon
 *  @author Ewen
 */
function BD_ajouter_creation($conn, $idClient, $nom, $format, $prix, $composition){
    try {
        $conn->beginTransaction();
        $conn->exec("INSERT INTO Article (type_article) VALUES ('PERSONNALISATION')");
        $idArticle = $conn->lastInsertId();
        $stmt = $conn->prepare("INSERT INTO Personnalisation (id_article, nom_creation, format_contenance, prix_creation, id_client)
                                VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$idArticle, $nom, $format, $prix, $idClient]);
        $stmt = $conn->prepare("INSERT INTO Ligne_Arome (id_personnalisation, id_arome, dosage_pourcent) VALUES (?, ?, ?)");
        foreach ($composition as $idArome => $dosage){
            $stmt->execute([$idArticle, $idArome, $dosage]);
        }
        $conn->commit();
        return true;
    } catch (PDOException $e) {
        $conn->rollBack();
        return false;
    }
}

/** Renvoie les créations d'un client (plus récente en premier)
 *  @author Ewen
 */
function BD_creations_client($conn, $idClient){
    $stmt = $conn->prepare("SELECT id_article, nom_creation, date_creation, format_contenance, prix_creation, statut_validation
                            FROM Personnalisation WHERE id_client = ? ORDER BY id_article DESC");
    $stmt->execute([$idClient]);
    return $stmt->fetchAll();
}

/** Renvoie, parmi les articles du panier, les créations validées appartenant au client,
 *  avec les mêmes colonnes que les variantes
 *  @author Ewen
 */
function BD_creations_panier($conn, $ids, $email){
    $marques = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT p.id_article, 99 AS stock, p.nom_creation AS nom_produit, p.format_contenance AS nom_variante,
                                   p.prix_creation AS prix_initial, p.prix_creation AS prix, 0 AS pourcentage_solde
                            FROM Personnalisation p INNER JOIN Client c ON c.id_client = p.id_client
                            WHERE p.statut_validation = 'validée' AND c.email = ? AND p.id_article IN ($marques)");
    $stmt->execute(array_merge([$email], array_values($ids)));
    return $stmt->fetchAll();
}

/** Renvoie les créations de tous les clients avec leur composition, celles à valider en premier
 *  @author Ewen
 */
function BD_toutes_creations($conn){
    $stmt = $conn->prepare("SELECT p.id_article, c.email, p.nom_creation, p.format_contenance, p.prix_creation, p.statut_validation,
                                   GROUP_CONCAT(CONCAT(a.nom_arome, ' ', l.dosage_pourcent, ' %') SEPARATOR ', ') AS composition
                            FROM Personnalisation p
                            INNER JOIN Client c ON c.id_client = p.id_client
                            INNER JOIN Ligne_Arome l ON l.id_personnalisation = p.id_article
                            INNER JOIN Arome a ON a.id_arome = l.id_arome
                            GROUP BY p.id_article, c.email, p.nom_creation, p.format_contenance, p.prix_creation, p.statut_validation
                            ORDER BY p.statut_validation = 'à valider' DESC, p.id_article DESC");
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Valide ou refuse une création encore à valider, renvoie true si elle a été modifiée
 *  @author Ewen
 */
function BD_changer_statut_creation($conn, $idArticle, $statut){
    $stmt = $conn->prepare("UPDATE Personnalisation SET statut_validation = ? WHERE id_article = ? AND statut_validation = 'à valider'");
    $stmt->execute([$statut, $idArticle]);
    return $stmt->rowCount() > 0;
}

?>