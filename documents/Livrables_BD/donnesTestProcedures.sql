
/* Jeu de données de test */

INSERT INTO Admin (id_admin, nom, prenom, email, mdp_hashe)
VALUES (900, 'Test', 'Admin', 'admin.test@innosens.fr', 'x');

INSERT INTO Adresse (id_adresse, rue, code_postal, ville)
VALUES (900, '1 rue du Test', '31000', 'Toulouse');

-- Alice : aucun impayé / Bruno : 1 impayé / Chloé : 2 impayés
INSERT INTO Client (id_client, nom, prenom, email, mdp_hashe) VALUES
    (901, 'Martin',  'Alice', 'alice.test@innosens.fr', 'x'),
    (902, 'Durand',  'Bruno', 'bruno.test@innosens.fr', 'x'),
    (903, 'Lefebvre','Chloé', 'chloe.test@innosens.fr', 'x');

-- Articles de test : une variante en stock et un parfum personnalisé
INSERT INTO Article (id_article, type_article) VALUES
    (900, 'VARIANTE'),
    (901, 'PERSONNALISATION');

INSERT INTO Variante_Produit (id_article, nom_variante, contenance_taille, prix_initial, quantite, id_type_produit)
VALUES (900, 'Variante de test', '10 ml', 12.50, 10, 1);

INSERT INTO Personnalisation (id_article, nom_creation, format_contenance, prix_creation, statut_validation, id_client)
VALUES (901, 'Parfum de test', '30 ml', 25.00, 'à valider', 901);

-- Commandes d'Alice
INSERT INTO Commande (id_commande, date_commande, statut_commande, frais_livraison, id_client, id_adresse_livraison, id_adresse_facturation) VALUES
    (911, NOW() - INTERVAL 3 DAY,  'devis',  4.90, 901, 900, 900), -- paiement en attente depuis 3 jours
    (912, NOW() - INTERVAL 30 DAY, 'livrée', 4.90, 901, 900, 900), -- paiement refusé puis régularisé
    (913, NOW(),                   'devis',  4.90, 901, 900, 900), -- aucun article
    (914, NOW(),                   'devis',  4.90, 901, 900, 900), -- parfum personnalisé non validé
    (915, NOW(),                   'devis',  4.90, 901, 900, 900); -- commande correcte

-- Commande de Bruno : paiement refusé
INSERT INTO Commande (id_commande, date_commande, statut_commande, frais_livraison, id_client, id_adresse_livraison, id_adresse_facturation)
VALUES (921, NOW() - INTERVAL 15 DAY, 'devis', 4.90, 902, 900, 900);

-- Commandes de Chloé : un paiement refusé et un virement en attente depuis 10 jours
INSERT INTO Commande (id_commande, date_commande, statut_commande, frais_livraison, id_client, id_adresse_livraison, id_adresse_facturation)
VALUES (931, NOW() - INTERVAL 20 DAY, 'devis', 4.90, 903, 900, 900);
INSERT INTO Reglement (etat, methode, id_commande) VALUES ('refusé', 'CB', 931);
INSERT INTO Commande (id_commande, date_commande, statut_commande, frais_livraison, id_client, id_adresse_livraison, id_adresse_facturation)
VALUES (932, NOW() - INTERVAL 10 DAY, 'devis', 4.90, 903, 900, 900);

INSERT INTO Reglement (etat, methode, reference_transaction, date_reglement, id_commande) VALUES
    ('en attente', 'virement', NULL,          NULL,                    911),
    ('refusé',     'CB',       NULL,          NULL,                    912),
    ('validé',     'CB',       'TEST-912',    NOW() - INTERVAL 29 DAY, 912),
    ('validé',     'CB',       'TEST-914',    NOW(),                   914),
    ('validé',     'PayPal',   'TEST-915',    NOW(),                   915),
    ('refusé',     'CB',       NULL,          NULL,                    921),
    ('en attente', 'virement', NULL,          NULL,                    932);

INSERT INTO Ligne_Commande (id_commande, id_article, quantite_commandee, prix_unitaire) VALUES
    (911, 900, 1, 12.50),
    (914, 901, 1, 25.00),
    (915, 900, 3, 12.50),
    (932, 900, 1, 12.50);



-- Suppression des données de test

DELETE FROM Ligne_Journal_Action WHERE id_admin = 900;
DELETE FROM Reglement WHERE id_commande IN (SELECT id_commande FROM Commande WHERE id_client IN (901, 902, 903));
DELETE FROM Ligne_Commande WHERE id_commande IN (SELECT id_commande FROM Commande WHERE id_client IN (901, 902, 903));
DELETE FROM Commande WHERE id_client IN (901, 902, 903);
DELETE FROM Personnalisation WHERE id_article = 901;
DELETE FROM Variante_Produit WHERE id_article = 900;
DELETE FROM Article WHERE id_article IN (900, 901);
DELETE FROM Client WHERE id_client IN (901, 902, 903);
DELETE FROM Adresse WHERE id_adresse = 900;
DELETE FROM Admin WHERE id_admin = 900;
