<?php
/**
 * ============================================================================
 *  TS03.1 - Génération du catalogue : produits, catégories, regroupements et lots
 *  Jeu de données de démonstration InnoSens
 * ============================================================================
 * Ce scrpit se connecte à la base MariaDB « innosens » et y insère directement :
 *    - 37 catégories (10 catégories principales, avec sous-catégories et un 3e niveau)
 *    - 44 produits (types de produits) tirés du cahier des charges (CDCFT)
 *    - 30 couples de produits apparentés
 *    - 95 variantes de produits (teintes, formats) avec leur prix et leur stock
 *    - 8 lots (produits composés) et leur composition
 *    - 4 regroupements (Nouveautés, Soldes, Made in France, Coups de coeur)
 */

//  Initialisation de Faker, connexion à la base, fonction d'insertion

require __DIR__ . '/vendor/autoload.php';
$faker = Faker\Factory::create('fr_FR');
$faker->seed(2026);   // graine fixe : résultat reproductible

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

/** Renvoie $tableau[$cle] s'il existe, sinon NULL (pour les informations facultatives d'un produit). */
function lire(array $tableau, string $cle)
{
    if (isset($tableau[$cle])) {
        return $tableau[$cle];
    }
    return null;
}

// On ne remplit pas deux fois la base : si des produits existent déjà, on s'arrête.
if ($pdo->query('SELECT COUNT(*) FROM Type_Produit')->fetchColumn() > 0) {
    exit("La table Type_Produit contient déjà des données : relancez script.sql pour repartir d'une base vide.\n");
}

// Tout ce qui suit est fait dans une transaction : en cas d'erreur, rien n'est enregistré à moitié.
$pdo->beginTransaction();
try {

//  Catégories
// Chaque ligne : [clé courte, nom, clé de la catégorie parente (null si principale), description]
// Il y a 10 catégories principales, chacune avec au moins 2 sous-catégories, et un 3e niveau pour certaines.
$categories = [
    ['teint', 'Maquillage du teint', null, 'Fonds de teint, correcteurs, bronzer et blush'],
    ['fonds', 'Fonds de teint et crèmes teintées', 'teint', null],
    ['bb', 'BB crèmes', 'fonds', null],
    ['cc', 'CC crèmes', 'fonds', null],
    ['fdt', 'Fonds de teint', 'fonds', null],
    ['correct', 'Correcteurs et illuminateurs', 'teint', null],
    ['bronz', 'Bronzer et blush crème', 'teint', null],
    ['yeuxlev', 'Maquillage yeux et lèvres', null, 'Mascara, crayons yeux et lèvres'],
    ['yeux', 'Yeux et sourcils', 'yeuxlev', null],
    ['levres', 'Lèvres', 'yeuxlev', null],
    ['pmixtes', 'Parfums mixtes', null, 'Les 9 parfums mixtes, coeur de la collection'],
    ['frais', 'Frais et lumineux', 'pmixtes', null],
    ['boises', 'Boisés et ambrés', 'pmixtes', null],
    ['floraux', 'Floraux et verts', 'pmixtes', null],
    ['pfh', 'Parfums femmes et hommes', null, 'Parfums ciblés'],
    ['pfemmes', 'Parfums femmes', 'pfh', null],
    ['phommes', 'Parfums hommes', 'pfh', null],
    ['hydrat', 'Soins hydratants', null, 'Visage, mains et pieds'],
    ['visage', 'Soins du visage', 'hydrat', null],
    ['jour', 'Crèmes de jour', 'visage', null],
    ['nuit', 'Crèmes de nuit', 'visage', null],
    ['mainspieds', 'Mains et pieds', 'hydrat', null],
    ['serums', 'Sérums ciblés', null, 'Sérums pour le regard et la peau à imperfections'],
    ['regard', 'Sérums regard', 'serums', null],
    ['imperf', 'Sérums peau à imperfections', 'serums', null],
    ['nettoy', 'Nettoyage et démaquillage', null, 'Démaquillants, exfoliant et savons'],
    ['demaq', 'Démaquillants', 'nettoy', null],
    ['exfosav', 'Exfoliant et savons', 'nettoy', null],
    ['capil', 'Soins capillaires', null, 'Soins, lavage et coiffage'],
    ['soinscap', 'Soins et traitements', 'capil', null],
    ['lavcoiff', 'Lavage et coiffage', 'capil', null],
    ['access', 'Accessoires cheveux', null, 'Accessoires en bois et en satin'],
    ['bois', 'Accessoires en bois', 'access', null],
    ['satin', 'Accessoires en satin', 'access', null],
    ['coffrets', 'Coffrets', null, 'Ensembles de produits (lots)'],
    ['decouv', 'Coffrets découverte', 'coffrets', null],
    ['cadeau', 'Coffrets cadeaux', 'coffrets', null],
];

$idCategorie = [];   
$idCatParent = [];     
$nomCategorie = [];  
foreach ($categories as $c) {
    $cle = $c[0];
    $parent = $c[2];

    // les catégories sont listées parent d'abord : l'identifiant du parent est donc déjà connu
    $idParent = null;
    if ($parent !== null) {
        $idParent = $idCategorie[$parent];
    }

    $idCategorie[$cle] = inserer($pdo, 'Categorie', [
        'nom_categorie'         => $c[1],
        'description_categorie' => $c[3],
        'id_categorie_parent'   => $idParent,
    ]);
    $idCatParent[$cle] = $parent;
    $nomCategorie[$cle] = $c[1];
}

/** Remonte jusqu'à la catégorie principale */
function categorieMere(string $cle, array $idCatParent): string
{
    while ($idCatParent[$cle] !== null) {
        $cle = $idCatParent[$cle];
    }
    return $cle;
}

//  Produits (types de produits)
// Chaque ligne : [nom, catégorie, texture, information, variantes, informations en plus]
//  - variantes : liste de [nom de la variante, contenance, prix en euros]
//  - informations en plus (facultatif) : 'pose', 'fix', 'matiere', 'entretien'
$produits = [
    // maquillage bio (10 produits)
    ['Mascara', 'yeux', 'Liquide', 'tous types de cils', [['Noir intense', '8 ml', 16.90], ['Brun profond', '8 ml', 16.90]]],
    ['Bronzer crème', 'bronz', 'Crème', 'tous types de peau', [['Sable doré', '10 g', 18.50], ['Terre cuivrée', '10 g', 18.50], ['Brun profond', '10 g', 18.50]]],
    ['Blush crème', 'bronz', 'Crème', 'tous types de peau', [['Rose pétale', '5 g', 17.50], ['Corail doux', '5 g', 17.50], ['Pêche', '5 g', 17.50]]],
    ['BB crème', 'bb', 'Crème', 'peaux normales à mixtes', [['Clair', '30 ml', 21.00], ['Medium', '30 ml', 21.00], ['Hâlé', '30 ml', 21.00]]],
    ['CC crème', 'cc', 'Crème', 'peaux ternes', [['Clair', '30 ml', 23.00], ['Medium', '30 ml', 23.00], ['Hâlé', '30 ml', 23.00]]],
    ['Anti-cernes', 'correct', 'Crème', 'tous types de peau', [['Ivoire', '6 ml', 16.00], ['Beige', '6 ml', 16.00], ['Noisette', '6 ml', 16.00]]],
    ['Fond de teint', 'fdt', 'Crème', 'tous types de peau', [['Porcelaine', '30 ml', 26.00], ['Beige sable', '30 ml', 26.00], ['Caramel', '30 ml', 26.00]]],
    ['Highlighter', 'correct', 'Poudre', 'tous types de peau', [['Nacre dorée', '8 g', 19.00], ['Rosé perlé', '8 g', 19.00]]],
    ['Crayon à lèvres', 'levres', 'Solide', 'tous types de lèvres', [['Nude', '1,2 g', 12.50], ['Rose thé', '1,2 g', 12.50], ['Brique', '1,2 g', 12.50]]],
    ['Crayon à sourcils', 'yeux', 'Solide', 'tous types de sourcils', [['Blond', '1,1 g', 13.00], ['Châtain', '1,1 g', 13.00], ['Brun', '1,1 g', 13.00]]],

    // parfums naturels (9 mixtes, 3 femmes, 3 hommes)
    ['Éveil', 'frais', 'Liquide', 'bergamote, citron, petit-grain, thé vert', [['Eau de parfum', '30 ml', 39.00], ['Eau de parfum', '50 ml', 58.50]]],
    ['Brume', 'frais', 'Liquide', 'lavande, vétiver, musc blanc', [['Eau de parfum', '30 ml', 39.00], ['Eau de parfum', '50 ml', 58.50]]],
    ['Santal', 'boises', 'Liquide', 'santal, cèdre, vanille', [['Eau de parfum', '30 ml', 42.00], ['Eau de parfum', '50 ml', 63.00]]],
    ['Rosée', 'floraux', 'Liquide', 'rose, feuille de violette, pivoine', [['Eau de parfum', '30 ml', 39.00], ['Eau de parfum', '50 ml', 58.50]]],
    ['Néroli', 'floraux', 'Liquide', 'néroli, fleur d\'oranger, bois blond', [['Eau de parfum', '30 ml', 41.00], ['Eau de parfum', '50 ml', 61.50]]],
    ['Ambre doux', 'boises', 'Liquide', 'ambre, vanille, benjoin', [['Eau de parfum', '30 ml', 42.00], ['Eau de parfum', '50 ml', 63.00]]],
    ['Écume', 'frais', 'Liquide', 'sel marin, algue, bois flotté', [['Eau de parfum', '30 ml', 39.00], ['Eau de parfum', '50 ml', 58.50]]],
    ['Figuier', 'boises', 'Liquide', 'figue, feuille de figuier, noix de coco', [['Eau de parfum', '30 ml', 41.00], ['Eau de parfum', '50 ml', 61.50]]],
    ['Équinoxe', 'frais', 'Liquide', 'bergamote, cardamome, bois de gaïac', [['Eau de parfum', '30 ml', 43.00], ['Eau de parfum', '50 ml', 64.50]]],
    ['Pétale', 'pfemmes', 'Liquide', 'rose, pivoine, jasmin', [['Eau de parfum', '30 ml', 45.00], ['Eau de parfum', '50 ml', 67.50]]],
    ['Aube', 'pfemmes', 'Liquide', 'muguet, thé blanc, fleur de pommier', [['Eau de parfum', '30 ml', 45.00], ['Eau de parfum', '50 ml', 67.50]]],
    ['Velours', 'pfemmes', 'Liquide', 'iris, vanille, santal', [['Eau de parfum', '30 ml', 47.00], ['Eau de parfum', '50 ml', 70.50]]],
    ['Atlas', 'phommes', 'Liquide', 'cèdre de l\'Atlas, poivre, bergamote', [['Eau de parfum', '30 ml', 45.00], ['Eau de parfum', '50 ml', 67.50]]],
    ['Horizon', 'phommes', 'Liquide', 'vétiver, citron vert, gingembre', [['Eau de parfum', '30 ml', 45.00], ['Eau de parfum', '50 ml', 67.50]]],
    ['Obsidienne', 'phommes', 'Liquide', 'encens, patchouli, bois fumé', [['Eau de parfum', '30 ml', 47.00], ['Eau de parfum', '50 ml', 70.50]]],

    // soins de la peau (11 produits)
    ['Crème de jour', 'jour', 'Crème', 'peaux normales à sèches', [['Pot', '50 ml', 28.00], ['Pot', '30 ml', 18.00]]],
    ['Crème de nuit', 'nuit', 'Crème', 'tous types de peau', [['Pot', '50 ml', 32.00], ['Pot', '30 ml', 21.00]]],
    ['Sérum pour les cils', 'regard', 'Gel', 'cils fragiles', [['Flacon', '5 ml', 24.00]]],
    ['Sérum pour les boutons', 'imperf', 'Gel', 'peaux grasses à imperfections', [['Flacon', '15 ml', 22.00], ['Flacon', '30 ml', 35.20]]],
    ['Sérum pour les cernes', 'regard', 'Gel', 'tous types de peau', [['Flacon', '15 ml', 26.00]]],
    ['Exfoliant doux', 'exfosav', 'Crème', 'peaux sensibles', [['Tube', '75 ml', 17.00], ['Tube', '150 ml', 27.20]]],
    ['Savon dur', 'exfosav', 'Solide', 'tous types de peau', [['Pain', '100 g', 8.00]]],
    ['Crème pour les pieds', 'mainspieds', 'Crème', 'peaux très sèches', [['Tube', '75 ml', 14.00], ['Tube', '150 ml', 22.40]]],
    ['Crème pour les mains', 'mainspieds', 'Crème', 'mains abîmées', [['Tube', '50 ml', 11.00], ['Tube', '75 ml', 17.60]]],
    ['Démaquillant à l\'huile', 'demaq', 'Huile', 'tous types de peau', [['Flacon', '100 ml', 19.00], ['Flacon', '200 ml', 30.40]]],
    ['Baume démaquillant', 'demaq', 'Baume', 'peaux sèches et sensibles', [['Pot', '50 g', 20.00], ['Pot', '100 g', 32.00]]],

    // soins capillaires et accessoires (8 produits)
    ['Masque pour cheveux', 'soinscap', 'Crème', 'cheveux secs et cassants', [['Pot', '200 ml', 19.00], ['Pot', '400 ml', 30.40]], ['pose' => '10 minutes']],
    ['Huile pour cheveux', 'soinscap', 'Huile', 'cheveux secs et bouclés', [['Flacon', '50 ml', 18.00], ['Flacon', '100 ml', 28.80]]],
    ['Démêlant', 'soinscap', 'Liquide', 'cheveux fins et bouclés', [['Spray', '150 ml', 12.00], ['Spray', '250 ml', 19.20]]],
    ['Gel coiffant', 'lavcoiff', 'Gel', 'tous types de cheveux', [['Tube', '100 ml', 11.00], ['Tube', '200 ml', 17.60]], ['fix' => 'Moyen']],
    ['Shampoing bio', 'lavcoiff', 'Liquide', 'selon le besoin capillaire', [['Cheveux secs', '250 ml', 12.00], ['Cheveux gras', '250 ml', 12.00], ['Cheveux fins', '250 ml', 12.00], ['Cheveux bouclés', '250 ml', 12.00]]],
    ['Bonnet en satin', 'satin', null, 'protège les cheveux la nuit', [['Ivoire', 'Taille unique', 19.00], ['Vert sauge', 'Taille unique', 19.00]], ['matiere' => 'Satin', 'entretien' => 'Lavage en machine à 30 °C']],
    ['Peigne en bois', 'bois', null, 'démêle sans casser', [['Dents larges', '14 cm', 9.00], ['Dents fines', '14 cm', 9.00]], ['matiere' => 'Hêtre', 'entretien' => 'Essuyer avec un chiffon sec']],
    ['Brosse en bois', 'bois', null, 'brossage doux du cuir chevelu', [['Ronde', '22 cm', 17.00], ['Plate', '24 cm', 27.20]], ['matiere' => 'Bambou', 'entretien' => 'Retirer les cheveux après chaque usage']],
];

// Composition INCI (liste des ingrédients) selon la catégorie principale du produit
$inci = [
    'teint'   => 'Simmondsia Chinensis Seed Oil, Butyrospermum Parkii Butter, Cera Alba, Mica, Iron Oxides',
    'yeuxlev' => 'Simmondsia Chinensis Seed Oil, Cera Alba, Iron Oxides, Tocopherol',
    'hydrat'  => 'Aloe Barbadensis Leaf Juice, Glycerin, Simmondsia Chinensis Seed Oil, Butyrospermum Parkii Butter',
    'serums'  => 'Aqua, Glycerin, Aloe Barbadensis Leaf Juice, Panthenol, Tocopherol',
    'nettoy'  => 'Helianthus Annuus Seed Oil, Glycerin, Cera Alba, Tocopherol',
    'capil'   => 'Aqua, Glycerin, Coco-Glucoside, Aloe Barbadensis Leaf Juice, Simmondsia Chinensis Seed Oil',
    'pmixtes' => 'Alcohol, Parfum (Fragrance), Aqua, Limonene, Linalool',
    'pfh'     => 'Alcohol, Parfum (Fragrance), Aqua, Limonene, Linalool',
];

$idProduit = [];
foreach ($produits as $p) {
    $nom = $p[0];
    $cleCategorie = $p[1];
    $information = $p[3];
    $extras = [];
    if (isset($p[5])) {
        $extras = $p[5];
    }

    // le type de produit change le contenu des champs (un parfum n'a pas de « type de peau », etc.)
    $mere = categorieMere($cleCategorie, $idCatParent);
    if ($mere === 'pmixtes') {
        $estParfum = true;      // parfum mixte
    } elseif ($mere === 'pfh') {
        $estParfum = true;      // parfum femme ou homme
    } else {
        $estParfum = false;     // ce n'est pas un parfum
    }

    if ($mere === 'access') {
        $estAccessoire = true;    // peigne, brosse, bonnet
    } else {
        $estAccessoire = false;
    }

    // valeurs par défaut : on les remplace selon le type de produit
    $description = "$nom : produit InnoSens d'inspiration naturelle (" . mb_strtolower($nomCategorie[$cleCategorie]) . ').'; // mb permet de gérer les accents
    $aspects = 'Formulation d\'origine naturelle, non testée sur les animaux.';
    $composition = null;
    $conseils = 'Appliquer selon les conseils figurant sur l\'emballage.';
    $precautions = 'Éviter le contact avec les yeux. Tenir hors de portée des enfants.';
    $typePeau = $information;
    $notes = null;

    if (isset($inci[$mere])) {
        $composition = $inci[$mere];
    }
    if ($estParfum) {
        $description = "$nom : parfum naturel InnoSens aux notes de $information.";
        $conseils = 'Vaporiser à 20 cm de la peau, sur les points de pulsation.';
        $precautions = 'Tenir à l\'écart des flammes. Éviter le contact avec les yeux.';
        $typePeau = null;
        $notes = $information;   
    }
    if ($estAccessoire) {
        $aspects = null;
        $conseils = null;
        $precautions = null;
        $typePeau = null;
    }

    $idProduit[$nom] = inserer($pdo, 'Type_Produit', [
        'nom_produit'           => $nom,
        'description_generale'  => $description,
        'aspects_techniques'    => $aspects,
        'commentaire_entretien' => lire($extras, 'entretien'),
        'composition_inci'      => $composition,
        'conseils_utilisation'  => $conseils,
        'precautions_emploi'    => $precautions,
        'type_peau_cheveux'     => $typePeau,
        'notes_olfactives'      => $notes,
        'texture'               => $p[2],
        'temps_pose'            => lire($extras, 'pose'),
        'niveau_fixation'       => lire($extras, 'fix'),
        'matiere'               => lire($extras, 'matiere'),
        'vendable_seul'         => 1,
    ]);
}

//  Produits apparentés 
$couples = [
    ['Éveil', 'Brume'], ['Éveil', 'Écume'], ['Santal', 'Ambre doux'], ['Santal', 'Figuier'], ['Rosée', 'Néroli'],
    ['Pétale', 'Aube'], ['Aube', 'Velours'], ['Atlas', 'Horizon'], ['Horizon', 'Obsidienne'], ['Équinoxe', 'Éveil'],
    ['BB crème', 'CC crème'], ['BB crème', 'Fond de teint'], ['CC crème', 'Anti-cernes'], ['Fond de teint', 'Anti-cernes'],
    ['Anti-cernes', 'Highlighter'], ['Bronzer crème', 'Blush crème'], ['Mascara', 'Crayon à sourcils'],
    ['Sérum pour les cils', 'Mascara'], ['Crème de jour', 'Crème de nuit'], ['Crème pour les mains', 'Crème pour les pieds'],
    ['Sérum pour les cernes', 'Anti-cernes'], ['Démaquillant à l\'huile', 'Baume démaquillant'], ['Exfoliant doux', 'Savon dur'],
    ['Masque pour cheveux', 'Huile pour cheveux'], ['Démêlant', 'Shampoing bio'], ['Peigne en bois', 'Brosse en bois'],
    ['Bonnet en satin', 'Masque pour cheveux'], ['Gel coiffant', 'Démêlant'], ['Crayon à lèvres', 'Blush crème'],
    ['Crème de jour', 'Sérum pour les cernes'],
];

foreach ($couples as $couple) {
    $id1 = $idProduit[$couple[0]];
    $id2 = $idProduit[$couple[1]];
    // on range donc le plus petit en premier car id_type_produit_1 < id_type_produit_2 (contrainte CHECK) 
    $plusPetit = min($id1, $id2);
    $plusGrand = max($id1, $id2);
    inserer($pdo, 'Produit_Apparente', ['id_type_produit_1' => $plusPetit, 'id_type_produit_2' => $plusGrand]);
}

//  Variantes de produits (teintes, formats)
// Pourcentage de solde (en %) pour les produits en promotion.
$soldes = [
    'Éveil' => 20, 'Brume' => 15, 'Écume' => 30, 'Crème de jour' => 10, 'Savon dur' => 20, 'Masque pour cheveux' => 25,
    'Bonnet en satin' => 15, 'Gel coiffant' => 20, 'Blush crème' => 10, 'Highlighter' => 15, 'Crème pour les pieds' => 30,
    'Mascara' => 10,
];

$premiereVariante = [];  

foreach ($produits as $p) {
    $nom = $p[0];

    $pourcentageSolde = 0;
    if (isset($soldes[$nom])) {
        $pourcentageSolde = $soldes[$nom];
    }

    foreach ($p[4] as $variante) {
        $nomVariante = $variante[0];
        $contenance = $variante[1];
        $prix = $variante[2];   // le prix de chaque variante est écrit dans la liste des produits

        // chaque variante est d'abord un « article », puis une ligne de Variante_Produit avec le même identifiant
        $idArticle = inserer($pdo, 'Article', ['type_article' => 'VARIANTE']);
        inserer($pdo, 'Variante_Produit', [
            'id_article'         => $idArticle,
            'nom_variante'       => "$nom - $nomVariante",
            'description'        => "$nom, variante $nomVariante ($contenance).",
            'contenance_taille'  => $contenance,
            'prix_initial'       => $prix,
            'pourcentage_solde'  => $pourcentageSolde,
            'quantite'           => $faker->numberBetween(15, 180),
            'seuil_alerte_stock' => $faker->randomElement([5, 10, 15]),
            'id_type_produit'    => $idProduit[$nom],
        ]);

        if (!isset($premiereVariante[$nom])) {
            $premiereVariante[$nom] = $idArticle;
        }
    }
}

//  Lots 
// Chaque ligne : [nom, description, prix de vente, prix soldé (null si pas soldé), produits du lot, catégories]
$lots = [
    ['Coffret Découverte Parfums Mixtes', 'Cinq parfums mixtes à découvrir en 30 ml.', 99.00, 84.90,
        ['Éveil', 'Brume', 'Santal', 'Rosée', 'Néroli'], ['decouv', 'cadeau']],
    ['Coffret Teint Naturel', 'Le teint bio au complet : BB crème, anti-cernes, highlighter et blush.', 68.00, null,
        ['BB crème', 'Anti-cernes', 'Highlighter', 'Blush crème'], ['cadeau']],
    ['Rituel Hydratation Visage', 'Crème de jour, crème de nuit, sérum cernes et démaquillant.', 84.00, 74.90,
        ['Crème de jour', 'Crème de nuit', 'Sérum pour les cernes', 'Démaquillant à l\'huile'], ['cadeau']],
    ['Coffret Parfums Hommes', 'Atlas, Horizon et Obsidienne en 30 ml.', 120.00, null,
        ['Atlas', 'Horizon', 'Obsidienne'], ['decouv']],
    ['Coffret Cheveux Éclat', 'Masque, huile, démêlant et shampoing bio.', 52.00, null,
        ['Masque pour cheveux', 'Huile pour cheveux', 'Démêlant', 'Shampoing bio'], ['decouv']],
    ['Trousse Voyage Douceur', 'Les essentiels pour voyager : bonnet, peigne, crèmes mains et pieds, savon.', 48.00, 42.90,
        ['Bonnet en satin', 'Peigne en bois', 'Crème pour les mains', 'Crème pour les pieds', 'Savon dur'], ['cadeau']],
    ['Coffret Regard', 'Mascara, crayon sourcils et sérum pour les cils.', 49.00, null,
        ['Mascara', 'Crayon à sourcils', 'Sérum pour les cils'], ['decouv']],
    ['Coffret Démaquillage Doux', 'Démaquillant, baume, exfoliant doux et savon dur.', 58.00, null,
        ['Démaquillant à l\'huile', 'Baume démaquillant', 'Exfoliant doux', 'Savon dur'], ['decouv']],
];

$idLot = []; 
$numeroLot = 0;

foreach ($lots as $lot) {
    $numeroLot = $numeroLot + 1;

    $idArticle = inserer($pdo, 'Article', ['type_article' => 'LOT']);
    inserer($pdo, 'Lot_Produits', [
        'id_article' => $idArticle,
        'nom_lot'    => $lot[0],
        'description' => $lot[1],
        'prix_vente' => $lot[2],
        'prix_solde' => $lot[3],
    ]);
    $idLot[$numeroLot] = $idArticle;

    foreach ($lot[4] as $nomProduit) {
        inserer($pdo, 'Composition_Lot', [
            'id_lot'      => $idArticle,
            'id_variante' => $premiereVariante[$nomProduit],
            'quantite'    => 1,
        ]);
    }

    // catégories du lot
    foreach ($lot[5] as $cleCategorie) {
        inserer($pdo, 'Categorie_Lot', ['id_categorie' => $idCategorie[$cleCategorie], 'id_lot' => $idArticle]);
    }
}

//  Affectation des produits aux catégories
foreach ($produits as $p) {
    inserer($pdo, 'Categorie_Produit', ['id_categorie' => $idCategorie[$p[1]], 'id_type_produit' => $idProduit[$p[0]]]);
}

//  Regroupements
$idRegroupement = [
    'nouveautes' => inserer($pdo, 'Regroupement', ['nom_regroupement' => 'Nouveautés']),
    'soldes'     => inserer($pdo, 'Regroupement', ['nom_regroupement' => 'Soldes']),
    'france'     => inserer($pdo, 'Regroupement', ['nom_regroupement' => 'Made in France']),
    'coeur'      => inserer($pdo, 'Regroupement', ['nom_regroupement' => 'Coups de coeur']),
];

// Produits de chaque regroupement.
$produitsDuRegroupement = [
    'nouveautes' => ['Équinoxe', 'Obsidienne', 'Figuier', 'Sérum pour les cils', 'Highlighter', 'Baume démaquillant',
        'Brosse en bois', 'CC crème', 'Bronzer crème'],
    'soldes'     => array_keys($soldes),
    'france'     => ['Crème de jour', 'Crème de nuit', 'Crème pour les mains', 'Crème pour les pieds', 'Savon dur',
        'Exfoliant doux', 'Démaquillant à l\'huile', 'Baume démaquillant', 'Masque pour cheveux', 'Huile pour cheveux',
        'Shampoing bio', 'Peigne en bois', 'Brosse en bois'],
    'coeur'      => ['Éveil', 'Santal', 'Néroli', 'Pétale', 'Atlas', 'BB crème', 'Crème de jour', 'Shampoing bio'],
];

foreach ($produitsDuRegroupement as $cleRegroupement => $listeProduits) {
    foreach ($listeProduits as $nomProduit) {
        inserer($pdo, 'Produit_Regroupement', [
            'id_type_produit' => $idProduit[$nomProduit],
            'id_regroupement' => $idRegroupement[$cleRegroupement],
        ]);
    }
}

// Lots de chaque regroupement : [numéro du lot dans la liste des lots, regroupement]
$lotsDuRegroupement = [
    [1, 'soldes'], [3, 'soldes'], [6, 'soldes'],
    [2, 'nouveautes'], [7, 'nouveautes'],
    [5, 'france'], [8, 'france'], [3, 'france'],
    [1, 'coeur'], [4, 'coeur'],
];
foreach ($lotsDuRegroupement as $lr) {
    inserer($pdo, 'Lot_Regroupement', ['id_lot' => $idLot[$lr[0]], 'id_regroupement' => $idRegroupement[$lr[1]]]);
}

$pdo->commit();  

} catch (Throwable $e) {
    $pdo->rollBack(); 
    throw $e;
}

//  Résumé affiché à l'écran : nombre de lignes de chaque table
$tables = ['Categorie', 'Type_Produit', 'Produit_Apparente', 'Article', 'Variante_Produit', 'Lot_Produits',
    'Composition_Lot', 'Categorie_Produit', 'Categorie_Lot', 'Regroupement', 'Produit_Regroupement', 'Lot_Regroupement'];
foreach ($tables as $table) {
    $nombre = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    echo str_pad($table, 22) . ' : ' . $nombre . " lignes\n";
}
