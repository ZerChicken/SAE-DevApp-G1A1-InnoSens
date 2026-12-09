DROP DATABASE IF EXISTS innosens; 
  
CREATE DATABASE IF NOT EXISTS innosens 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci; 
  
USE innosens; 
  
CREATE TABLE Client ( 
    id_client INT PRIMARY KEY AUTO_INCREMENT, 
    nom VARCHAR(50) NOT NULL, 
    prenom VARCHAR(50) NOT NULL, 
    email VARCHAR(100) NOT NULL UNIQUE, 
    mdp_hashe VARCHAR(255) NOT NULL, 
    telephone VARCHAR(15) NULL, 
    ca_cumule DECIMAL(10, 2) NOT NULL DEFAULT 0.00 CHECK (ca_cumule >= 0), 
    points_fidelite INT NOT NULL DEFAULT 0 CHECK (points_fidelite >= 0), 
    compte_actif BOOLEAN NOT NULL DEFAULT TRUE 
); 
  
CREATE TABLE Adresse ( 
    id_adresse INT PRIMARY KEY AUTO_INCREMENT, 
    rue VARCHAR(150) NOT NULL, 
    complement VARCHAR(150) NULL, 
    code_postal VARCHAR(10) NOT NULL, 
    ville VARCHAR(50) NOT NULL, 
    pays VARCHAR(50) NOT NULL DEFAULT 'France' 
); 
  
CREATE TABLE Client_Adresse ( 
    id_client INT NOT NULL, 
    id_adresse INT NOT NULL, 
    PRIMARY KEY (id_client, id_adresse), 
    CONSTRAINT fk_client_adresse_client 
        FOREIGN KEY (id_client) REFERENCES Client(id_client), 
    CONSTRAINT fk_client_adresse_adresse 
        FOREIGN KEY (id_adresse) REFERENCES Adresse(id_adresse) 
); 
  
CREATE TABLE Carte_Bancaire ( 
    id_carte INT PRIMARY KEY AUTO_INCREMENT, 
    numero_masque VARCHAR(19) NOT NULL, 
    date_expiration CHAR(5) NOT NULL CHECK (date_expiration REGEXP '^(0[1-9]|1[0-2])/[0-9]{2}$'), 
    titulaire VARCHAR(100) NOT NULL, 
    id_client INT NOT NULL UNIQUE, 
    CONSTRAINT fk_carte_bancaire_client 
        FOREIGN KEY (id_client) REFERENCES Client(id_client) 
); 
  
CREATE TABLE Admin ( 
    id_admin INT PRIMARY KEY AUTO_INCREMENT, 
    nom VARCHAR(50) NOT NULL, 
    prenom VARCHAR(50) NOT NULL, 
    email VARCHAR(100) NOT NULL UNIQUE, 
    mdp_hashe VARCHAR(255) NOT NULL 
); 
  
CREATE TABLE Ligne_Journal_Action ( 
    id_ligne INT PRIMARY KEY AUTO_INCREMENT, 
    description TEXT NOT NULL, 
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, 
    id_admin INT NOT NULL, 
    CONSTRAINT fk_journal_admin 
        FOREIGN KEY (id_admin) REFERENCES Admin(id_admin) 
); 
  
23 
 
CREATE TABLE Type_Produit ( 
    id_type_produit INT PRIMARY KEY AUTO_INCREMENT, 
    nom_produit VARCHAR(100) NOT NULL UNIQUE, 
    description_generale TEXT NOT NULL, 
    aspects_techniques TEXT NULL, 
    commentaire_entretien TEXT NULL, 
    composition_inci TEXT NULL, 
    conseils_utilisation TEXT NULL, 
    precautions_emploi TEXT NULL, 
    type_peau_cheveux VARCHAR(100) NULL, 
    notes_olfactives VARCHAR(255) NULL, 
    texture VARCHAR(100) NULL, 
    temps_pose VARCHAR(50) NULL, 
    niveau_fixation VARCHAR(50) NULL, 
    matiere VARCHAR(100) NULL, 
    vendable_seul BOOLEAN NOT NULL DEFAULT TRUE 
); 
  
CREATE TABLE Produit_Apparente ( 
    id_type_produit_1 INT NOT NULL, 
    id_type_produit_2 INT NOT NULL, 
    PRIMARY KEY (id_type_produit_1, id_type_produit_2), 
    CONSTRAINT chk_produit_apparente_ordre 
        CHECK (id_type_produit_1 < id_type_produit_2), 
    CONSTRAINT fk_apparente_prod1 
        FOREIGN KEY (id_type_produit_1) REFERENCES Type_Produit(id_type_produit), 
    CONSTRAINT fk_apparente_prod2 
        FOREIGN KEY (id_type_produit_2) REFERENCES Type_Produit(id_type_produit) 
); 
  
CREATE TABLE Article ( 
    id_article INT PRIMARY KEY AUTO_INCREMENT, 
    type_article VARCHAR(20) NOT NULL CHECK (type_article IN ('VARIANTE', 'LOT', 'PERSONNALISATION')) 
); 
  
CREATE TABLE Variante_Produit ( 
    id_article INT PRIMARY KEY, 
    nom_variante VARCHAR(100) NOT NULL, 
    description TEXT NULL, 
    contenance_taille VARCHAR(30) NULL, 
    prix_initial DECIMAL(8, 2) NOT NULL CHECK (prix_initial > 0), 
    pourcentage_solde INT NOT NULL DEFAULT 0 CHECK (pourcentage_solde BETWEEN 0 AND 100), 
    quantite INT NOT NULL DEFAULT 0 CHECK (quantite >= 0), 
    seuil_alerte_stock INT NOT NULL DEFAULT 0 CHECK (seuil_alerte_stock >= 0), 
    id_type_produit INT NOT NULL, 
    CONSTRAINT uq_variante_type_nom_contenance 
        UNIQUE (id_type_produit, nom_variante, contenance_taille), 
    CONSTRAINT fk_variante_article 
        FOREIGN KEY (id_article) REFERENCES Article(id_article), 
    CONSTRAINT fk_variante_type_produit 
        FOREIGN KEY (id_type_produit) REFERENCES Type_Produit(id_type_produit) 
); 
  
CREATE TABLE Lot_Produits ( 
    id_article INT PRIMARY KEY, 
    nom_lot VARCHAR(100) NOT NULL, 
    description TEXT NULL, 
    prix_vente DECIMAL(8, 2) NOT NULL CHECK (prix_vente > 0), 
    prix_solde DECIMAL(8, 2) NULL CHECK (prix_solde IS NULL OR (prix_solde > 0 AND prix_solde < 
prix_vente)), 
    CONSTRAINT fk_lot_article 
        FOREIGN KEY (id_article) REFERENCES Article(id_article) 
); 
  
CREATE TABLE Composition_Lot ( 
    id_lot INT NOT NULL, 
    id_type_produit INT NOT NULL, 
    quantite INT NOT NULL DEFAULT 1 CHECK (quantite > 0), 
    PRIMARY KEY (id_lot, id_type_produit), 
    CONSTRAINT fk_compo_lot 
        FOREIGN KEY (id_lot) REFERENCES Lot_Produits(id_article), 
    CONSTRAINT fk_compo_type_produit 
        FOREIGN KEY (id_type_produit) REFERENCES Type_Produit(id_type_produit) 
); 
  
24 
 
CREATE TABLE Categorie ( 
    id_categorie INT PRIMARY KEY AUTO_INCREMENT, 
    nom_categorie VARCHAR(100) NOT NULL, 
    description_categorie TEXT NULL, 
    id_categorie_parent INT NULL, 
    CONSTRAINT uq_categorie_parent_nom 
        UNIQUE (id_categorie_parent, nom_categorie), 
    CONSTRAINT fk_categorie_parent 
        FOREIGN KEY (id_categorie_parent) REFERENCES Categorie(id_categorie) 
); 
  
CREATE TABLE Categorie_Produit ( 
    id_categorie INT NOT NULL, 
    id_type_produit INT NOT NULL, 
    PRIMARY KEY (id_categorie, id_type_produit), 
    CONSTRAINT fk_cat_prod_categorie 
        FOREIGN KEY (id_categorie) REFERENCES Categorie(id_categorie), 
    CONSTRAINT fk_cat_prod_type 
        FOREIGN KEY (id_type_produit) REFERENCES Type_Produit(id_type_produit) 
); 
  
CREATE TABLE Categorie_Lot ( 
    id_categorie INT NOT NULL, 
    id_lot INT NOT NULL, 
    PRIMARY KEY (id_categorie, id_lot), 
    CONSTRAINT fk_cat_lot_categorie 
        FOREIGN KEY (id_categorie) REFERENCES Categorie(id_categorie), 
    CONSTRAINT fk_cat_lot_lot 
        FOREIGN KEY (id_lot) REFERENCES Lot_Produits(id_article) 
); 
  
CREATE TABLE Regroupement ( 
    id_regroupement INT PRIMARY KEY AUTO_INCREMENT, 
    nom_regroupement VARCHAR(50) NOT NULL UNIQUE 
); 
  
CREATE TABLE Produit_Regroupement ( 
    id_type_produit INT NOT NULL, 
    id_regroupement INT NOT NULL, 
    PRIMARY KEY (id_type_produit, id_regroupement), 
    CONSTRAINT fk_prod_reg_type 
        FOREIGN KEY (id_type_produit) REFERENCES Type_Produit(id_type_produit), 
    CONSTRAINT fk_prod_reg_regroupement 
        FOREIGN KEY (id_regroupement) REFERENCES Regroupement(id_regroupement) 
); 
  
CREATE TABLE Lot_Regroupement ( 
    id_lot INT NOT NULL, 
    id_regroupement INT NOT NULL, 
    PRIMARY KEY (id_lot, id_regroupement), 
    CONSTRAINT fk_lot_reg_lot 
        FOREIGN KEY (id_lot) REFERENCES Lot_Produits(id_article), 
    CONSTRAINT fk_lot_reg_regroupement 
        FOREIGN KEY (id_regroupement) REFERENCES Regroupement(id_regroupement) 
); 
  
CREATE TABLE Favoris ( 
    id_client INT NOT NULL, 
    id_type_produit INT NOT NULL, 
    date_ajout DATE NOT NULL DEFAULT (CURRENT_DATE), 
    PRIMARY KEY (id_client, id_type_produit), 
    CONSTRAINT fk_favoris_client 
        FOREIGN KEY (id_client) REFERENCES Client(id_client), 
    CONSTRAINT fk_favoris_type_produit 
        FOREIGN KEY (id_type_produit) REFERENCES Type_Produit(id_type_produit) 
); 
  
 
 
 
 
 
 
 
 
25 
 
CREATE TABLE Personnalisation ( 
    id_article INT PRIMARY KEY, 
    nom_creation VARCHAR(100) NOT NULL, 
    date_creation DATE NOT NULL DEFAULT (CURRENT_DATE), 
    format_contenance VARCHAR(30) NOT NULL, 
    prix_creation DECIMAL(8, 2) NOT NULL CHECK (prix_creation > 0), 
    statut_validation VARCHAR(20) NOT NULL DEFAULT 'à valider' 
        CHECK (statut_validation IN ('à valider', 'validée', 'refusée')), 
    id_client INT NOT NULL, 
    CONSTRAINT uq_perso_client_nom 
        UNIQUE (id_client, nom_creation), 
    CONSTRAINT fk_perso_article 
        FOREIGN KEY (id_article) REFERENCES Article(id_article), 
    CONSTRAINT fk_perso_client 
        FOREIGN KEY (id_client) REFERENCES Client(id_client) 
); 
  
CREATE TABLE Arome ( 
    id_arome INT PRIMARY KEY AUTO_INCREMENT, 
    nom_arome VARCHAR(50) NOT NULL UNIQUE, 
    famille_olfactive VARCHAR(50) NOT NULL 
); 
  
CREATE TABLE Ligne_Arome ( 
    id_personnalisation INT NOT NULL, 
    id_arome INT NOT NULL, 
    dosage_pourcent INT NOT NULL CHECK (dosage_pourcent BETWEEN 1 AND 100), 
    PRIMARY KEY (id_personnalisation, id_arome), 
    CONSTRAINT fk_ligne_arome_perso 
        FOREIGN KEY (id_personnalisation) REFERENCES Personnalisation(id_article), 
    CONSTRAINT fk_ligne_arome_arome 
        FOREIGN KEY (id_arome) REFERENCES Arome(id_arome) 
); 
  
CREATE TABLE Commande ( 
    id_commande INT PRIMARY KEY AUTO_INCREMENT, 
    date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, 
    statut_commande VARCHAR(20) NOT NULL DEFAULT 'devis' 
        CHECK (statut_commande IN ('devis', 'réglée', 'expédiée', 'livrée')), 
    frais_livraison DECIMAL(6, 2) NOT NULL DEFAULT 0.00 CHECK (frais_livraison >= 0), 
    montant_total DECIMAL(10, 2) NOT NULL DEFAULT 0.00 CHECK (montant_total >= 0), 
    id_client INT NOT NULL, 
    id_adresse_livraison INT NOT NULL, 
    id_adresse_facturation INT NOT NULL, 
    CONSTRAINT fk_commande_client 
        FOREIGN KEY (id_client) REFERENCES Client(id_client), 
    CONSTRAINT fk_commande_adresse_livraison 
        FOREIGN KEY (id_adresse_livraison) REFERENCES Adresse(id_adresse), 
    CONSTRAINT fk_commande_adresse_facturation 
        FOREIGN KEY (id_adresse_facturation) REFERENCES Adresse(id_adresse) 
); 
  
CREATE TABLE Ligne_Commande ( 
    id_commande INT NOT NULL, 
    id_article INT NOT NULL, 
    quantite_commandee INT NOT NULL DEFAULT 1 CHECK (quantite_commandee > 0), 
    prix_unitaire DECIMAL(8, 2) NOT NULL CHECK (prix_unitaire >= 0), 
    PRIMARY KEY (id_commande, id_article), 
    CONSTRAINT fk_ligne_commande_commande 
        FOREIGN KEY (id_commande) REFERENCES Commande(id_commande), 
    CONSTRAINT fk_ligne_commande_article 
        FOREIGN KEY (id_article) REFERENCES Article(id_article) 
); 
  
CREATE TABLE Reglement ( 
    id_reglement INT PRIMARY KEY AUTO_INCREMENT, 
    etat VARCHAR(20) NOT NULL DEFAULT 'en attente' 
        CHECK (etat IN ('en attente', 'validé', 'refusé')), 
    methode VARCHAR(20) NOT NULL 
        CHECK (methode IN ('CB', 'PayPal', 'virement')), 
    reference_transaction VARCHAR(100) NULL UNIQUE, 
    date_reglement DATETIME NULL, 
    id_commande INT NOT NULL, 
    CONSTRAINT chk_reglement_valide 
        CHECK (etat <> 'validé' OR (date_reglement IS NOT NULL AND reference_transaction IS NOT NULL)), 
26 
 
    CONSTRAINT fk_reglement_commande 
        FOREIGN KEY (id_commande) REFERENCES Commande(id_commande) 
); 
  
 
CREATE TABLE Avis ( 
    id_avis INT PRIMARY KEY AUTO_INCREMENT, 
    titre VARCHAR(100) NULL, 
    description TEXT NULL, 
    note INT NOT NULL CHECK (note BETWEEN 0 AND 4), 
    date_avis DATE NOT NULL DEFAULT (CURRENT_DATE), 
    masque BOOLEAN NOT NULL DEFAULT FALSE, 
    reponse_admin TEXT NULL, 
    date_reponse DATE NULL, 
    id_client INT NOT NULL, 
    id_type_produit INT NOT NULL, 
    id_commande INT NOT NULL, 
    id_admin INT NULL, 
    CONSTRAINT uq_avis_commande_produit 
        UNIQUE (id_commande, id_type_produit), 
    CONSTRAINT chk_avis_reponse_coherence 
        CHECK ( 
            (reponse_admin IS NULL AND date_reponse IS NULL AND id_admin IS NULL) 
            OR (reponse_admin IS NOT NULL AND date_reponse IS NOT NULL AND id_admin IS NOT NULL) 
        ), 
    CONSTRAINT chk_avis_date_reponse 
        CHECK (date_reponse IS NULL OR date_reponse >= date_avis), 
    CONSTRAINT fk_avis_client 
        FOREIGN KEY (id_client) REFERENCES Client(id_client), 
    CONSTRAINT fk_avis_type_produit 
        FOREIGN KEY (id_type_produit) REFERENCES Type_Produit(id_type_produit), 
    CONSTRAINT fk_avis_commande 
        FOREIGN KEY (id_commande) REFERENCES Commande(id_commande), 
    CONSTRAINT fk_avis_admin 
        FOREIGN KEY (id_admin) REFERENCES Admin(id_admin) 
); 
  
CREATE TABLE Photos ( 
    id_photo INT PRIMARY KEY AUTO_INCREMENT, 
    chemin_photo VARCHAR(255) NOT NULL, 
    alt_photo VARCHAR(150) NULL, 
    photo_principale BOOLEAN NOT NULL DEFAULT FALSE, 
    texture BOOLEAN NOT NULL DEFAULT FALSE, 
    id_variante INT NULL, 
    id_lot INT NULL, 
    id_avis INT NULL, 
    CONSTRAINT chk_photos_cible_unique 
        CHECK ( 
            (CASE WHEN id_variante IS NOT NULL THEN 1 ELSE 0 END) 
            + (CASE WHEN id_lot IS NOT NULL THEN 1 ELSE 0 END) 
            + (CASE WHEN id_avis IS NOT NULL THEN 1 ELSE 0 END) = 1 
        ), 
    CONSTRAINT chk_photos_avis_flags 
        CHECK (id_avis IS NULL OR (photo_principale = FALSE AND texture = FALSE)), 
    CONSTRAINT fk_photos_variante 
        FOREIGN KEY (id_variante) REFERENCES Variante_Produit(id_article), 
    CONSTRAINT fk_photos_lot 
        FOREIGN KEY (id_lot) REFERENCES Lot_Produits(id_article), 
    CONSTRAINT fk_photos_avis 
        FOREIGN KEY (id_avis) REFERENCES Avis(id_avis) 
); 