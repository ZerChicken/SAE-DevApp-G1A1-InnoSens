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

DELIMITER ;
