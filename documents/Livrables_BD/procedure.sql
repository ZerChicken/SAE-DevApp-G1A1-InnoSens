DELIMITER //

CREATE OR REPLACE FUNCTION nbImpayesClient(pIdClient INT)
RETURNS INT
BEGIN
    DECLARE vNbImpayes INT DEFAULT 0;

    SELECT COUNT(*) INTO vNbImpayes
      FROM Commande c
     WHERE c.id_client = pIdClient
       -- aucun règlement validé pour cette commande
       AND NOT EXISTS (SELECT * FROM Reglement r
                       WHERE r.id_commande = c.id_commande
                        AND r.etat = 'validé')
       -- un paiement refusé ou en attente depuis plus de 7 jours
       AND (   EXISTS (SELECT * FROM Reglement r
                       WHERE r.id_commande = c.id_commande
                        AND r.etat = 'refusé')
            OR EXISTS (SELECT * FROM Reglement r
                       WHERE r.id_commande = c.id_commande
                        AND r.etat = 'en attente'
                        AND DATEDIFF(CURDATE(), c.date_commande) > 7) );

    RETURN vNbImpayes;
END //


CREATE OR REPLACE PROCEDURE bloquerComptes(IN pIdAdmin INT, IN  pSeuil INT, OUT pNbBloques INT)
BEGIN
    /* déclaration des variables */
    DECLARE vIdClient    TYPE OF Client.id_client; -- TYPE OF table.colonne est l'équivalent MariaDB du %TYPE d'Oracle
    DECLARE vNom         TYPE OF Client.nom;
    DECLARE vPrenom      TYPE OF Client.prenom;
    DECLARE vNbImpayes   INT;                     -- nb d'impayés du client courant
    DECLARE vAdminExiste INT     DEFAULT 0;       -- 1 si l'admin existe, 0 sinon
    DECLARE vFin         BOOLEAN DEFAULT FALSE;   -- fin du curseur
    DECLARE cClients CURSOR FOR -- le curseur récupére seulement les comptes actifs
        SELECT id_client, nom, prenom
          FROM Client
         WHERE compte_actif = TRUE;
    /* Équivalent MariaDB du bloc EXCEPTION d'Oracle. */
    -- Quand le FETCH ne trouve plus de ligne : on lève l'indicateur de fin (équivalent de c1%NOTFOUND). 
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET vFin = TRUE;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    /* Contrôle des paramètres */ 
    IF pSeuil IS NULL OR pSeuil < 1 THEN
        SIGNAL SQLSTATE '45000' -- on lève une execption si le sueil est null ou inférieur à 1
            SET MYSQL_ERRNO = 20021,MESSAGE_TEXT = 'Le seuil d''impayés doit être au moins 1';
    END IF;

    SELECT COUNT(*) INTO vAdminExiste 
    FROM Admin 
    WHERE id_admin = pIdAdmin;

    IF vAdminExiste = 0 THEN
        SIGNAL SQLSTATE '45000' -- lève une exception si l'id de l'admin en paramètre n'existe pas 
            SET MYSQL_ERRNO = 20022,
                MESSAGE_TEXT = 'Administrateur inexistant';
    END IF;

    /* début du traitement  */
    SET pNbBloques = 0;
    START TRANSACTION;

    -- Ouverture du curseur et lecture de la première ligne
    OPEN cClients;
    FETCH cClients INTO vIdClient, vNom, vPrenom;

    -- Boucle tant qu'il reste des clients 
    WHILE NOT vFin DO
        -- Nombre de commandes impayées du client courant
        SET vNbImpayes = nbImpayesClient(vIdClient);

        -- on bloque le compte si le nombre d'impayés est supérieur au seuil indiqué par l'admin
        IF vNbImpayes >= pSeuil THEN
            UPDATE Client 
            SET compte_actif = FALSE 
            WHERE id_client = vIdClient;

            INSERT INTO Ligne_Journal_Action (description, id_admin)
            VALUES (CONCAT('Compte bloqué : ', vPrenom, ' ', vNom,' (client n°', vIdClient, ') - ',vNbImpayes, ' commande(s) impayée(s)'), pIdAdmin);

            SET pNbBloques = pNbBloques + 1;
        END IF;

        -- on récupère le client suivant 
        FETCH cClients INTO vIdClient, vNom, vPrenom;
    END WHILE;

    CLOSE cClients;
    COMMIT;
END //


-- Fait passer une commande du statut 'devis' à 'réglée' après vérifications et recalcule son montant total.
CREATE OR REPLACE PROCEDURE validerCommande(IN pIdCommande INT, OUT pMontantTotal DECIMAL(10,2))
BEGIN
    /* déclaration des variables */
    DECLARE vStatut       TYPE OF Commande.statut_commande DEFAULT NULL; -- NULL si la commande n'existe pas
    DECLARE vIdClient     TYPE OF Commande.id_client       DEFAULT NULL;
    DECLARE vFrais        TYPE OF Commande.frais_livraison DEFAULT 0;
    DECLARE vTotalLignes  TYPE OF Commande.montant_total   DEFAULT 0;
    DECLARE vCompteActif  TYPE OF Client.compte_actif      DEFAULT FALSE;
    DECLARE vNbLignes     INT DEFAULT 0;      -- nb de lignes de la commande
    DECLARE vNbPerso    INT DEFAULT 0;      -- nb de personnalisations non validées
    DECLARE vNbRuptures   INT DEFAULT 0;      -- nb d'articles sans stock suffisant
    DECLARE vNbReglements INT DEFAULT 0;      -- nb de règlements validés
    DECLARE vMessage      VARCHAR(255);       -- texte de l'erreur

    /* Équivalent MariaDB du bloc EXCEPTION d'Oracle (WHEN OTHERS THEN ROLLBACK; RAISE;) */
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET pMontantTotal = NULL;
    START TRANSACTION;

    /* lecture de la commande et du client */
    SELECT c.statut_commande, c.id_client, c.frais_livraison, cl.compte_actif INTO vStatut, vIdClient, vFrais, vCompteActif
    FROM Commande c INNER JOIN Client cl ON cl.id_client = c.id_client
     WHERE c.id_commande = pIdCommande;

    /* gestion des exceptions */
    -- lève une exception car le statut de la commande n'a pas été récupéré (commande inexistante)
    IF vStatut IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MYSQL_ERRNO = 20030, MESSAGE_TEXT = 'Commande inexistante';
    END IF;
    -- seul un devis (aticles mis dans le panier) peut être validé
    IF vStatut <> 'devis' THEN
        SET vMessage = CONCAT('Commande déjà au statut "', vStatut, '" : seul un devis peut être validé');
        SIGNAL SQLSTATE '45000'
            SET MYSQL_ERRNO = 20031, MESSAGE_TEXT = vMessage;
    END IF;
    IF NOT vCompteActif THEN
        SIGNAL SQLSTATE '45000'
            SET MYSQL_ERRNO = 20032, MESSAGE_TEXT = 'Le compte du client est désactivé';
    END IF;

    /* la commande doit contenir au moins un article */
    SELECT COUNT(*) INTO vNbLignes
      FROM Ligne_Commande
     WHERE id_commande = pIdCommande;

    IF vNbLignes = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MYSQL_ERRNO = 20033, MESSAGE_TEXT = 'La commande ne contient aucun article';
    END IF;

    /* les parfums personnalisés doivent avoir été validés par la marque */
    SELECT COUNT(*) INTO vNbPerso
    FROM Ligne_Commande lc INNER JOIN Personnalisation p ON p.id_article = lc.id_article
    WHERE lc.id_commande = pIdCommande
       AND p.statut_validation <> 'validée';

    IF vNbPerso > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MYSQL_ERRNO = 20034, MESSAGE_TEXT = 'La commande contient une personnalisation non validée';
    END IF;

    /* blocage de la commande en cas de rupture de stock  */
    SELECT COUNT(*) INTO vNbRuptures
    FROM Ligne_Commande lc INNER JOIN Variante_Produit v ON v.id_article = lc.id_article
    WHERE lc.id_commande = pIdCommande
       AND v.quantite < lc.quantite_commandee;

    IF vNbRuptures > 0 THEN
        SET vMessage = CONCAT('Stock insuffisant pour ', vNbRuptures, ' article(s) de la commande');
        SIGNAL SQLSTATE '45000'
            SET MYSQL_ERRNO = 20035, MESSAGE_TEXT = vMessage;
    END IF;

    /* la commande doit avoir été payée */
    SELECT COUNT(*) INTO vNbReglements
    FROM Reglement
    WHERE id_commande = pIdCommande
       AND etat = 'validé';

    IF vNbReglements = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MYSQL_ERRNO = 20036, MESSAGE_TEXT = 'Aucun règlement validé pour cette commande';
    END IF;

    /* calcul du montant total : somme des lignes + frais de livraison */
    SELECT SUM(quantite_commandee * prix_unitaire) INTO vTotalLignes 
    FROM Ligne_Commande
    WHERE id_commande = pIdCommande;

    SET pMontantTotal = vTotalLignes + vFrais;

    /* passage au statut 'réglée' */
    UPDATE Commande
    SET montant_total = pMontantTotal,
           statut_commande = 'réglée'
    WHERE id_commande = pIdCommande;

    COMMIT;
END //

DELIMITER ;
