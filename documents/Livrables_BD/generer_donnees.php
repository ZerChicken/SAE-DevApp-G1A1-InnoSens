<?php
/**
 * ============================================================================
 *  TS03.2 - Génération des clients, des commandes et des règlements
 *  Jeu de données de démonstration InnoSens, produit avec la bibliothèque PHP Faker
 * ============================================================================
 *
 * CE QUE FAIT CE SCRIPT
 *   Il se connecte à la base MariaDB « innosens » et y INSÈRE directement :
 *     1. 50 clients et leurs adresses (France, plusieurs départements)
 *     2. 104 commandes avec leurs lignes (environ 5 articles par commande)
 *     3. les règlements des commandes (validés, refusés, en attente)
 *     4. 10 cartes bancaires (numéros masqués)
 *   Il calcule aussi le chiffre d'affaires et les points de fidélité de chaque client.
 *
 * AVANT DE LE LANCER
 *   1. Avoir exécuté script.sql (création des tables) puis inséré le catalogue (TS03.1) :
 *      les lignes de commande utilisent les articles et les prix du catalogue.
 *   2. Avoir activé l'extension « pdo_mysql » dans php.ini (ligne extension=pdo_mysql).
 *
 * UTILISATION (PowerShell, dans le dossier Livrables_BD)
 *   $env:DB_PASS = "mot_de_passe_mariadb"     # seulement si l'utilisateur root a un mot de passe
 *   php generer_donnees.php
 *
 * LIVRABLE
 *   Pour obtenir un fichier insertions.sql à rendre, on exporte ensuite la base avec mysqldump.
 *
 * REPRODUCTIBILITÉ
 *   Le générateur utilise une graine fixe (seed) : on obtient toujours les mêmes données.
 *   Seule exception : les hash bcrypt des mots de passe, dont le « sel » est aléatoire.
 */

//  Initialisation de Faker, connexion à la base, fonction d'insertion

// Faker est installé par Composer dans le dossier vendor/.
require __DIR__ . '/vendor/autoload.php';
$faker = Faker\Factory::create('fr_FR');   // données françaises (noms, prénoms, rues...)
$faker->seed(2026);                        // graine fixe : résultat reproductible

// Connexion à MariaDB. Les valeurs par défaut peuvent être changées avec des variables d'environnement.
$hote = getenv('DB_HOST') ?: 'localhost';
$base = getenv('DB_NAME') ?: 'innosens';
$user = getenv('DB_USER') ?: 'root';
$mdp  = getenv('DB_PASS') ?: 'root';
$pdo = new PDO("mysql:host=$hote;dbname=$base;charset=utf8mb4", $user, $mdp, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,   // une erreur SQL arrête le script avec un message clair
]);

/**
 * Insère UNE ligne dans une table et renvoie l'identifiant créé (AUTO_INCREMENT).
 * $ligne est un tableau « nom de colonne => valeur ».
 * Les « ? » sont remplacés par les valeurs : PDO s'occupe des apostrophes et des NULL.
 */
function inserer(PDO $pdo, string $table, array $ligne): int
{
    $colonnes = implode(', ', array_keys($ligne));
    $marques  = implode(', ', array_fill(0, count($ligne), '?'));
    $pdo->prepare("INSERT INTO $table ($colonnes) VALUES ($marques)")->execute(array_values($ligne));
    return (int) $pdo->lastInsertId();
}

/** Date/heure PHP au format DATETIME de MySQL (AAAA-MM-JJ HH:MM:SS). */
function fdate(DateTime $d): string { return $d->format('Y-m-d H:i:s'); }

// On ne remplit pas deux fois la base : si des clients existent déjà, on s'arrête.
if ($pdo->query('SELECT COUNT(*) FROM Client')->fetchColumn() > 0) {
    exit("La table Client contient déjà des données : relancez script.sql pour repartir d'une base vide.\n");
}

// Le frais de livraison est fixe (aucune règle de seuil dans le cahier des charges).
const FRAIS_LIVRAISON = 4.90;

//  Articles et prix

// Résultat : un tableau « id_article => prix ». Les prix viennent de la base, on ne les invente pas.
//  - variante : prix initial moins le pourcentage de solde ;
//  - lot      : prix soldé s'il existe, sinon prix de vente.
$prixVariantes = $pdo->query('SELECT id_article, ROUND(prix_initial * (1 - pourcentage_solde / 100), 2) FROM Variante_Produit')
                     ->fetchAll(PDO::FETCH_KEY_PAIR);
$prixLots      = $pdo->query('SELECT id_article, COALESCE(prix_solde, prix_vente) FROM Lot_Produits')
                     ->fetchAll(PDO::FETCH_KEY_PAIR);

if (!$prixVariantes || !$prixLots) {
    exit("Le catalogue est vide : insérez d'abord les produits et les lots (TS03.1).\n");
}

// Tout ce qui suit est fait dans une transaction : en cas d'erreur, rien n'est enregistré à moitié.
$pdo->beginTransaction();
try {

//  Clients et adresses

// Villes françaises avec leur code postal.
$villes = [['Toulouse', '31000'], ['Blagnac', '31700'], ['Colomiers', '31770'], ['Albi', '81000'], ['Montauban', '82000'], ['Auch', '32000'],
    ['Montpellier', '34000'], ['Marseille', '13001'], ['Lyon', '69003'], ['Bordeaux', '33000'], ['Nantes', '44000'], ['Lille', '59000'],
    ['Strasbourg', '67000'], ['Paris', '75011'], ['Nice', '06000'], ['Rennes', '35000'], ['Rouen', '76000'], ['Dijon', '21000'],
    ['Grenoble', '38000'], ['Bayonne', '64100'], ['Perpignan', '66000'], ['Tours', '37000'], ['Limoges', '87000'], ['Clermont-Ferrand', '63000'], ['Metz', '57000']];

$NB_CLIENTS = 50;
$idClient  = [];  
$adresses  = [];   
$titulaire = []; 

for ($i = 1; $i <= $NB_CLIENTS; $i++) {
    // Identité et coordonnées tirées par Faker. unique() garantit qu'une valeur n'est jamais répétée.
    $prenom = $faker->unique()->firstName();
    $nom    = $faker->lastName();
    $email  = $faker->unique()->email();

    // Téléphone mobile : « 06 » ou « 07 » suivi de 8 chiffres (regex). optional(0.85) : 85 % des clients ont un numéro, 15 % n'en ont pas (NULL).
    $tel = $faker->optional(0.85)->regexify('0[67][0-9]{8}');

    // Date d'inscription avant la première commande (janvier 2026).
    $inscription = $faker->dateTimeBetween('2025-09-01 08:00:00', '2026-01-04 20:00:00');

    // Un client sur neuf n'a pas donné son consentement RGPD.
    $consent = $i % 9 !== 0;
    // Date de consentement : renseignée seulement si le client a consenti (contrainte chk_client_consentement).
    if ($consent) {
        $consentementDonnees = 1;                  // le client a consenti
        $dateConsent = fdate($inscription);        // à la date de son inscription
    } else {
        $consentementDonnees = 0;                  // le client n'a pas consenti
        $dateConsent = null;                       // donc pas de date 
    }

    if ($i === 48) {
        $compteActif = 0;   // le client numéro 48 : compte désactivé
    } else {
        $compteActif = 1;   // tous les autres : compte actif
    }
    $idClient[$i] = inserer($pdo, 'Client', [
        'nom'                  => $nom,
        'prenom'               => $prenom,
        'email'                => $email,
        'mdp_hashe'            => password_hash("Motdepasse$i!", PASSWORD_DEFAULT),   // mot de passe haché, jamais en clair
        'telephone'            => $tel,
        'ca_cumule'            => 0,                       // recalculé une fois les commandes insérées
        'points_fidelite'      => 0,                       // idem
        'compte_actif'         => $compteActif,   
        'date_inscription'     => fdate($inscription),
        'consentement_donnees' => $consent ? 1 : 0,
        'date_consentement'    => $dateConsent,
    ]);
    $titulaire[$i] = "$prenom " . strtoupper($nom);

    // Adresses : tous les clients en ont une.
    $nbAdresses = $i % 4 === 0 ? 2 : 1;
    for ($k = 0; $k < $nbAdresses; $k++) {
        $ville = $villes[($i * 7) % count($villes)]; // en multipliant par 7, on parcourt la liste de 7 en 7 pour répartir les clients sur toute la France.
        $idAdresse = inserer($pdo, 'Adresse', [
            'rue'         => $faker->streetAddress(),
            'complement'  => $faker->randomElement([null, null, null, 'Bâtiment B', 'Appartement 12', 'Résidence Les Pins']),
            'code_postal' => $ville[1],
            'ville'       => $ville[0],
            'pays'        => 'France',
        ]);
        inserer($pdo, 'Client_Adresse', ['id_client' => $idClient[$i], 'id_adresse' => $idAdresse]);
        $adresses[$i][] = $idAdresse;
    }
}

// Commandes, lignes de commande ET règlements
$AUJOURDHUI = new DateTime('2026-12-04 18:00:00');   
$clientsAvecCarte = range(1, 10);                     // les 10 clients qui ont une carte bancaire enregistrée
$acheteurs = range(1, 44);                            // seuls les clients 1 à 44 commandent : les clients 45 à 50 n'ont aucune commande

// Dates des commandes : 90 réparties de janvier à octobre, 14 récentes (20 novembre - 4 décembre).
// Les récentes permettent d'avoir des commandes encore « devis », « réglées » ou « expédiées », pas seulement livrées.
$dates = [];
for ($i = 0; $i < 90; $i++) $dates[] = $faker->dateTimeBetween('2026-01-05 09:00:00', '2026-10-31 20:00:00');
for ($i = 0; $i < 14; $i++) $dates[] = $faker->dateTimeBetween('2026-11-20 09:00:00', '2026-12-04 17:00:00');
sort($dates);   // tri chronologique : le numéro de commande suit la date

$caClient = [];     // chiffre d'affaires cumulé par client (commandes hors devis)
$numRef = 0;        // compteur pour les références de transaction 

for ($n = 1; $n <= 104; $n++) {
    // Les 44 premières commandes sont une par client (chacun commande au moins une fois), les suivantes sont tirées au hasard.
    $i = $n <= 44 ? $acheteurs[$n - 1] : $faker->randomElement($acheteurs);
    $date = $dates[$n - 1];

    // permet d'assigner le statut de la commande en fonction du temps passé
    $ecart = $AUJOURDHUI->diff($date);  
    $joursDepuisCommande   = $ecart->days;   
    if     ($joursDepuisCommande > 20) $statut = 'livrée';
    elseif ($joursDepuisCommande > 8)  $statut = $faker->randomElement(['livrée', 'expédiée']);
    elseif ($joursDepuisCommande > 2)  $statut = $faker->randomElement(['expédiée', 'réglée']);
    else               $statut = $faker->randomElement(['réglée', 'devis']);

    // Articles de la commande : entre 3 et 7 articles différents (5 en moyenne)
    $nbArticles = $faker->randomElement([3, 4, 5, 5, 5, 6, 6, 7]);
    $articles = $faker->randomElements(array_keys($prixVariantes), $nbArticles);

    // une commande sur quatre environ contient un lot (produit composé) à la place du dernier article
    if ($faker->boolean(25)) {
        $articles[$nbArticles - 1] = $faker->randomElement(array_keys($prixLots));
    }

    // Lignes de la commande : pour chaque article, on choisit la quantité, on lit le prix et on calcule le total
    $lignes = [];
    $total = FRAIS_LIVRAISON;   // le total commence par les frais de livraison
    foreach ($articles as $idArticle) {
        if (isset($prixLots[$idArticle])) {
            // c'est un lot : il se commande toujours à l'unité
            $quantite = 1;
            $prix = (float) $prixLots[$idArticle];
        } else {
            // c'est une variante : le plus souvent 1, parfois 2 ou 3
            $quantite = $faker->randomElement([1, 1, 1, 1, 2, 3]);
            $prix = (float) $prixVariantes[$idArticle];
        }
        $lignes[] = ['id_article' => $idArticle, 'quantite_commandee' => $quantite, 'prix_unitaire' => $prix];
        $total = $total + $quantite * $prix;
    }
    $total = round($total, 2);

    // Insertion de la commande
    // livraison à la première adresse du client, facturation à sa dernière adresse (la même s'il n'en a qu'une)
    $adresseLivraison = $adresses[$i][0];
    $adresseFacturation = $adresses[$i][count($adresses[$i]) - 1];
    $idCommande = inserer($pdo, 'Commande', [
        'date_commande'          => fdate($date),
        'statut_commande'        => $statut,
        'frais_livraison'        => FRAIS_LIVRAISON,
        'montant_total'          => $total,
        'id_client'              => $idClient[$i],
        'id_adresse_livraison'   => $adresseLivraison,
        'id_adresse_facturation' => $adresseFacturation,
    ]);

    // Insertion des lignes de la commande
    foreach ($lignes as $ligne) {
        inserer($pdo, 'Ligne_Commande', [
            'id_commande'        => $idCommande,
            'id_article'         => $ligne['id_article'],
            'quantite_commandee' => $ligne['quantite_commandee'],
            'prix_unitaire'      => $ligne['prix_unitaire'],
        ]);
    }

    // Règlements
    // méthode de paiement : les clients qui ont une carte payent par carte, les autres par carte, PayPal ou virement
    if (in_array($i, $clientsAvecCarte)) {
        $methode = 'CB';
    } else {
        $methode = $faker->randomElement(['CB', 'CB', 'PayPal', 'virement']);
    }

    // un devis n'est pas payé : parfois un règlement « en attente », parfois aucun
    if ($statut === 'devis') {
        if ($faker->boolean(50)) {
            inserer($pdo, 'Reglement', [
                'etat'                  => 'en attente',
                'methode'               => $methode,
                'reference_transaction' => null,
                'date_reglement'        => null,
                'id_commande'           => $idCommande,
            ]);
        }
        continue;   // on passe à la commande suivante : un devis ne rapporte pas de chiffre d'affaires
    }

    // environ 7 % des commandes ont d'abord eu un paiement par carte refusé
    if ($faker->boolean(7)) {
        $dateRefus = date('Y-m-d H:i:s', $date->getTimestamp() + 2 * 60);   // 2 minutes après la commande
        inserer($pdo, 'Reglement', [
            'etat'                  => 'refusé',
            'methode'               => 'CB',
            'reference_transaction' => null,
            'date_reglement'        => $dateRefus,
            'id_commande'           => $idCommande,
        ]);
    }

    // toute commande hors devis a ensuite un règlement validé, avec une référence de transaction unique
    // (la contrainte chk_reglement_valide exige une date et une référence pour un règlement validé)
    $numRef = $numRef + 1;
    if ($methode === 'CB') {
        $prefixe = 'CB';
    } elseif ($methode === 'PayPal') {
        $prefixe = 'PP';
    } else {
        $prefixe = 'VIR';
    }
    $reference = $prefixe . '-2026-' . str_pad($numRef, 5, '0', STR_PAD_LEFT);   // par exemple CB-2026-00042

    $minutes = $faker->numberBetween(3, 30);   // le paiement est validé entre 3 et 30 minutes après la commande
    $dateValidation = date('Y-m-d H:i:s', $date->getTimestamp() + $minutes * 60);
    inserer($pdo, 'Reglement', [
        'etat'                  => 'validé',
        'methode'               => $methode,
        'reference_transaction' => $reference,
        'date_reglement'        => $dateValidation,
        'id_commande'           => $idCommande,
    ]);

    // le montant de la commande s'ajoute au chiffre d'affaires du client
    if (!isset($caClient[$i])) {
        $caClient[$i] = 0;   // première commande de ce client : on part de zéro
    }
    $caClient[$i] = $caClient[$i] + $total;
}

//  Cartes bancaires pour 10 clients

// seule la fin du numéro est conservée (« **** **** **** 1234 ») : jamais un numéro de carte complet
foreach ($clientsAvecCarte as $i) {
    $chiffres = $faker->numerify('####');       // 4 chiffres au hasard
    $mois     = $faker->numberBetween(1, 12);
    $annee    = $faker->numberBetween(28, 31);  // année sur 2 chiffres
    inserer($pdo, 'Carte_Bancaire', [
        'numero_masque'   => '**** **** **** ' . $chiffres,
        'date_expiration' => str_pad($mois, 2, '0', STR_PAD_LEFT) . '/' . $annee,   // mois sur 2 chiffres, par exemple 05/29
        'titulaire'       => $titulaire[$i],
        'id_client'       => $idClient[$i],
    ]);
}

//  Chiffre d'affaires et points de fidélité

// les clients sans commande (ou avec seulement des devis) restent à 0
// règle de points choisie pour la démonstration : 1 point par tranche de 10 € dépensés
$maj = $pdo->prepare('UPDATE Client SET ca_cumule = ?, points_fidelite = ? WHERE id_client = ?');
foreach ($caClient as $i => $ca) {
    $points = (int) floor($ca / 10);   // floor arrondit à l'entier inférieur : 198,6 € donne 19 points
    $maj->execute([round($ca, 2), $points, $idClient[$i]]);
}

$pdo->commit();   // tout s'est bien passé : on enregistre

} catch (Throwable $e) {
    $pdo->rollBack();   // une erreur : on annule tout ce qui a été inséré
    throw $e;
}

//  Résumé affiché à l'écran : nombre de lignes de chaque table
foreach (['Client', 'Adresse', 'Commande', 'Ligne_Commande', 'Reglement', 'Carte_Bancaire'] as $table) {
    $nombre = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    echo $table . ' : ' . $nombre . " lignes\n";
}
