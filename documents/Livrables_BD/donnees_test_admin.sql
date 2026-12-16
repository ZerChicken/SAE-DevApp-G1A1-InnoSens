-- Compte administrateur de test (environnement local uniquement)
-- A charger apres script.sql et insertions.sql
-- Identifiants : admin@innosens.fr / Admin2026
-- Le mot de passe est stocke hache (password_hash de PHP)

USE innosens;

INSERT INTO Admin (nom, prenom, email, mdp_hashe)
VALUES ('Admin', 'Test', 'admin@innosens.fr', '$2y$10$hDkVrKJCHcU8P7ipxcjSd.jhtXGnku3zWvkEUWwssfUhsCfZVeL.u');
