-- ============================================================
-- TS03.1 et TS03.2 - Requêtes de vérification (traces) : catalogue, clients, commandes et règlements
-- Les résultats de ces requêtes servent de preuves dans le livrable.
-- ============================================================
USE innosens;

-- Volumes demandés par le sujet (catalogue)
SELECT COUNT(*) AS nb_produits FROM Type_Produit;
SELECT COUNT(*) AS nb_lots FROM Lot_Produits;
SELECT COUNT(*) AS nb_couples_apparentes FROM Produit_Apparente;
SELECT COUNT(*) AS clients FROM Client;
SELECT COUNT(*) AS nb_regroupements FROM Regroupement;
SELECT COUNT(*) AS commandes FROM Commande;
SELECT COUNT(*) AS nb_avis, COUNT(reponse_admin) AS nb_reponses FROM Avis;
SELECT COUNT(*) AS cartes_bancaires FROM Carte_Bancaire;

-- Catégories de premier niveau et nombre de sous-catégories
SELECT c.nom_categorie, COUNT(s.id_categorie) AS nb_sous_categories
FROM Categorie c LEFT JOIN Categorie s ON s.id_categorie_parent = c.id_categorie
WHERE c.id_categorie_parent IS NULL
GROUP BY c.id_categorie, c.nom_categorie;

-- Répartition des clients par département
SELECT LEFT(a.code_postal, 2) AS departement, COUNT(*) AS nb_clients
FROM Client_Adresse ca JOIN Adresse a ON a.id_adresse = ca.id_adresse
GROUP BY departement;


-- Requêtes en plus
-- Les avis avec leur réponse
SELECT a.id_avis, t.nom_produit, a.note, a.titre, a.reponse_admin
FROM Avis a JOIN Type_Produit t ON t.id_type_produit = a.id_type_produit
WHERE a.reponse_admin IS NOT NULL
ORDER BY a.id_avis LIMIT 5;
-- un avis doit venir du client qui a reçu le produit dans une commande livrée (doit renvoyer 0 ligne)
SELECT a.id_avis FROM Avis a
JOIN Commande c ON c.id_commande = a.id_commande
WHERE c.statut_commande <> 'livrée' OR c.id_client <> a.id_client;

-- Nombre de clients qui n'ont jamais commandé
SELECT COUNT(*) AS clients_sans_commande
FROM Client
WHERE id_client NOT IN (SELECT id_client FROM Commande);

-- Les 5 meilleurs clients (chiffre d'affaires cumulé et points de fidélité)
SELECT id_client, nom, prenom, ca_cumule, points_fidelite FROM Client ORDER BY ca_cumule DESC LIMIT 5;
