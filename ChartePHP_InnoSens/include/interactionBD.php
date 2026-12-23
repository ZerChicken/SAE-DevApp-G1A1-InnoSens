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
                            WHERE tp.vendable_seul = TRUE AND tp.actif = TRUE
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
        if (preg_match("#$mot#iu", $nom)){
            $res[] = $p;
        }
    }

    // recherche dans la description (priorité "secondaire"), sans reprendre ceux trouvés par leur nom
    foreach($produits as $p){
        $nom = $p['nom_produit'];
        $desc = $p['description_generale'] ?? '';
        if (!preg_match("#$mot#iu", $nom) && preg_match("#$mot#iu", $desc)){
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
 * Pour un produit retiré de la vente, la fonction renvoie 0, même s'il reste du stock dans la base
 */
function BD_stock_article($conn, $idArticle) {
    $stmt = $conn->prepare("SELECT v.quantite * tp.actif
                            FROM Variante_Produit v
                            INNER JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                            WHERE v.id_article = ?");
    $stmt->execute([$idArticle]);
    $stock = $stmt->fetchColumn();

    if ($stock === false) {
        // on cherche un lot
        $stmt = $conn->prepare("SELECT MIN(FLOOR(V.quantite * TP.actif / CL.quantite))
                                FROM Composition_Lot CL INNER JOIN Variante_Produit V ON V.id_article = CL.id_variante
                                                        INNER JOIN Type_Produit TP ON TP.id_type_produit = V.id_type_produit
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
                                MIN(vp.prix_initial) AS prix_initial,
                                MAX(vp.quantite) AS stock_restant
                            FROM Type_Produit tp
                            JOIN Categorie_Produit cp ON tp.id_type_produit = cp.id_type_produit
                            LEFT JOIN Variante_Produit vp ON tp.id_type_produit = vp.id_type_produit
                            LEFT JOIN Photos p ON vp.id_article = p.id_variante AND p.photo_principale = TRUE
                            WHERE tp.vendable_seul = TRUE AND tp.actif = TRUE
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

    $res = $stmt->fetchAll();

    if (empty($res)) { return ''; }

    return $res[0]['nom_categorie'];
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
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Type_Produit WHERE id_type_produit = ? AND actif = TRUE");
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
    $stmt = $conn->prepare("SELECT COUNT(*)
                            FROM Favoris f
                            INNER JOIN Type_Produit tp ON tp.id_type_produit = f.id_type_produit
                            WHERE f.id_client = ? AND tp.actif = TRUE");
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
                            WHERE f.id_client = ? AND tp.actif = TRUE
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

/* =====================================================================
 * Administration : stocks, connexion (US35, US37)
 * ===================================================================== */

/**
 * Renvoie toutes les variantes avec le nom de leur produit, leur stock et leur stock minimum
 * @author Uriel
 */
function BD_variantes_stock($conn) {
    $req = $conn->prepare('SELECT v.id_article, t.nom_produit, v.nom_variante, v.contenance_taille, v.quantite, v.seuil_alerte_stock
                           FROM Variante_Produit v
                           JOIN Type_Produit t ON t.id_type_produit = v.id_type_produit
                           ORDER BY t.nom_produit, v.nom_variante');
    $req->execute();
    return $req->fetchAll();
}

/**
 * Renvoie le nom d'une variante, ou false si elle n'existe pas
 * @author Uriel
 */
function BD_nom_variante($conn, $idArticle) {
    $req = $conn->prepare('SELECT nom_variante FROM Variante_Produit WHERE id_article = :id');
    $req->execute([':id' => $idArticle]);
    return $req->fetchColumn();
}

/**
 * Met à jour le stock et le stock minimum d'une variante
 * @author Uriel
 */
function BD_maj_stock_variante($conn, $idArticle, $quantite, $seuil) {
    $req = $conn->prepare('UPDATE Variante_Produit SET quantite = :quantite, seuil_alerte_stock = :seuil WHERE id_article = :id');
    $req->execute([
        ':quantite' => (int) $quantite,
        ':seuil'    => (int) $seuil,
        ':id'       => $idArticle
    ]);
}

/**
 * Renvoie l'administrateur qui a cet e-mail (id, nom, prénom, mot de passe haché), ou false
 * @author Uriel
 */
function BD_admin_par_email($conn, $email) {
    $req = $conn->prepare('SELECT id_admin, nom, prenom, mdp_hashe FROM Admin WHERE email = :email');
    $req->execute([':email' => $email]);
    return $req->fetch();
}

/* =====================================================================
 * Espace client : informations, mot de passe, adresses (US04, US26)
 * ===================================================================== */

/**
 * Renvoie true si l'e-mail est déjà utilisé par un AUTRE client que celui connecté
 * @author Uriel
 */
function BD_email_pris_par_autre_client($conn, $email, $emailActuel) : bool {
    $req = $conn->prepare('SELECT email FROM Client WHERE email = :email AND email <> :actuel');
    $req->execute([':email' => $email, ':actuel' => $emailActuel]);
    return $req->fetch() !== false;
}

/**
 * Met à jour le nom, le prénom, l'e-mail et le téléphone du client connecté
 * @author Uriel
 */
function BD_maj_infos_client($conn, $emailActuel, $nom, $prenom, $email, $tel) {
    $req = $conn->prepare('UPDATE Client SET nom = :nom, prenom = :prenom, email = :email, telephone = :tel
                           WHERE email = :actuel');
    $req->execute([
        ':nom'    => $nom,
        ':prenom' => $prenom,
        ':email'  => $email,
        ':tel'    => empty($tel) ? null : $tel,
        ':actuel' => $emailActuel
    ]);
}

/**
 * Renvoie le mot de passe haché du client, ou false si l'e-mail est inconnu
 * @author Uriel
 */
function BD_mdp_hashe_client($conn, $email) {
    $req = $conn->prepare('SELECT mdp_hashe FROM Client WHERE email = :email');
    $req->execute([':email' => $email]);
    return $req->fetchColumn();
}

/**
 * Enregistre le nouveau mot de passe du client, haché
 * @author Uriel
 */
function BD_maj_mdp_client($conn, $email, $nouveauMdp) {
    $req = $conn->prepare('UPDATE Client SET mdp_hashe = :mdp WHERE email = :email');
    $req->execute([
        ':mdp'   => password_hash($nouveauMdp, PASSWORD_DEFAULT),
        ':email' => $email
    ]);
}

/**
 * Renvoie les adresses du client connecté
 * @author Uriel
 */
function BD_adresses_client($conn, $email) {
    $req = $conn->prepare('SELECT a.id_adresse, a.rue, a.complement, a.code_postal, a.ville, a.pays
                           FROM Adresse a
                           JOIN Client_Adresse ca ON ca.id_adresse = a.id_adresse
                           JOIN Client c ON c.id_client = ca.id_client
                           WHERE c.email = :email');
    $req->execute([':email' => $email]);
    return $req->fetchAll();
}

/**
 * Renvoie une adresse du client connecté, ou false si elle n'existe pas ou appartient à un autre client
 * @author Uriel
 */
function BD_adresse_client($conn, $idAdresse, $email) {
    $req = $conn->prepare('SELECT a.rue, a.complement, a.code_postal, a.ville, a.pays
                           FROM Adresse a
                           JOIN Client_Adresse ca ON ca.id_adresse = a.id_adresse
                           JOIN Client c ON c.id_client = ca.id_client
                           WHERE a.id_adresse = :id AND c.email = :email');
    $req->execute([':id' => $idAdresse, ':email' => $email]);
    return $req->fetch();
}

/**
 * Renvoie true si l'adresse est dans le carnet du client
 * @author Uriel
 */
function BD_adresse_appartient_au_client($conn, $idAdresse, $idClient) : bool {
    $req = $conn->prepare('SELECT id_adresse FROM Client_Adresse WHERE id_adresse = :id AND id_client = :client');
    $req->execute([':id' => $idAdresse, ':client' => $idClient]);
    return $req->fetch() !== false;
}

/**
 * Modifie une adresse
 * @author Uriel
 */
function BD_modifier_adresse($conn, $idAdresse, $rue, $complement, $cp, $ville, $pays) {
    $req = $conn->prepare('UPDATE Adresse SET rue = :rue, complement = :complement, code_postal = :cp, ville = :ville, pays = :pays
                           WHERE id_adresse = :id');
    $req->execute([':rue' => $rue, ':complement' => $complement, ':cp' => $cp, ':ville' => $ville, ':pays' => $pays, ':id' => $idAdresse]);
}

/**
 * Ajoute une adresse au carnet du client : l'adresse puis le lien avec le client, dans une transaction
 * Renvoie true si tout s'est bien passé, false sinon (rien n'est enregistré)
 * @author Uriel
 */
function BD_ajouter_adresse_client($conn, $idClient, $rue, $complement, $cp, $ville, $pays) : bool {
    $conn->beginTransaction();
    try {
        $req = $conn->prepare('INSERT INTO Adresse (rue, complement, code_postal, ville, pays)
                               VALUES (:rue, :complement, :cp, :ville, :pays)');
        $req->execute([':rue' => $rue, ':complement' => $complement, ':cp' => $cp, ':ville' => $ville, ':pays' => $pays]);
        $idAdresse = $conn->lastInsertId();

        $req = $conn->prepare('INSERT INTO Client_Adresse (id_client, id_adresse) VALUES (:client, :adresse)');
        $req->execute([':client' => $idClient, ':adresse' => $idAdresse]);

        $conn->commit();
        return true;
    } catch (PDOException $e) {
        $conn->rollBack();
        return false;
    }
}

/**
 * Renvoie true si une commande pas encore livrée utilise l'adresse (livraison ou facturation)
 * @author Uriel
 */
function BD_adresse_utilisee_commande_en_cours($conn, $idAdresse) : bool {
    $req = $conn->prepare("SELECT COUNT(*) FROM Commande
                           WHERE (id_adresse_livraison = :id1 OR id_adresse_facturation = :id2)
                           AND statut_commande <> 'livrée'");
    $req->execute([':id1' => $idAdresse, ':id2' => $idAdresse]);
    return $req->fetchColumn() > 0;
}

/**
 * Retire une adresse du carnet du client, dans une transaction.
 * L'adresse elle-même n'est supprimée que si aucune commande (livrée) ne la référence encore.
 * Renvoie true si tout s'est bien passé, false sinon
 * @author Uriel
 */
function BD_supprimer_adresse_client($conn, $idAdresse, $idClient) : bool {
    $conn->beginTransaction();
    try {
        $req = $conn->prepare('DELETE FROM Client_Adresse WHERE id_adresse = :id AND id_client = :client');
        $req->execute([':id' => $idAdresse, ':client' => $idClient]);

        $req = $conn->prepare('SELECT COUNT(*) FROM Commande WHERE id_adresse_livraison = :id1 OR id_adresse_facturation = :id2');
        $req->execute([':id1' => $idAdresse, ':id2' => $idAdresse]);
        if ($req->fetchColumn() == 0) {
            $req = $conn->prepare('DELETE FROM Adresse WHERE id_adresse = :id');
            $req->execute([':id' => $idAdresse]);
        }

        $conn->commit();
        return true;
    } catch (PDOException $e) {
        $conn->rollBack();
        return false;
    }
}

/* =====================================================================
 * Modération des avis (US41)
 * ===================================================================== */

/**
 * Renvoie tous les avis avec le produit et le client, du plus récent au plus ancien
 * @author Uriel
 */
function BD_avis_moderation($conn) {
    $req = $conn->prepare('SELECT a.id_avis, a.titre, a.description, a.note, a.date_avis, a.masque,
                                  a.reponse_admin, a.date_reponse, a.id_type_produit,
                                  tp.nom_produit, c.prenom, c.nom,
                                  (SELECT COUNT(*) FROM Photos p WHERE p.id_avis = a.id_avis) AS nb_photos
                           FROM Avis a
                           JOIN Type_Produit tp ON tp.id_type_produit = a.id_type_produit
                           JOIN Client c ON c.id_client = a.id_client
                           ORDER BY a.date_avis DESC, a.id_avis DESC');
    $req->execute();
    return $req->fetchAll();
}

/**
 * Renvoie un avis (avec le nom du produit), ou false s'il n'existe pas
 * @author Uriel
 */
function BD_avis_par_id($conn, $idAvis) {
    $req = $conn->prepare('SELECT a.id_avis, a.masque, a.reponse_admin, tp.nom_produit
                           FROM Avis a
                           JOIN Type_Produit tp ON tp.id_type_produit = a.id_type_produit
                           WHERE a.id_avis = :id');
    $req->execute([':id' => $idAvis]);
    return $req->fetch();
}

/**
 * Masque (true) ou réaffiche (false) un avis : un avis masqué n'est plus affiché ni compté dans la note moyenne
 * @author Uriel
 */
function BD_masquer_avis($conn, $idAvis, $masque) {
    $req = $conn->prepare('UPDATE Avis SET masque = :masque WHERE id_avis = :id');
    $req->execute([':masque' => $masque ? 1 : 0, ':id' => $idAvis]);
}

/**
 * Supprime définitivement un avis : ses photos d'abord, puis l'avis, dans une transaction.
 * Renvoie les chemins des photos supprimées (pour effacer les fichiers), ou false en cas d'erreur
 * @author Uriel
 */
function BD_supprimer_avis($conn, $idAvis) {
    $conn->beginTransaction();
    try {
        $req = $conn->prepare('SELECT chemin_photo FROM Photos WHERE id_avis = :id');
        $req->execute([':id' => $idAvis]);
        $chemins = $req->fetchAll(PDO::FETCH_COLUMN);

        $req = $conn->prepare('DELETE FROM Photos WHERE id_avis = :id');
        $req->execute([':id' => $idAvis]);
        $req = $conn->prepare('DELETE FROM Avis WHERE id_avis = :id');
        $req->execute([':id' => $idAvis]);

        $conn->commit();
        return $chemins;
    } catch (PDOException $e) {
        $conn->rollBack();
        return false;
    }
}

/**
 * Enregistre la réponse de la boutique à un avis, avec la date du jour et l'administrateur.
 * Une seule réponse par avis : renvoie false si l'avis a déjà une réponse
 * @author Uriel
 */
function BD_repondre_avis($conn, $idAvis, $reponse, $idAdmin) : bool {
    $req = $conn->prepare('UPDATE Avis SET reponse_admin = :reponse, date_reponse = CURRENT_DATE, id_admin = :admin
                           WHERE id_avis = :id AND reponse_admin IS NULL');
    $req->execute([':reponse' => $reponse, ':admin' => $idAdmin, ':id' => $idAvis]);
    return $req->rowCount() > 0;
}

/* =====================================================================
 * Procédures stockées (TS16)
 * ===================================================================== */

/**
 * Lance la procédure stockée bloquerComptes : désactive les comptes des clients qui ont
 * au moins $seuil commandes impayées (la procédure écrit elle-même chaque blocage dans le journal).
 * Renvoie le nombre de comptes bloqués. Les erreurs de la procédure (20021 seuil invalide,
 * 20022 administrateur inexistant) remontent sous forme de PDOException.
 * @author Uriel
 */
function BD_bloquer_comptes($conn, $idAdmin, $seuil) : int {
    $req = $conn->prepare('CALL bloquerComptes(:admin, :seuil, @nbBloques)');
    $req->execute([':admin' => $idAdmin, ':seuil' => $seuil]);
    $req->closeCursor();
    return (int) $conn->query('SELECT @nbBloques')->fetchColumn();
}

/**
 * Renvoie tous les produits pour la console d'administration, même ceux retirés de la vente
 * @author Malan
 */
function BD_produits_admin($conn) {
    $stmt = $conn->prepare("SELECT tp.id_type_produit, tp.nom_produit, tp.vendable_seul, tp.actif,
                                MAX(c.nom_categorie) AS nom_categorie,
                                COUNT(vp.id_article) AS nb_variantes,
                                SUM(vp.quantite) AS stock_total
                            FROM Type_Produit tp
                            LEFT JOIN Categorie_Produit cp ON cp.id_type_produit = tp.id_type_produit
                            LEFT JOIN Categorie c ON c.id_categorie = cp.id_categorie
                            LEFT JOIN Variante_Produit vp ON vp.id_type_produit = tp.id_type_produit
                            GROUP BY tp.id_type_produit, tp.nom_produit, tp.vendable_seul, tp.actif
                            ORDER BY tp.nom_produit");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Renvoie un produit avec l'identifiant de sa catégorie, ou false s'il n'existe pas
 * @author Malan
 */
function BD_produit($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT tp.*, cp.id_categorie
                            FROM Type_Produit tp
                            LEFT JOIN Categorie_Produit cp ON cp.id_type_produit = tp.id_type_produit
                            WHERE tp.id_type_produit = ?");
    $stmt->execute([$idProduit]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Renvoie true si un autre produit porte déjà ce nom
 * @author Malan
 */
function BD_nom_produit_existe($conn, $nom, $idProduit) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Type_Produit WHERE nom_produit = ? AND id_type_produit <> ?");
    $stmt->execute([$nom, $idProduit]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Renvoie true si la catégorie existe
 * @author Malan
 */
function BD_categorie_existe($conn, $idCategorie) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Categorie WHERE id_categorie = ?");
    $stmt->execute([$idCategorie]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Crée un produit dans une catégorie et renvoie son identifiant
 * Il n'est pas encore en vente, car il n'a pas de variante
 * $infos contient les colonnes du produit : nom_produit, description_generale...
 * @author Malan
 */
function BD_ajouter_produit($conn, $infos, $idCategorie) {
    $conn->beginTransaction();
    $stmt = $conn->prepare("INSERT INTO Type_Produit (nom_produit, description_generale, aspects_techniques,
                                commentaire_entretien, composition_inci, conseils_utilisation, precautions_emploi,
                                type_peau_cheveux, notes_olfactives, texture, temps_pose, niveau_fixation, matiere,
                                vendable_seul, actif)
                            VALUES (:nom_produit, :description_generale, :aspects_techniques,
                                :commentaire_entretien, :composition_inci, :conseils_utilisation, :precautions_emploi,
                                :type_peau_cheveux, :notes_olfactives, :texture, :temps_pose, :niveau_fixation, :matiere,
                                :vendable_seul, FALSE)");
    $stmt->execute($infos);
    $idProduit = $conn->lastInsertId();

    $stmt = $conn->prepare("INSERT INTO Categorie_Produit (id_categorie, id_type_produit) VALUES (?, ?)");
    $stmt->execute([$idCategorie, $idProduit]);
    $conn->commit();

    return $idProduit;
}

/**
 * Modifie les informations et la catégorie d'un produit
 * @author Malan
 */
function BD_modifier_produit($conn, $idProduit, $infos, $idCategorie) {
    $conn->beginTransaction();
    $infos['id_type_produit'] = $idProduit;
    $stmt = $conn->prepare("UPDATE Type_Produit
                            SET nom_produit = :nom_produit, description_generale = :description_generale,
                                aspects_techniques = :aspects_techniques, commentaire_entretien = :commentaire_entretien,
                                composition_inci = :composition_inci, conseils_utilisation = :conseils_utilisation,
                                precautions_emploi = :precautions_emploi, type_peau_cheveux = :type_peau_cheveux,
                                notes_olfactives = :notes_olfactives, texture = :texture, temps_pose = :temps_pose,
                                niveau_fixation = :niveau_fixation, matiere = :matiere, vendable_seul = :vendable_seul
                            WHERE id_type_produit = :id_type_produit");
    $stmt->execute($infos);

    // On remplace l'ancienne catégorie par la nouvelle
    $stmt = $conn->prepare("DELETE FROM Categorie_Produit WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);
    $stmt = $conn->prepare("INSERT INTO Categorie_Produit (id_categorie, id_type_produit) VALUES (?, ?)");
    $stmt->execute([$idCategorie, $idProduit]);
    $conn->commit();
}

/**
 * Renvoie le nombre de variantes d'un produit
 * @author Malan
 */
function BD_nb_variantes($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Variante_Produit WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);
    return $stmt->fetchColumn();
}

/**
 * Renvoie true si le produit a déjà été commandé ou s'il fait partie d'un lot
 * Dans ce cas, on ne peut pas le supprimer de la base
 * @author Malan
 */
function BD_produit_utilise($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT COUNT(*)
                            FROM Ligne_Commande lc
                            INNER JOIN Variante_Produit vp ON vp.id_article = lc.id_article
                            WHERE vp.id_type_produit = ?");
    $stmt->execute([$idProduit]);
    $nbCommandes = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*)
                            FROM Composition_Lot cl
                            INNER JOIN Variante_Produit vp ON vp.id_article = cl.id_variante
                            WHERE vp.id_type_produit = ?");
    $stmt->execute([$idProduit]);
    $nbLots = $stmt->fetchColumn();

    return $nbCommandes > 0 || $nbLots > 0;
}

/**
 * Permets de changer l'état d'un produit 
 * @author Malan
 */
function BD_changer_vente_produit($conn, $idProduit, $actif) {
    $stmt = $conn->prepare("UPDATE Type_Produit SET actif = ? WHERE id_type_produit = ?");
    $stmt->execute([$actif, $idProduit]);
}

/**
 * Supprime un produit et tout ce qui dépend de lui
 * @author Malan
 */
function BD_supprimer_produit($conn, $idProduit) {
    // On garde les identifiants des variantes, pour supprimer aussi leurs articles
    $stmt = $conn->prepare("SELECT id_article FROM Variante_Produit WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);
    $variantes = $stmt->fetchAll();

    $conn->beginTransaction();
    foreach ($variantes as $variante) {
        $idArticle = $variante['id_article'];
        $stmt = $conn->prepare("DELETE FROM Photos WHERE id_variante = ?");
        $stmt->execute([$idArticle]);
        $stmt = $conn->prepare("DELETE FROM Variante_Produit WHERE id_article = ?");
        $stmt->execute([$idArticle]);
        $stmt = $conn->prepare("DELETE FROM Article WHERE id_article = ?");
        $stmt->execute([$idArticle]);
    }
    $stmt = $conn->prepare("DELETE FROM Favoris WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);
    $stmt = $conn->prepare("DELETE FROM Produit_Regroupement WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);
    $stmt = $conn->prepare("DELETE FROM Produit_Apparente WHERE id_type_produit_1 = ? OR id_type_produit_2 = ?");
    $stmt->execute([$idProduit, $idProduit]);
    $stmt = $conn->prepare("DELETE FROM Categorie_Produit WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);
    $stmt = $conn->prepare("DELETE FROM Type_Produit WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);
    $conn->commit();
}

/**
 * Renvoie toutes les variantes d'un produit
 * @author Malan
 */
function BD_variantes_produit($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT * FROM Variante_Produit WHERE id_type_produit = ? ORDER BY id_article");
    $stmt->execute([$idProduit]);
    return $stmt->fetchAll();
}

/**
 * Renvoie une variante, ou false si elle n'existe pas
 * @author Malan
 */
function BD_variante($conn, $idArticle) {
    $stmt = $conn->prepare("SELECT * FROM Variante_Produit WHERE id_article = ?");
    $stmt->execute([$idArticle]);
    return $stmt->fetch();
}

/**
 * Renvoie true si le produit a une autre variante avec ce nom et cette contenance
 * @author Malan
 */
function BD_variante_existe($conn, $idProduit, $nom, $contenance, $idArticle) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Variante_Produit
                            WHERE id_type_produit = ? AND nom_variante = ? AND contenance_taille = ? AND id_article <> ?");
    $stmt->execute([$idProduit, $nom, $contenance, $idArticle]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Ajoute une variante à un produit
 * On crée d'abord l'article, puis la variante avec le même identifiant
 * $infos contient les colonnes de la variante : nom_variante, prix_initial...
 * @author Malan
 */
function BD_ajouter_variante($conn, $idProduit, $infos) {
    $conn->beginTransaction();
    $stmt = $conn->prepare("INSERT INTO Article (type_article) VALUES ('VARIANTE')");
    $stmt->execute();

    $infos['id_article'] = $conn->lastInsertId();
    $infos['id_type_produit'] = $idProduit;
    $stmt = $conn->prepare("INSERT INTO Variante_Produit (id_article, nom_variante, description, contenance_taille,
                                prix_initial, pourcentage_solde, quantite, seuil_alerte_stock, id_type_produit)
                            VALUES (:id_article, :nom_variante, :description, :contenance_taille,
                                :prix_initial, :pourcentage_solde, :quantite, :seuil_alerte_stock, :id_type_produit)");
    $stmt->execute($infos);
    $conn->commit();
}

/**
 * Modifie une variante
 * @author Malan
 */
function BD_modifier_variante($conn, $idArticle, $infos) {
    $infos['id_article'] = $idArticle;
    $stmt = $conn->prepare("UPDATE Variante_Produit
                            SET nom_variante = :nom_variante, description = :description,
                                contenance_taille = :contenance_taille, prix_initial = :prix_initial,
                                pourcentage_solde = :pourcentage_solde, quantite = :quantite,
                                seuil_alerte_stock = :seuil_alerte_stock
                            WHERE id_article = :id_article");
    $stmt->execute($infos);
}

/**
 * Renvoie true si la variante a déjà été commandée ou si elle fait partie d'un lot
 * Dans ce cas, on ne peut pas la supprimer de la base
 * @author Malan
 */
function BD_variante_utilisee($conn, $idArticle) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Ligne_Commande WHERE id_article = ?");
    $stmt->execute([$idArticle]);
    $nbCommandes = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM Composition_Lot WHERE id_variante = ?");
    $stmt->execute([$idArticle]);
    $nbLots = $stmt->fetchColumn();

    return $nbCommandes > 0 || $nbLots > 0;
}

/**
 * Supprime une variante, ses photos et son article
 * @author Malan
 */
function BD_supprimer_variante($conn, $idArticle) {
    $conn->beginTransaction();
    $stmt = $conn->prepare("DELETE FROM Photos WHERE id_variante = ?");
    $stmt->execute([$idArticle]);
    $stmt = $conn->prepare("DELETE FROM Variante_Produit WHERE id_article = ?");
    $stmt->execute([$idArticle]);
    $stmt = $conn->prepare("DELETE FROM Article WHERE id_article = ?");
    $stmt->execute([$idArticle]);
    $conn->commit();
}

/**
 * Renvoie les photos d'une variante, la principale en premier
 * @author Malan
 */
function BD_photos_variante($conn, $idArticle) {
    $stmt = $conn->prepare("SELECT * FROM Photos WHERE id_variante = ? ORDER BY photo_principale DESC, id_photo");
    $stmt->execute([$idArticle]);
    return $stmt->fetchAll();
}

/**
 * Renvoie une photo, ou false si elle n'existe pas
 * @author Malan
 */
function BD_photo($conn, $idPhoto) {
    $stmt = $conn->prepare("SELECT * FROM Photos WHERE id_photo = ?");
    $stmt->execute([$idPhoto]);
    return $stmt->fetch();
}

/**
 * Ajoute une photo à une variante, $type vaut 'normale', 'principale' ou 'texture'
 * @author Malan
 */
function BD_ajouter_photo($conn, $idArticle, $chemin, $alt, $type) {
    $texture = 0;
    if ($type == 'texture') {
        $texture = 1;
    }
    $stmt = $conn->prepare("INSERT INTO Photos (chemin_photo, alt_photo, texture, id_variante) VALUES (?, ?, ?, ?)");
    $stmt->execute([$chemin, $alt, $texture, $idArticle]);

    if ($type == 'principale') {
        BD_choisir_photo_principale($conn, $conn->lastInsertId(), $idArticle);
    } else {
        BD_verifier_photo_principale($conn, $idArticle);
    }
}

/**
 * Choisit la photo principale d'une variante : il n'y en a qu'une, donc on enlève l'ancienne
 * @author Malan
 */
function BD_choisir_photo_principale($conn, $idPhoto, $idArticle) {
    $stmt = $conn->prepare("UPDATE Photos SET photo_principale = FALSE WHERE id_variante = ?");
    $stmt->execute([$idArticle]);
    $stmt = $conn->prepare("UPDATE Photos SET photo_principale = TRUE WHERE id_photo = ?");
    $stmt->execute([$idPhoto]);
}

/**
 * Si la variante n'a pas de photo principale, sa première photo normale le devient
 * @author Malan
 */
function BD_verifier_photo_principale($conn, $idArticle) {
    $photos = BD_photos_variante($conn, $idArticle);
    foreach ($photos as $photo) {
        if ($photo['photo_principale']) {
            return;
        }
    }
    foreach ($photos as $photo) {
        if (!$photo['texture']) {
            BD_choisir_photo_principale($conn, $photo['id_photo'], $idArticle);
            return;
        }
    }
}

/**
 * Supprime une photo d'une variante
 * @author Malan
 */
function BD_supprimer_photo($conn, $idPhoto, $idArticle) {
    $stmt = $conn->prepare("DELETE FROM Photos WHERE id_photo = ?");
    $stmt->execute([$idPhoto]);
    BD_verifier_photo_principale($conn, $idArticle);
}

/**
 * Renvoie tous les regroupements (Nouveautés, Soldes...)
 * @author Malan
 */
function BD_regroupements($conn) {
    $stmt = $conn->prepare("SELECT * FROM Regroupement ORDER BY nom_regroupement");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Renvoie les identifiants des regroupements d'un produit
 * @author Malan
 */
function BD_regroupements_produit($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT id_regroupement FROM Produit_Regroupement WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);
    return array_column($stmt->fetchAll(), 'id_regroupement');
}

/**
 * Remplace les regroupements d'un produit par ceux qui ont été cochés
 * @author Malan
 */
function BD_modifier_regroupements($conn, $idProduit, $idsCoches) {
    $conn->beginTransaction();
    $stmt = $conn->prepare("DELETE FROM Produit_Regroupement WHERE id_type_produit = ?");
    $stmt->execute([$idProduit]);

    // On parcourt les regroupements de la base : un identifiant inventé est donc ignoré
    foreach (BD_regroupements($conn) as $regroupement) {
        if (in_array($regroupement['id_regroupement'], $idsCoches)) {
            $stmt = $conn->prepare("INSERT INTO Produit_Regroupement (id_type_produit, id_regroupement) VALUES (?, ?)");
            $stmt->execute([$idProduit, $regroupement['id_regroupement']]);
        }
    }
    $conn->commit();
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

/**
 * Renvoie toutes les pages du site dont le contenu est modifiable
 * @author Malan
 */
function BD_pages($conn) {
    $stmt = $conn->prepare("SELECT * FROM Page ORDER BY page_fixe DESC, titre");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Renvoie une page, ou false si elle n'existe pas
 * @author Malan
 */
function BD_page($conn, $idPage) {
    $stmt = $conn->prepare("SELECT * FROM Page WHERE id_page = ?");
    $stmt->execute([$idPage]);
    return $stmt->fetch();
}

/**
 * Renvoie une page à partir de son slug (son nom dans l'adresse), ou false si elle n'existe pas
 * @author Malan
 */
function BD_page_par_slug($conn, $slug) {
    $stmt = $conn->prepare("SELECT * FROM Page WHERE slug = ?");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

/**
 * Indique si une autre page a déjà ce titre ($idPage vaut 0 pour une nouvelle page)
 * @author Malan
 */
function BD_titre_page_existe($conn, $titre, $idPage) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Page WHERE titre = ? AND id_page <> ?");
    $stmt->execute([$titre, $idPage]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Change le titre d'une page créée par l'administrateur
 * @author Malan
 */
function BD_modifier_titre_page($conn, $idPage, $titre) {
    $stmt = $conn->prepare("UPDATE Page SET titre = ? WHERE id_page = ?");
    $stmt->execute([$titre, $idPage]);
}

/**
 * Renvoie les blocs d'une page, rangés par numéro : $blocs[1] est le premier bloc
 * @author Malan
 */
function BD_blocs_page($conn, $slug) {
    $stmt = $conn->prepare("SELECT b.*
                            FROM Bloc_Page b
                            INNER JOIN Page p ON p.id_page = b.id_page
                            WHERE p.slug = ?
                            ORDER BY b.numero");
    $stmt->execute([$slug]);

    $blocs = [];
    foreach ($stmt->fetchAll() as $bloc) {
        $blocs[$bloc['numero']] = $bloc;
    }
    return $blocs;
}

/**
 * Enregistre les textes et l'image d'un bloc
 * @author Malan
 */
function BD_modifier_bloc($conn, $bloc) {
    $stmt = $conn->prepare("UPDATE Bloc_Page
                            SET sur_titre = ?, titre = ?, texte = ?, image = ?, texte_alternatif = ?
                            WHERE id_bloc = ?");
    $stmt->execute([$bloc['sur_titre'], $bloc['titre'], $bloc['texte'], $bloc['image'], $bloc['texte_alternatif'], $bloc['id_bloc']]);
}

/**
 * Crée une page avec un seul bloc, et renvoie son identifiant
 * $image vaut null si la page n'a pas d'image
 * @author Malan
 */
function BD_ajouter_page($conn, $titre, $slug, $texte, $image, $alt) {
    $conn->beginTransaction();
    $stmt = $conn->prepare("INSERT INTO Page (titre, slug) VALUES (?, ?)");
    $stmt->execute([$titre, $slug]);
    $idPage = $conn->lastInsertId();

    $stmt = $conn->prepare("INSERT INTO Bloc_Page (id_page, numero, emplacement, texte, image, texte_alternatif)
                            VALUES (?, 1, 'Contenu de la page', ?, ?, ?)");
    $stmt->execute([$idPage, $texte, $image, $alt]);
    $conn->commit();
    return $idPage;
}

/**
 * Renvoie le lien d'une page, à partir de la racine du site
 * @author Malan
 */
function lien_page($page) {
    if ($page['page_fixe']) {
        return 'visiteur/' . $page['slug'] . '.php';
    }
    return 'visiteur/page.php?slug=' . $page['slug'];
}

/**
 * Prépare un grand titre : la première ligne est normale, les suivantes sont en italique
 * @author Malan
 */
function titre_en_deux_lignes($titre) {
    $lignes = explode("\n", $titre, 2);
    $html = htmlentities($lignes[0]);
    if (isset($lignes[1])) {
        $html = $html . '<br><em>' . nl2br(htmlentities($lignes[1])) . '</em>';
    }
    return $html;
}

/**
 * Renvoie les lots avec leur nombre de produits distincts
 * @author Ewen
 */
function BD_lots_admin($conn) {
    $stmt = $conn->query("SELECT l.id_article, l.nom_lot, l.prix_vente, l.prix_solde,
                                 COUNT(DISTINCT v.id_type_produit) AS nb_produits
                          FROM Lot_Produits l
                          LEFT JOIN Composition_Lot c ON c.id_lot = l.id_article
                          LEFT JOIN Variante_Produit v ON v.id_article = c.id_variante
                          GROUP BY l.id_article
                          ORDER BY l.nom_lot");
    return $stmt->fetchAll();
}

/**
 * Renvoie le nom, le prix et le prix soldé d'un lot, ou false s'il n'existe pas.
 * @author Ewen
 */
function BD_lot($conn, $idLot) {
    $stmt = $conn->prepare("SELECT nom_lot, prix_vente, prix_solde FROM Lot_Produits WHERE id_article = ?");
    $stmt->execute([$idLot]);
    return $stmt->fetch();
}

/**
 * Renvoie la composition d'un lot sous la forme id_variante => quantité
 * @author Ewen
 */
function BD_composition_lot($conn, $idLot) {
    $stmt = $conn->prepare("SELECT id_variante, quantite FROM Composition_Lot WHERE id_lot = ?");
    $stmt->execute([$idLot]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Renvoie toutes les variantes qu'on peut mettre dans un lot
 * @author Ewen
 */
function BD_variantes_pour_lot($conn) {
    $stmt = $conn->query("SELECT v.id_article, v.id_type_produit, v.nom_variante, v.contenance_taille, tp.nom_produit
                          FROM Variante_Produit v
                          INNER JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                          ORDER BY tp.nom_produit, v.nom_variante");
    return $stmt->fetchAll();
}

/**
 * Renvoie true si un autre lot porte déjà ce nom.
 * Avec $idLot = 0 (nouveau lot), tous les lots existants sont comparés.
 * @author Ewen
 */
function BD_nom_lot_existe($conn, $nom, $idLot) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Lot_Produits WHERE nom_lot = ? AND id_article <> ?");
    $stmt->execute([$nom, $idLot]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Crée le lot (idLot = 0) ou le modifie, avec sa composition
 * @author Ewen
 */
function BD_enregistrer_lot($conn, $idLot, $nom, $prix, $prixSolde, $composition) {
    $conn->beginTransaction();
    if ($idLot == 0) {
        $conn->exec("INSERT INTO Article (type_article) VALUES ('LOT')");
        $idLot = $conn->lastInsertId();
        $stmt = $conn->prepare("INSERT INTO Lot_Produits (nom_lot, prix_vente, prix_solde, id_article) VALUES (?, ?, ?, ?)");
    } else {
        $stmt = $conn->prepare("UPDATE Lot_Produits SET nom_lot = ?, prix_vente = ?, prix_solde = ? WHERE id_article = ?");
    }
    $stmt->execute([$nom, $prix, $prixSolde, $idLot]);

    // on remplace l'ancienne composition par la nouvelle
    $stmt = $conn->prepare("DELETE FROM Composition_Lot WHERE id_lot = ?");
    $stmt->execute([$idLot]);
    $stmt = $conn->prepare("INSERT INTO Composition_Lot (id_lot, id_variante, quantite) VALUES (?, ?, ?)");
    foreach ($composition as $idVariante => $quantite) {
        $stmt->execute([$idLot, $idVariante, $quantite]);
    }
    $conn->commit();
}

/**
 * Renvoie true si le lot apparaît dans au moins une commande.
 * Sert à empêcher la suppression d'un lot déjà commandé.
 * @author Ewen
 */
function BD_lot_commande($conn, $idLot) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Ligne_Commande WHERE id_article = ?");
    $stmt->execute([$idLot]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Supprime un lot, sa composition, ses photos et son article
 * @author Ewen
 */
function BD_supprimer_lot($conn, $idLot) {
    $conn->beginTransaction();
    foreach (["DELETE FROM Photos WHERE id_lot = ?",
              "DELETE FROM Composition_Lot WHERE id_lot = ?",
              "DELETE FROM Lot_Produits WHERE id_article = ?",
              "DELETE FROM Article WHERE id_article = ?"] as $requete) {
        $stmt = $conn->prepare($requete);
        $stmt->execute([$idLot]);
    }
    $conn->commit();
}

/**
 * Renvoie les chemins des photos d'un lot,
 * pour pouvoir supprimer les fichiers en même temps que le lot.
 * @author Ewen
 */
function BD_photos_lot($conn, $idLot) {
    $stmt = $conn->prepare("SELECT chemin_photo FROM Photos WHERE id_lot = ?");
    $stmt->execute([$idLot]);
    return $stmt->fetchAll();
}

/**
 * Met l'arbre des catégories à plat, dans l'ordre d'affichage, avec le niveau de chacune
 * @author Ewen
 */
function aplatir_categories($arbre, $niveau = 1) {
    $liste = [];
    foreach ($arbre as $categorie) {
        $categorie['niveau'] = $niveau;
        $liste[] = $categorie;
        foreach (aplatir_categories($categorie['enfants'], $niveau + 1) as $enfant) {
            $liste[] = $enfant;
        }
    }
    return $liste;
}

/**
 * Renvoie true si une autre catégorie du même parent porte déjà ce nom
 * @author Ewen
 */
function BD_nom_categorie_existe($conn, $nom, $idParent, $idCategorie) {
    // <=> compare aussi les parents NULL (catégories principales)
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Categorie
                            WHERE nom_categorie = ? AND id_categorie_parent <=> ? AND id_categorie <> ?");
    $stmt->execute([$nom, $idParent, $idCategorie]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Ajoute une catégorie dans la base de données.
 * Si $idParent vaut null, c'est une catégorie principale, sinon une sous-catégorie de ce parent.
 * @author Ewen
 */
function BD_ajouter_categorie($conn, $nom, $idParent) {
    $stmt = $conn->prepare("INSERT INTO Categorie (nom_categorie, id_categorie_parent) VALUES (?, ?)");
    $stmt->execute([$nom, $idParent]);
}

/**
 * Change le nom et le parent d'une catégorie.
 * Ses sous-catégories restent rattachées à elle, elles se déplacent donc avec.
 * @author Ewen
 */
function BD_modifier_categorie($conn, $idCategorie, $nom, $idParent) {
    $stmt = $conn->prepare("UPDATE Categorie SET nom_categorie = ?, id_categorie_parent = ? WHERE id_categorie = ?");
    $stmt->execute([$nom, $idParent, $idCategorie]);
}

/**
 * Renvoie true si des produits ou des lots sont rangés dans la catégorie
 * @author Ewen
 */
function BD_categorie_a_des_produits($conn, $idCategorie) {
    $stmt = $conn->prepare("SELECT (SELECT COUNT(*) FROM Categorie_Produit WHERE id_categorie = ?)
                                 + (SELECT COUNT(*) FROM Categorie_Lot WHERE id_categorie = ?)");
    $stmt->execute([$idCategorie, $idCategorie]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Supprime une catégorie de la base de données.
 * Il faut vérifier avant qu'elle n'a ni sous-catégorie, ni produit, ni lot.
 * @author Ewen
 */
function BD_supprimer_categorie($conn, $idCategorie) {
    $stmt = $conn->prepare("DELETE FROM Categorie WHERE id_categorie = ?");
    $stmt->execute([$idCategorie]);
}

/**
 * Renvoie les lots rattachés à une catégorie ou à ses sous-catégories (jusqu'à 4 niveaux)
 * Le champ est_lot permet au catalogue de renvoyer vers la fiche d'un lot
 * @author Ewen
 */
function BD_lots_par_categorie($conn, $idCategorie) {
    $stmt = $conn->prepare("SELECT lp.id_article AS id_type_produit,
                                lp.nom_lot AS nom_produit,
                                lp.description AS description_generale,
                                '' AS type_peau_cheveux,
                                lp.prix_vente AS prix_initial,
                                COALESCE(lp.prix_solde, lp.prix_vente) AS prix_min,
                                IF(lp.prix_solde IS NOT NULL, ROUND((1 - lp.prix_solde / lp.prix_vente) * 100), 0) AS solde_max,
                                MAX(p.chemin_photo) AS chemin_photo,
                                MAX(p.alt_photo) AS alt_photo,
                                1 AS est_lot
                            FROM Lot_Produits lp
                            JOIN Categorie_Lot cl ON lp.id_article = cl.id_lot
                            JOIN Categorie c1 ON cl.id_categorie = c1.id_categorie
                            LEFT JOIN Categorie c2 ON c1.id_categorie_parent = c2.id_categorie
                            LEFT JOIN Categorie c3 ON c2.id_categorie_parent = c3.id_categorie
                            LEFT JOIN Categorie c4 ON c3.id_categorie_parent = c4.id_categorie
                            LEFT JOIN Photos p ON lp.id_article = p.id_lot AND p.photo_principale = TRUE
                            WHERE ? IN (c1.id_categorie, c2.id_categorie, c3.id_categorie, c4.id_categorie)
                            GROUP BY lp.id_article
                            ORDER BY lp.nom_lot
    ");
    $stmt->execute([$idCategorie]);

    return $stmt->fetchAll();
}

/**
 * Renvoie un produit avec le nom de sa catégorie, ou false s'il n'existe pas
 * @author Malan
 */
function BD_fiche_produit($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT tp.*, c.nom_categorie
                            FROM Type_Produit tp
                            LEFT JOIN Categorie_Produit cp ON cp.id_type_produit = tp.id_type_produit
                            LEFT JOIN Categorie c ON c.id_categorie = cp.id_categorie
                            WHERE tp.id_type_produit = ?");
    $stmt->execute([$idProduit]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Renvoie le badge d'un produit (Nouveautés, Soldes...), ou false s'il n'en a pas
 * @author Malan
 */
function BD_badge_produit($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT r.nom_regroupement
                            FROM Regroupement r
                            INNER JOIN Produit_Regroupement pr ON pr.id_regroupement = r.id_regroupement
                            WHERE pr.id_type_produit = ?");
    $stmt->execute([$idProduit]);
    return $stmt->fetchColumn();
}

/**
 * Renvoie le nombre d'avis (nb) et la note moyenne (moyenne) d'un produit, sans les avis masqués
 * @author Malan
 */
function BD_note_produit($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS nb, AVG(note) AS moyenne
                            FROM Avis
                            WHERE id_type_produit = ? AND masque = FALSE");
    $stmt->execute([$idProduit]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Renvoie les avis d'un produit, du plus récent au plus ancien, sans les avis masqués
 * @author Malan
 */
function BD_avis_produit($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT a.*, c.prenom
                            FROM Avis a
                            INNER JOIN Client c ON c.id_client = a.id_client
                            WHERE a.id_type_produit = ? AND a.masque = FALSE
                            ORDER BY a.date_avis DESC, a.id_avis DESC");
    $stmt->execute([$idProduit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Renvoie les photos déposées par les clients sur un produit, sauf celles des avis masqués
 * @author Malan
 */
function BD_photos_avis_produit($conn, $idProduit) {
    $stmt = $conn->prepare("SELECT p.id_avis, p.chemin_photo, p.alt_photo
                            FROM Photos p
                            INNER JOIN Avis a ON a.id_avis = p.id_avis
                            WHERE a.id_type_produit = ? AND a.masque = FALSE
                            ORDER BY a.date_avis DESC, a.id_avis DESC, p.id_photo");
    $stmt->execute([$idProduit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Renvoie un lot avec sa photo, ou false s'il n'existe pas
 * @author Malan
 */
function BD_fiche_lot($conn, $idLot) {
    $stmt = $conn->prepare("SELECT l.*, p.chemin_photo, p.alt_photo
                            FROM Lot_Produits l
                            LEFT JOIN Photos p ON p.id_lot = l.id_article
                            WHERE l.id_article = ?
                            ORDER BY p.photo_principale DESC");
    $stmt->execute([$idLot]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Renvoie les produits d'un lot, avec leur quantité dans le lot, leur stock et leur photo
 * @author Malan
 */
function BD_produits_du_lot($conn, $idLot) {
    $stmt = $conn->prepare("SELECT cl.quantite AS quantite_lot, v.nom_variante, v.contenance_taille, v.quantite AS stock,
                                tp.nom_produit, tp.description_generale, tp.aspects_techniques, p.chemin_photo, p.alt_photo
                            FROM Composition_Lot cl
                            INNER JOIN Variante_Produit v ON v.id_article = cl.id_variante
                            INNER JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                            LEFT JOIN Photos p ON p.id_variante = v.id_article AND p.photo_principale = TRUE
                            WHERE cl.id_lot = ?
                            ORDER BY tp.nom_produit");
    $stmt->execute([$idLot]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Renvoie le badge d'un lot (Nouveautés, Soldes...), ou false s'il n'en a pas
 * @author Malan
 */
function BD_badge_lot($conn, $idLot) {
    $stmt = $conn->prepare("SELECT r.nom_regroupement
                            FROM Regroupement r
                            INNER JOIN Lot_Regroupement lr ON lr.id_regroupement = r.id_regroupement
                            WHERE lr.id_lot = ?");
    $stmt->execute([$idLot]);
    return $stmt->fetchColumn();
}

/**
 * Renvoie les lots présents dans le panier, avec les mêmes colonnes que les variantes
 * $ids contient les identifiants des articles du panier
 * @author Malan
 */
function BD_lots_panier($conn, $ids) {
    if (empty($ids)) {
        return [];
    }
    $marques = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT id_article, nom_lot AS nom_produit, 'Lot' AS nom_variante,
                                   prix_vente AS prix_initial,
                                   COALESCE(prix_solde, prix_vente) AS prix,
                                   ROUND((1 - COALESCE(prix_solde, prix_vente) / prix_vente) * 100) AS pourcentage_solde
                            FROM Lot_Produits
                            WHERE id_article IN (" . $marques . ")");
    $stmt->execute(array_values($ids));
    $lots = $stmt->fetchAll();
    foreach ($lots as $i => $lot) {
        $lots[$i]['stock'] = BD_stock_article($conn, $lot['id_article']);
    }
    return $lots;
}

/**
 * Renvoie la commande si elle appartient au client et si elle est livrée, sinon false
 * @author Malan
 */
function BD_commande_livree($conn, $idCommande, $email) {
    $stmt = $conn->prepare("SELECT c.id_commande
                            FROM Commande c
                            INNER JOIN Client cl ON cl.id_client = c.id_client
                            WHERE c.id_commande = ? AND cl.email = ? AND c.statut_commande = 'livrée'");
    $stmt->execute([$idCommande, $email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Renvoie les produits d'une commande (achetés seuls ou dans un lot) qui n'ont pas encore d'avis
 * @author Malan
 */
function BD_produits_a_noter($conn, $idCommande) {
    $stmt = $conn->prepare("SELECT DISTINCT tp.id_type_produit, tp.nom_produit
                            FROM Ligne_Commande lc
                            LEFT JOIN Composition_Lot co ON co.id_lot = lc.id_article
                            INNER JOIN Variante_Produit v ON v.id_article = lc.id_article OR v.id_article = co.id_variante
                            INNER JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                            WHERE lc.id_commande = ?
                              AND tp.id_type_produit NOT IN (SELECT id_type_produit FROM Avis WHERE id_commande = ?)
                            ORDER BY tp.nom_produit");
    $stmt->execute([$idCommande, $idCommande]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Ajoute un avis et renvoie son identifiant
 * Le trigger trg_verif_avis refuse l'avis si la commande n'est pas livrée
 * @author Malan
 */
function BD_ajouter_avis($conn, $titre, $commentaire, $note, $idClient, $idProduit, $idCommande) {
    // Le titre est facultatif
    if ($titre === '') {
        $titre = null;
    }
    $stmt = $conn->prepare("INSERT INTO Avis (titre, description, note, id_client, id_type_produit, id_commande)
                            VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$titre, $commentaire, $note, $idClient, $idProduit, $idCommande]);
    return $conn->lastInsertId();
}

/**
 * Ajoute une photo à un avis
 * @author Malan
 */
function BD_ajouter_photo_avis($conn, $idAvis, $chemin) {
    $stmt = $conn->prepare("INSERT INTO Photos (chemin_photo, alt_photo, id_avis) VALUES (?, ?, ?)");
    $stmt->execute([$chemin, "Photo déposée par un client", $idAvis]);
}

/**
 * Renvoie une commande du client connecté, ou false si elle n'existe pas ou appartient à un autre client
 * @author Sacha
 */
function BD_commande_client($conn, $idCommande, $email) {
    $stmt = $conn->prepare('SELECT c.id_commande, c.date_commande, c.statut_commande, c.frais_livraison,
                                   c.montant_total, c.id_adresse_livraison, c.id_adresse_facturation
                            FROM Commande c
                            JOIN Client cl ON cl.id_client = c.id_client
                            WHERE c.id_commande = :id AND cl.email = :email');
    $stmt->execute([':id' => $idCommande, ':email' => $email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Renvoie toutes les commandes du client connecté, de la plus récente à la plus ancienne
 * @author Sacha
 */
function BD_commandes_client($conn, $email) {
    $stmt = $conn->prepare('SELECT c.id_commande, c.date_commande, c.statut_commande,
                                   c.frais_livraison, c.montant_total
                            FROM Commande c
                            JOIN Client cl ON cl.id_client = c.id_client
                            WHERE cl.email = :email
                            ORDER BY c.date_commande DESC');
    $stmt->execute([':email' => $email]);
    return $stmt->fetchAll();
}

/**
 * Renvoie les lignes (produit, quantité, prix) d'une commande
 * @author Sacha
 */
function BD_lignes_commande($conn, $idCommande) {
    $stmt = $conn->prepare("SELECT lc.quantite_commandee, lc.prix_unitaire,
                                COALESCE(tp.nom_produit, lp.nom_lot, p.nom_creation) AS nom_produit,
                                COALESCE(v.nom_variante, p.format_contenance, 'Lot') AS nom_variante
                            FROM Ligne_Commande lc
                            LEFT JOIN Variante_Produit v ON v.id_article = lc.id_article
                            LEFT JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                            LEFT JOIN Lot_Produits lp ON lp.id_article = lc.id_article
                            LEFT JOIN Personnalisation p ON p.id_article = lc.id_article
                            WHERE lc.id_commande = :id");
    $stmt->execute([':id' => $idCommande]);
    return $stmt->fetchAll();
}

/**
 * Renvoie une adresse (sans vérifier le carnet du client : une commande
 * garde son adresse même si le client l'a retirée de son carnet)
 * @author Sacha
 */
function BD_adresse($conn, $idAdresse) {
    $stmt = $conn->prepare('SELECT rue, complement, code_postal, ville, pays FROM Adresse WHERE id_adresse = :id');
    $stmt->execute([':id' => $idAdresse]);
    return $stmt->fetch();
}

/**
 * Renvoie true si le client a au moins une commande impayée
 * @author Sacha
 */
function BD_a_impaye($conn, $idClient) : bool {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Commande WHERE id_client = :id AND statut_commande = 'impaye'");
    $stmt->execute([':id' => $idClient]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Renvoie les variantes présentes dans le panier, avec stock et prix soldé
 * Si $verrou vaut true, les lignes sont verrouillées (FOR UPDATE) : à utiliser dans une transaction
 * @author Sacha
 */
function BD_variantes_panier($conn, $ids, $verrou = false) {
    if (empty($ids)) {
        return [];
    }
    $marques = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare('SELECT v.id_article, v.quantite * tp.actif AS stock, v.nom_variante,
                                   v.prix_initial, v.pourcentage_solde,
                                   ROUND(v.prix_initial * (1 - v.pourcentage_solde / 100), 2) AS prix,
                                   tp.nom_produit
                            FROM Variante_Produit v
                            JOIN Type_Produit tp ON tp.id_type_produit = v.id_type_produit
                            WHERE v.id_article IN (' . $marques . ')' . ($verrou ? ' FOR UPDATE' : ''));
    $stmt->execute(array_values($ids));
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Crée la commande (statut « devis ») et ses lignes, dans une transaction.
 * Renvoie l'identifiant de la commande.
 * En cas de problème (impayé, adresse invalide, stock insuffisant...), annule tout et lance une Exception
 * dont le message peut être affiché au client.
 * @author Sacha
 */
function BD_creer_commande($conn, $email, $panier, $idLivraison, $idFacturation) {
    $ids = array_values(array_filter(array_map('intval', array_keys($panier)), function ($id) { return $id > 0; }));
    if (empty($ids)) {
        throw new Exception("Aucun article valide dans le panier.");
    }

    try {
        $conn->beginTransaction();

        $idClient = (int) BD_id_client($conn, $email);
        if ($idClient <= 0) {
            throw new Exception("Compte client introuvable.");
        }
        if (BD_a_impaye($conn, $idClient)) {
            throw new Exception("Commande refusée : vous avez un ou plusieurs impayés en cours.");
        }
        if (!BD_adresse_appartient_au_client($conn, $idLivraison, $idClient)) {
            throw new Exception("Adresse de livraison invalide.");
        }
        if (!BD_adresse_appartient_au_client($conn, $idFacturation, $idClient)) {
            throw new Exception("Adresse de facturation invalide.");
        }

        // variantes verrouillées + lots + créations validées du client
        $articles = array_merge(BD_variantes_panier($conn, $ids, true), BD_lots_panier($conn, $ids), BD_creations_panier($conn, $ids, $email));
        if (empty($articles)) {
            throw new Exception("Aucun article valide dans le panier.");
        }

        $total = 0.0;
        $lignes = [];
        foreach ($articles as $row) {
            $idArt = (int) $row['id_article'];
            $qte = (int) ($panier[$idArt] ?? 0);
            if ($qte <= 0) {
                continue;
            }
            if ((int) $row['stock'] < $qte) {
                throw new Exception("Stock insuffisant pour l'article #" . $idArt . " (disponible : " . (int) $row['stock'] . ").");
            }
            $total += (float) $row['prix'] * $qte;
            $lignes[] = ['id_article' => $idArt, 'quantite' => $qte, 'prix_unitaire' => (float) $row['prix']];
        }
        if (empty($lignes)) {
            throw new Exception("Votre panier ne contient aucune quantité valide.");
        }

        $stmt = $conn->prepare("INSERT INTO Commande (id_client, date_commande, statut_commande, montant_total, id_adresse_livraison, id_adresse_facturation)
                                VALUES (:client, NOW(), 'devis', :total, :livraison, :facturation)");
        $stmt->execute([
            ':client'      => $idClient,
            ':total'       => round($total, 2),
            ':livraison'   => $idLivraison,
            ':facturation' => $idFacturation
        ]);
        $idCommande = (int) $conn->lastInsertId();

        $stmt = $conn->prepare('INSERT INTO Ligne_Commande (id_commande, id_article, quantite_commandee, prix_unitaire)
                                VALUES (:id_commande, :id_article, :quantite, :prix_unitaire)');
        foreach ($lignes as $l) {
            $stmt->execute([
                ':id_commande'   => $idCommande,
                ':id_article'    => $l['id_article'],
                ':quantite'      => $l['quantite'],
                ':prix_unitaire' => $l['prix_unitaire']
            ]);
        }

        $conn->commit();
        return $idCommande;
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;   // la page affiche le message
    }
}

/**
 * Enregistre un règlement. CB et PayPal sont validés tout de suite (la commande passe à « réglée »),
 * le virement reste « en attente ». Renvoie true si tout s'est bien passé, false sinon (rien n'est enregistré)
 * @author Sacha
 */
function BD_enregistrer_reglement($conn, $idCommande, $methode) : bool {
    try {
        $estImmediat = ($methode === 'CB' || $methode === 'PayPal');
        $etat = $estImmediat ? 'validé' : 'en attente';
        $reference = $estImmediat ? ('TRX-' . strtoupper(bin2hex(random_bytes(5)))) : null;
        $dateReglement = $estImmediat ? date('Y-m-d H:i:s') : null;

        $conn->beginTransaction();

        $stmt = $conn->prepare("INSERT INTO Reglement (etat, methode, reference_transaction, date_reglement, id_commande)
                                VALUES (:etat, :methode, :ref, :date_reg, :id_commande)");
        $stmt->execute([
            ':etat'        => $etat,
            ':methode'     => $methode,
            ':ref'         => $reference,
            ':date_reg'    => $dateReglement,
            ':id_commande' => $idCommande
        ]);

        if ($estImmediat) {
            $stmt = $conn->prepare("UPDATE Commande SET statut_commande = 'réglée' WHERE id_commande = :id");
            $stmt->execute([':id' => $idCommande]);
        }

        $conn->commit();
        return true;
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        return false;
    }
}
?>
