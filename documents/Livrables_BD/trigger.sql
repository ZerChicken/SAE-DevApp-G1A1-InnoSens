DELIMITER //

CREATE OR REPLACE TRIGGER t_b_i_Commande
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
END //

DELIMITER ;
