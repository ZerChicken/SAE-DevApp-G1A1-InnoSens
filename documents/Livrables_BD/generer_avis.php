<?php
/**
 * ============================================================================
 *  TS03.3 - Génération des avis et de leurs réponses
 *  Jeu de données de démonstration InnoSens, produit avec la bibliothèque PHP Faker
 * ============================================================================
 *
 * Ce script permet de se connecter à la base MariaDB et y INSÈRE directement :
 *     - 2 administrateurs (ils signent les réponses aux avis)
 *     - 30 avis de clients, notés de 0 à 4
 *      - une réponse de l'administrateur pour 24 de ces avis
 *   Un client ne donne un avis que sur un produit qu'il a reçu : l'avis est lié
 *   à une commande livrée qui contient ce produit.
 */

//  Initialisation de Faker, connexion à la base, fonction d'insertion

require __DIR__ . '/vendor/autoload.php';
$faker = Faker\Factory::create('fr_FR');
$faker->seed(2026);                        // graine fixe : résultat reproductible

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
 */
function inserer(PDO $pdo, string $table, array $ligne): int
{
    $colonnes = implode(', ', array_keys($ligne));
    $marques  = implode(', ', array_fill(0, count($ligne), '?'));
    $pdo->prepare("INSERT INTO $table ($colonnes) VALUES ($marques)")->execute(array_values($ligne));
    return (int) $pdo->lastInsertId();
}

// On ne remplit pas deux fois la table : si des avis existent déjà, on s'arrête.
if ($pdo->query('SELECT COUNT(*) FROM Avis')->fetchColumn() > 0) {
    exit("La table Avis contient déjà des données : relancez script.sql pour repartir d'une base vide.\n");
}

//  Produits que chaque client a reçus

// Une ligne par couple (commande livrée, produit) : c'est ce couple qui porte l'avis.
// La contrainte UNIQUE (id_commande, id_type_produit) interdit deux avis pour le même couple.
// Seules les variantes sont prises en compte : un lot n'a pas de fiche produit à noter.
$requete = "SELECT DISTINCT c.id_commande, c.id_client, c.date_commande, cl.prenom,
                   v.id_type_produit, t.nom_produit
            FROM Commande c
            JOIN Client cl          ON cl.id_client = c.id_client
            JOIN Ligne_Commande l   ON l.id_commande = c.id_commande
            JOIN Variante_Produit v ON v.id_article = l.id_article
            JOIN Type_Produit t     ON t.id_type_produit = v.id_type_produit
            WHERE c.statut_commande = 'livrée'
            ORDER BY c.id_commande, v.id_type_produit";
// fetchAll récupère toutes les lignes du résultat. Chaque ligne devient un tableau
// où l'on retrouve une valeur par son nom de colonne, par exemple $achat['prenom'].
$achats = $pdo->query($requete)->fetchAll(PDO::FETCH_ASSOC);

$NB_AVIS = 30;
if (count($achats) < $NB_AVIS) {
    exit("Pas assez de commandes livrées pour créer $NB_AVIS avis : lancez d'abord generer_donnees.php.\n");
}

//  Textes des avis, par note
// Les notes vont de 0 (très mauvais) à 4 (excellent). {produit} sera remplacé par le nom du produit.
$titres = [
    4 => ['Un vrai coup de coeur', 'Je recommande', 'Très satisfait', 'Excellent produit'],
    3 => ['Bien dans l\'ensemble', 'Bon produit', 'Satisfait'],
    2 => ['Mitigé', 'Peut mieux faire', 'Correct sans plus'],
    1 => ['Déçu', 'Pas convaincu'],
    0 => ['Très décevant', 'À éviter'],
];

$descriptions = [
    4 => [
        '{produit} a dépassé mes attentes : la texture est agréable et le résultat se voit dès les premières utilisations.',
        'Je l\'utilise tous les jours depuis ma commande. {produit} est devenu un indispensable de ma routine.',
        'Très bonne qualité et livraison soignée. J\'ai déjà recommandé {produit} à mon entourage.',
    ],
    3 => [
        '{produit} est un bon produit, simple à utiliser. Il perd un point car la tenue pourrait être meilleure.',
        'Dans l\'ensemble je suis content de {produit}, même si le prix reste un peu élevé.',
        'Produit agréable. {produit} tient ses promesses, sans être exceptionnel.',
    ],
    2 => [
        '{produit} est correct sans plus : je m\'attendais à un effet plus marqué pour ce prix.',
        'Le produit est agréable mais je n\'ai pas vu de vraie différence avec {produit} après deux semaines.',
    ],
    1 => [
        '{produit} ne m\'a pas convaincu : la texture ne me convient pas et je ne le rachèterai pas.',
        'Je n\'ai pas aimé {produit}, l\'odeur est trop forte à mon goût.',
    ],
    0 => [
        '{produit} ne correspond pas du tout à la description. Mon achat est une vraie déception.',
        'Produit reçu abîmé, {produit} était inutilisable. Je ne le recommande pas.',
    ],
];

// Réponses de l'administrateur : le ton dépend de la note. {prenom} et {produit} sont remplacés.
$reponses = [
    'bonne' => [
        'Bonjour {prenom}, merci beaucoup pour votre retour sur {produit}. Nous sommes ravis qu\'il vous plaise. L\'équipe InnoSens',
        'Merci {prenom} pour votre confiance ! Votre avis nous encourage à continuer. L\'équipe InnoSens',
    ],
    'moyenne' => [
        'Bonjour {prenom}, merci pour votre avis. Nous prenons note de vos remarques sur {produit} pour améliorer nos produits. L\'équipe InnoSens',
    ],
    'mauvaise' => [
        'Bonjour {prenom}, nous sommes désolés que {produit} ne vous ait pas satisfait. Notre service client reste à votre disposition pour trouver une solution. L\'équipe InnoSens',
    ],
];

//  Notes : 10 notes de 4, 9 de 3, 5 de 2, 4 de 1 et 2 de 0 (30 au total), dans un ordre aléatoire.
$notes = [];
for ($i = 0; $i < 10; $i++) { $notes[] = 4; }
for ($i = 0; $i < 9; $i++)  { $notes[] = 3; }
for ($i = 0; $i < 5; $i++)  { $notes[] = 2; }
for ($i = 0; $i < 4; $i++)  { $notes[] = 1; }
for ($i = 0; $i < 2; $i++)  { $notes[] = 0; }
// shuffle mélange la liste : les notes ne sont plus rangées de la plus haute à la plus basse.
$notes = $faker->shuffle($notes);

// On tire 30 couples (commande, produit) au hasard parmi tous les achats possibles.
// Le « false » veut dire qu'un même couple ne peut pas être tiré deux fois.
$choisis = $faker->randomElements($achats, $NB_AVIS, false);

// La date du jour (à minuit). Elle sert à ne pas écrire de réponse dans le futur.
$AUJOURDHUI = new DateTime('today');

// Tout ce qui suit est fait dans une transaction : en cas d'erreur, rien n'est enregistré à moitié.
$pdo->beginTransaction();
try {

//  Administrateurs

$idAdmin = [];
for ($a = 1; $a <= 2; $a++) {
    $idAdmin[] = inserer($pdo, 'Admin', [
        'nom'       => $faker->lastName(),
        'prenom'    => $faker->firstName(),
        'email'     => "admin$a@innosens.fr",
        'mdp_hashe' => password_hash("Admin$a-Innosens!", PASSWORD_DEFAULT),   // mot de passe haché, jamais en clair
    ]);
}

//  Avis et réponses

$nbReponses = 0;
for ($n = 0; $n < $NB_AVIS; $n++) {
    $achat = $choisis[$n];
    $note  = $notes[$n];

    // On choisit un titre et une description au hasard parmi ceux qui correspondent à la note.
    $titre = $faker->randomElement($titres[$note]);
    $texte = $faker->randomElement($descriptions[$note]);

    // Dans la description, {produit} est remplacé par le nom du vrai produit.
    $texte = str_replace('{produit}', $achat['nom_produit'], $texte);

    // L'avis est écrit entre 7 et 19 jours après la commande (une commande livrée a plus de 20 jours).
    $nbJoursApresCommande = $faker->numberBetween(7, 19);
    $dateAvis = new DateTime($achat['date_commande']);
    $dateAvis->modify("+$nbJoursApresCommande days");

    $ligne = [
        'titre'           => $titre,
        'description'     => $texte,
        'note'            => $note,
        'date_avis'       => $dateAvis->format('Y-m-d'),
        'masque'          => 0,
        'id_client'       => $achat['id_client'],
        'id_type_produit' => $achat['id_type_produit'],
        'id_commande'     => $achat['id_commande'],
    ];

    // Un avis sur cinq (le 5e, le 10e, le 15e...) reste sans réponse. Les 24 autres reçoivent une réponse.
    // « % » donne le reste de la division : le numéro de l'avis est un multiple de 5 quand le reste vaut 0.
    // Règle de la table : réponse, date de réponse et administrateur sont soit tous remplis, soit tous vides.
    $numeroAvis = $n + 1;
    if ($numeroAvis % 5 != 0) {

        // Le ton de la réponse dépend de la note.
        if ($note >= 3) {
            $type = 'bonne';
        } elseif ($note == 2) {
            $type = 'moyenne';
        } else {
            $type = 'mauvaise';
        }

        // On choisit une réponse, puis on remplace {prenom} et {produit} par les vraies valeurs.
        $texteReponse = $faker->randomElement($reponses[$type]);
        $texteReponse = str_replace('{prenom}', $achat['prenom'], $texteReponse);
        $texteReponse = str_replace('{produit}', $achat['nom_produit'], $texteReponse);

        // La réponse arrive 1 à 4 jours après l'avis, sans jamais dépasser aujourd'hui.
        $nbJoursApresAvis = $faker->numberBetween(1, 4);
        $dateReponse = new DateTime($dateAvis->format('Y-m-d'));
        $dateReponse->modify("+$nbJoursApresAvis days");
        if ($dateReponse > $AUJOURDHUI) {
            $dateReponse = $AUJOURDHUI;
        }

        // L'administrateur qui répond alterne : le premier, le second, le premier...
        $ligne['reponse_admin'] = $texteReponse;
        $ligne['date_reponse']  = $dateReponse->format('Y-m-d');
        $ligne['id_admin']      = $idAdmin[$n % 2];
        $nbReponses++;
    }

    inserer($pdo, 'Avis', $ligne);
}

$pdo->commit();

// Si une erreur se produit dans le bloc « try », on arrive ici : rollBack annule tout ce qui a été inséré.
} catch (Throwable $e) {
    $pdo->rollBack();
    exit("Erreur, rien n'a été enregistré : " . $e->getMessage() . "\n");
}

//  Résumé : on compte ce qui est maintenant dans la base.

$nbAdmins = $pdo->query('SELECT COUNT(*) FROM Admin')->fetchColumn();
$nbAvis   = $pdo->query('SELECT COUNT(*) FROM Avis')->fetchColumn();
echo "Avis générés :\n";
echo "  administrateurs : $nbAdmins\n";
echo "  avis            : $nbAvis\n";
echo "  dont avec réponse : $nbReponses\n";
