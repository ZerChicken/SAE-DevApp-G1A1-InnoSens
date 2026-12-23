-- Triggers utilisés par le site (chargés par reconstruire_bd.bat après les insertions)
-- Repris de documents/Livrables_BD/triggers.sql et triggerImpayés.sql
-- procedure.sql doit être chargé avant : t_b_i_Commande utilise la fonction nbImpayesClient

USE innosens;

DROP TRIGGER IF EXISTS trg_maj_ca_client;
DROP TRIGGER IF EXISTS trg_maj_stock;
DROP TRIGGER IF EXISTS trg_verif_rupture;
DROP TRIGGER IF EXISTS trg_verif_avis;
DROP TRIGGER IF EXISTS t_b_i_Commande;

DELIMITER //

-- Ajoute le montant de la commande au CA du client quand elle est réglée
CREATE TRIGGER trg_maj_ca_client
AFTER UPDATE ON Commande
FOR EACH ROW
BEGIN
    IF OLD.statut_commande = 'devis' AND NEW.statut_commande = 'réglée' THEN
        UPDATE  Client
        SET     ca_cumule = ca_cumule + NEW.montant_total
        WHERE   id_client = NEW.id_client;
    END IF;
END//


-- Retire du stock les variantes achetees (seules ou dans un lot) quand la commande est réglée
CREATE TRIGGER trg_maj_stock
AFTER UPDATE ON Commande
FOR EACH ROW
BEGIN
    IF OLD.statut_commande = 'devis' AND NEW.statut_commande = 'réglée' THEN
        -- variantes achetees seules
        UPDATE  Variante_Produit v
        JOIN    Ligne_Commande lc ON lc.id_article = v.id_article
        SET     v.quantite = v.quantite - lc.quantite_commandee
        WHERE   lc.id_commande = NEW.id_commande;

        -- variantes contenues dans les lots achetes
        -- on regroupe par variante pour gerer une meme variante présente dans plusieurs lots
        UPDATE  Variante_Produit v
        JOIN (
            SELECT   cl.id_variante, SUM(lc.quantite_commandee * cl.quantite) AS qte
            FROM     Ligne_Commande lc
            JOIN     Composition_Lot cl ON cl.id_lot = lc.id_article
            WHERE    lc.id_commande = NEW.id_commande
            GROUP BY cl.id_variante
        ) t ON t.id_variante = v.id_article
        SET     v.quantite = v.quantite - t.qte;
    END IF;
END//


-- Refuse l'ajout au panier d'un article (ou d'un lot) dont le stock est insuffisant
CREATE TRIGGER trg_verif_rupture
BEFORE INSERT ON Ligne_Commande
FOR EACH ROW
BEGIN
    DECLARE v_stock INT;
    DECLARE v_nb_manquants INT;

    -- cas 1 : l'article est une variante
    SET v_stock = (SELECT quantite FROM Variante_Produit WHERE id_article = NEW.id_article);
    IF v_stock IS NOT NULL AND v_stock < NEW.quantite_commandee THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rupture de stock : quantite demandee superieure au stock';
    END IF;

    -- cas 2 : l'article est un lot, on verifie chaque variante qu'il contient
    SET v_nb_manquants = (
        SELECT COUNT(*)
        FROM   Composition_Lot cl
        JOIN   Variante_Produit v ON v.id_article = cl.id_variante
        WHERE  cl.id_lot = NEW.id_article
          AND  v.quantite < cl.quantite * NEW.quantite_commandee
    );
    IF v_nb_manquants > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rupture de stock : un produit du lot est insuffisant';
    END IF;
END//


-- Refuse un avis si le produit ne vient pas d'une commande livrée du client
CREATE TRIGGER trg_verif_avis
BEFORE INSERT ON Avis
FOR EACH ROW
BEGIN
    DECLARE v_nb INT;

    -- le produit peut etre achete seul ou dans un lot
    SET v_nb = (
        SELECT COUNT(*)
        FROM   Commande c
        INNER JOIN Ligne_Commande lc ON lc.id_commande = c.id_commande
        LEFT JOIN Composition_Lot cl ON cl.id_lot = lc.id_article
        INNER JOIN Variante_Produit v ON v.id_article = lc.id_article OR v.id_article = cl.id_variante
        WHERE  c.id_commande = NEW.id_commande
          AND  c.id_client = NEW.id_client
          AND  c.statut_commande = 'livrée'
          AND  v.id_type_produit = NEW.id_type_produit
    );
    IF v_nb = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Avis refuse : le produit ne vient pas d une commande livree du client';
    END IF;
END//


-- Refuse une nouvelle commande si le client a déjà 2 commandes impayées ou plus
CREATE TRIGGER t_b_i_Commande
BEFORE INSERT ON Commande
FOR EACH ROW
BEGIN
    /* déclaration des variables */
    DECLARE vNbImpayes    INT DEFAULT 0;      -- nb de commandes impayées du client
    DECLARE vSeuilImpayes INT DEFAULT 2;      -- seuil de refus 
    DECLARE vMessage      VARCHAR(255);       -- texte de l'erreur

    /* vérification du nombre d'impayés du client */
    SET vNbImpayes = nbImpayesClient(NEW.id_client);

    IF vNbImpayes >= vSeuilImpayes THEN
        SET vMessage = CONCAT('Commande refusée : le client a ', vNbImpayes,' commande(s) impayée(s) (maximum toléré : ', vSeuilImpayes - 1, ')');
        SIGNAL SQLSTATE '45000' -- lève une execption (equivalent à un RAISE_APPLICATION sous oracle)
            SET MYSQL_ERRNO = 20010, MESSAGE_TEXT = vMessage;
    END IF;
END//

DELIMITER ;
