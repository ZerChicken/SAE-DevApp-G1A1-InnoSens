-- ============================================================
-- TS03.1 et TS03.2 - Requêtes de vérification (traces) : catalogue, clients, commandes et règlements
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
-- Nombre d'avis et nombre d'avis qui ont une réponse
SELECT COUNT(*) AS nb_avis, COUNT(reponse_admin) AS nb_reponses FROM Avis;
-- Répartition des avis par note (de 0 à 4) et nombre de réponses
SELECT note, COUNT(*) AS nb_avis, COUNT(reponse_admin) AS nb_reponses
FROM Avis GROUP BY note ORDER BY note;
-- Quelques avis avec leur réponse
SELECT a.id_avis, t.nom_produit, a.note, a.titre, a.reponse_admin
FROM Avis a JOIN Type_Produit t ON t.id_type_produit = a.id_type_produit
WHERE a.reponse_admin IS NOT NULL
ORDER BY a.id_avis LIMIT 5;
-- un avis doit venir du client qui a reçu le produit dans une commande livrée (doit renvoyer 0 ligne)
SELECT a.id_avis FROM Avis a
JOIN Commande c ON c.id_commande = a.id_commande
WHERE c.statut_commande <> 'livrée' OR c.id_client <> a.id_client;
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
-- Nombre de commandes
SELECT COUNT(*) AS commandes FROM Commande;

-- Nombre de clients qui n'ont jamais commandé
SELECT COUNT(*) AS clients_sans_commande
FROM Client
WHERE id_client NOT IN (SELECT id_client FROM Commande);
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
-- Les 5 meilleurs clients (chiffre d'affaires cumulé et points de fidélité)
SELECT id_client, nom, prenom, ca_cumule, points_fidelite FROM Client ORDER BY ca_cumule DESC LIMIT 5;
