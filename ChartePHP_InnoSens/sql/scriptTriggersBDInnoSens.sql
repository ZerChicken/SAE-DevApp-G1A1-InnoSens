-- Triggers utilisés par le site (chargés par reconstruire_bd.bat après les insertions)
-- Repris de documents/Livrables_BD/triggers.sql : seul le contrôle des avis est chargé ici,
-- les triggers de stock et de chiffre d'affaires restent dans le livrable BD.

USE innosens;

DROP TRIGGER IF EXISTS trg_verif_avis;

DELIMITER //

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

DELIMITER ;
