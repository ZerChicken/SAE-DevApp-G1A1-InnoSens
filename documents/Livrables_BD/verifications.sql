-- ============================================================
-- TS03.1 et TS03.2 - Requêtes de vérification (traces) : catalogue, clients, commandes et règlements
-- TS03.2 - Requêtes de vérification (traces) : clients, commandes et règlements
-- Les résultats de ces requêtes servent de preuves dans le livrable.
-- ============================================================
USE innosens;

-- Volumes demandés par le sujet (catalogue)
-- Nombre de produits
SELECT COUNT(*) AS nb_produits FROM Type_Produit;
-- Nombre de lots (produits composés)
SELECT COUNT(*) AS nb_lots FROM Lot_Produits;
-- Nombre de couples de produits apparentés
SELECT COUNT(*) AS nb_couples_apparentes FROM Produit_Apparente;
-- Nombre de regroupements
SELECT COUNT(*) AS nb_regroupements FROM Regroupement;
-- Nombre d'avis et nombre d'avis qui ont une réponse (0 tant que les avis ne sont pas générés)
SELECT COUNT(*) AS nb_avis, COUNT(reponse_admin) AS nb_reponses FROM Avis;
-- Catégories de premier niveau et nombre de sous-catégories
SELECT c.nom_categorie, COUNT(s.id_categorie) AS nb_sous_categories
FROM Categorie c LEFT JOIN Categorie s ON s.id_categorie_parent = c.id_categorie
WHERE c.id_categorie_parent IS NULL
GROUP BY c.id_categorie, c.nom_categorie;

-- Volumes demandés par le sujet (clients, commandes, règlements)
-- Nombre de clients
SELECT COUNT(*) AS clients FROM Client;
-- Nombre de départements différents (les 2 premiers chiffres du code postal)
SELECT COUNT(DISTINCT LEFT(code_postal, 2)) AS departements_differents
FROM Adresse;
-- Répartition des clients par département
SELECT LEFT(a.code_postal, 2) AS departement, COUNT(*) AS nb_clients
FROM Client_Adresse ca JOIN Adresse a ON a.id_adresse = ca.id_adresse
GROUP BY departement;
-- Nombre de clients
SELECT COUNT(*) AS clients FROM Client;
-- Nombre de départements différents (les 2 premiers chiffres du code postal)
SELECT COUNT(DISTINCT LEFT(code_postal, 2)) AS departements_differents 
FROM Adresse;
-- Nombre de commandes
SELECT COUNT(*) AS commandes FROM Commande;
-- Nombre de clients qui n'ont jamais commandé
SELECT COUNT(*) AS clients_sans_commande
FROM Client
WHERE id_client NOT IN (SELECT id_client FROM Commande);
-- Nombre de règlements
SELECT COUNT(*) AS reglements FROM Reglement;
-- Nombre de cartes bancaires
SELECT COUNT(*) AS cartes_bancaires FROM Carte_Bancaire;
-- Nombre moyen d'articles par commande
SELECT ROUND(COUNT(*) / COUNT(DISTINCT id_commande), 2) AS moyenne_articles_par_commande,
       SUM(quantite_commandee > 1) AS lignes_quantite_sup_1
FROM Ligne_Commande;
-- Commandes et chiffre d'affaires par statut
SELECT statut_commande, COUNT(*) AS nb_commandes, ROUND(SUM(montant_total), 2) AS ca
FROM Commande GROUP BY statut_commande;

-- Règlements par méthode et par état
SELECT methode, etat, COUNT(*) AS nb 
FROM Reglement 
GROUP BY methode, etat 
ORDER BY methode, etat;

-- Select de cohérence : une commande hors devis doit avoir un règlement validé (doit renvoyer 0 ligne)
SELECT c.id_commande, c.statut_commande FROM Commande c
WHERE c.statut_commande <> 'devis'
  AND NOT EXISTS (SELECT 1 FROM Reglement r WHERE r.id_commande = c.id_commande AND r.etat = 'validé');

-- Select de cohérence : le montant de chaque commande = frais de livraison + somme des lignes (doit renvoyer 0 ligne)
SELECT c.id_commande FROM Commande c
JOIN Ligne_Commande l ON l.id_commande = c.id_commande
GROUP BY c.id_commande, c.montant_total, c.frais_livraison
HAVING ABS(c.frais_livraison + SUM(l.quantite_commandee * l.prix_unitaire) - c.montant_total) > 0.005;

-- Les 5 meilleurs clients (chiffre d'affaires cumulé et points de fidélité)
SELECT id_client, nom, prenom, ca_cumule, points_fidelite FROM Client ORDER BY ca_cumule DESC LIMIT 5;
