-- US43 : pages du site dont le contenu est modifiable par l'administrateur

USE innosens;

-- page_fixe vaut 1 pour les pages qui ont leur propre fichier PHP (accueil, philosophie)
-- et 0 pour les pages créées par l'administrateur, affichées par visiteur/page.php
CREATE TABLE IF NOT EXISTS Page (
    id_page INT PRIMARY KEY AUTO_INCREMENT,
    titre VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    page_fixe BOOLEAN NOT NULL DEFAULT FALSE
);

-- Une page est découpée en blocs : emplacement dit à l'administrateur où se trouve le bloc
-- sur_titre, titre et image sont NULL si le bloc n'en a pas
CREATE TABLE IF NOT EXISTS Bloc_Page (
    id_bloc INT PRIMARY KEY AUTO_INCREMENT,
    id_page INT NOT NULL,
    numero INT NOT NULL,
    emplacement VARCHAR(100) NOT NULL,
    sur_titre VARCHAR(100) NULL,
    titre VARCHAR(150) NULL,
    texte TEXT NOT NULL,
    image VARCHAR(255) NULL,
    texte_alternatif VARCHAR(255) NULL,
    CONSTRAINT uq_bloc_page_numero UNIQUE (id_page, numero),
    CONSTRAINT fk_bloc_page
        FOREIGN KEY (id_page) REFERENCES Page(id_page)
);

INSERT IGNORE INTO Page (id_page, titre, slug, page_fixe) VALUES
(1, 'Accueil', 'accueil', TRUE),
(2, 'Notre philosophie', 'philosophie', TRUE);

INSERT IGNORE INTO Bloc_Page (id_bloc, id_page, numero, emplacement, sur_titre, titre, texte, image, texte_alternatif) VALUES
(1, 1, 1, 'Haut de la page', 'L''essentiel, inspiré par la nature', 'La beauté naturelle,\nà fleur de peau.', 'Des parfums singuliers, des soins délicats et un maquillage pensé pour révéler votre beauté.', 'images/coffrets/maquillage/lot_coffret-bonne-mine.webp', 'Produits InnoSens'),
(2, 1, 2, 'Carte posée sur l''image', NULL, 'Les rituels InnoSens', 'Prendre soin de soi.', NULL, NULL),
(3, 1, 3, 'Bandeau sous l''image (un atout par ligne)', NULL, NULL, '✻ Une beauté inspirée du végétal\n◇ Des compositions détaillées\n♁ Des rituels pour chacun\n♡ Une approche plus responsable', NULL, NULL),
(4, 2, 1, 'Haut de la page', 'Notre philosophie', 'Prendre soin de soi,\nnaturellement.', 'InnoSens imagine des parfums, des soins et un maquillage inspirés par la nature, pour une beauté simple, sincère et respectueuse.', 'images/coffrets/soin/lot_routine-visage-hydratation.webp', 'Crème de jour, crème de nuit et exfoliant doux InnoSens posés sur un fond clair'),
(5, 2, 2, 'Engagement 1', '✻ Le végétal', 'Une beauté inspirée de la nature', 'Nos formules privilégient les ingrédients d''origine naturelle et les extraits de plantes, choisis pour leur douceur sur la peau et les cheveux.', NULL, NULL),
(6, 2, 3, 'Engagement 2', '◇ La transparence', 'Des compositions détaillées', 'La liste complète des ingrédients est donnée sur chaque fiche produit, pour que chacun sache ce qu''il applique sur sa peau.', NULL, NULL),
(7, 2, 4, 'Engagement 3', '♁ Les rituels', 'Des gestes pour chacun', 'Teintes, contenances et types de peau ou de cheveux : nos produits se déclinent pour s''adapter à vos besoins et à vos envies.', NULL, NULL),
(8, 2, 5, 'Engagement 4', '♡ La responsabilité', 'Une approche plus responsable', 'Peignes et brosses en bois, trousse en coton biologique : nous avançons pas à pas vers une beauté plus durable.', NULL, NULL),
(9, 2, 6, 'Les parfums (bas de la page)', 'Le coeur de la collection', 'Des parfums élaborés à Grasse', 'Nos eaux de parfum d''origine naturelle sont composées à Grasse, berceau de la parfumerie. Chaque création raconte une émotion : la fraîcheur d''un matin, la chaleur d''un bois ou la douceur d''une fleur.', 'images/parfums/mixtes/eau-de-parfum-ambre-doux_50-ml.webp', 'Flacon de l''eau de parfum Ambre doux InnoSens en 50 ml');
