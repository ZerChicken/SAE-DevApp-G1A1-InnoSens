<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests des fonctions d'include/interactionBD.php qui lisent le catalogue (US08, US10, US16, US22).
 * La base MariaDB est remplacée par une base SQLite en mémoire avec quelques lignes.
 */
class RequeteTypee extends PDOStatement
{
    // SQLite reçoit les paramètres comme du texte et les compare mal aux nombres (MariaDB, lui, convertit).
    // On les lie donc comme des entiers quand la valeur est un nombre entier.
    public function execute(?array $params = null): bool
    {
        foreach ($params ?? [] as $i => $valeur) {
            $entier = is_numeric($valeur) && (int) $valeur == $valeur;
            $this->bindValue($i + 1, $entier ? (int) $valeur : $valeur, $entier ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        return parent::execute();
    }
}

class baseCatalogueTest extends TestCase
{
    private PDO $conn;

    protected function setUp(): void
    {
        $this->conn = new PDO('sqlite::memory:');
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->conn->setAttribute(PDO::ATTR_STATEMENT_CLASS, [RequeteTypee::class]);
        // Fonctions MariaDB utilisées par le site et absentes (ou pas toujours présentes) dans SQLite
        $this->conn->sqliteCreateFunction('IF', fn($condition, $oui, $non) => $condition ? $oui : $non, 3);
        $this->conn->sqliteCreateFunction('FLOOR', fn($n) => $n === null ? null : (int) floor($n), 1);

        $this->conn->exec("
            CREATE TABLE Categorie (id_categorie INTEGER PRIMARY KEY, nom_categorie TEXT, id_categorie_parent INTEGER);
            CREATE TABLE Type_Produit (id_type_produit INTEGER PRIMARY KEY, nom_produit TEXT, description_generale TEXT, vendable_seul INTEGER, actif INTEGER);
            CREATE TABLE Categorie_Produit (id_categorie INTEGER, id_type_produit INTEGER);
            CREATE TABLE Variante_Produit (id_article INTEGER PRIMARY KEY, id_type_produit INTEGER, prix_initial REAL, pourcentage_solde REAL, quantite INTEGER);
            CREATE TABLE Photos (id_variante INTEGER, id_lot INTEGER, chemin_photo TEXT, alt_photo TEXT, photo_principale INTEGER);
            CREATE TABLE Avis (id_type_produit INTEGER, note INTEGER, masque INTEGER);
            CREATE TABLE Lot_Produits (id_article INTEGER PRIMARY KEY, nom_lot TEXT, description TEXT, prix_vente REAL, prix_solde REAL);
            CREATE TABLE Composition_Lot (id_lot INTEGER, id_variante INTEGER, quantite INTEGER);
            CREATE TABLE Personnalisation (id_article INTEGER PRIMARY KEY, statut_validation TEXT);

            INSERT INTO Categorie VALUES (1, 'Parfums', NULL), (2, 'Parfums mixtes', 1), (3, 'Maquillage', NULL);
            INSERT INTO Type_Produit VALUES (1, 'Santal', 'Boisé', 1, 1), (2, 'Ambre', 'Chaud', 1, 1), (3, 'Blush', 'Satiné', 1, 1), (4, 'Flacon vide', 'Composant', 0, 1);
            INSERT INTO Categorie_Produit VALUES (2, 1), (1, 2), (3, 3), (2, 4);
            INSERT INTO Variante_Produit VALUES (10, 1, 40.0, 0, 7), (11, 1, 30.0, 50, 3), (20, 2, 25.0, 0, 0), (30, 3, 18.0, 0, 5), (40, 4, 2.0, 0, 9);
            INSERT INTO Photos VALUES (10, NULL, 'images/santal.png', 'Santal', 1), (NULL, 100, 'images/coffret.png', 'Coffret', 1);
            INSERT INTO Avis VALUES (1, 4, 0), (1, 3, 0), (2, 1, 0), (2, 4, 1);
            INSERT INTO Lot_Produits VALUES (100, 'Coffret bois', 'Deux parfums', 60.0, 45.0), (101, 'Duo teint', 'Sans solde', 30.0, NULL);
            INSERT INTO Composition_Lot VALUES (100, 10, 2), (100, 30, 1), (101, 20, 1);
        ");
    }

    private function ids(array $produits): array
    {
        return array_column($produits, 'id_type_produit');
    }

    // ---------- Liste des produits (US08)

    public function testTousLesProduitsVendables(): void
    {
        // Triés par nom ; le composant non vendable seul est absent
        $this->assertSame([2, 3, 1], array_map('intval', $this->ids(BD_tous_les_produits($this->conn))));
    }

    public function testPrixMinimumEtSoldeDUnProduit(): void
    {
        $santal = BD_tous_les_produits($this->conn)[2];
        $this->assertEquals(15.0, $santal['prix_min']);
        $this->assertEquals(50, $santal['solde_max']);
        $this->assertSame('images/santal.png', $santal['chemin_photo']);
    }

    public function testProduitsDUneCategorieAvecSesSousCategories(): void
    {
        $this->assertSame([2, 1], array_map('intval', $this->ids(BD_produits_par_categorie($this->conn, 1))));
        $this->assertSame([1], array_map('intval', $this->ids(BD_produits_par_categorie($this->conn, 2))));
    }

    public function testCategorieInconnueSansProduit(): void
    {
        $this->assertSame([], BD_produits_par_categorie($this->conn, 999));
    }

    // ---------- Catégories

    public function testNomDUneCategorie(): void
    {
        $this->assertSame('Parfums mixtes', BD_trouver_nom_categorie($this->conn, 2));
    }

    public function testArbreLuDepuisLaBase(): void
    {
        $arbre = BD_trouver_arbre_categories($this->conn);
        $this->assertSame(['Maquillage', 'Parfums'], array_column($arbre, 'nom_categorie'));
        $this->assertSame('Parfums mixtes', $arbre[1]['enfants'][0]['nom_categorie']);
    }

    // ---------- Note moyenne (US10)

    public function testFiltreNoteSansCompterLesAvisMasques(): void
    {
        // Santal : moyenne 3,5 ; Ambre : moyenne 1 (l'avis à 4 est masqué)
        $produits = BD_tous_les_produits($this->conn);
        $this->assertSame([1], array_map('intval', $this->ids(BD_appliquer_filtre_note($this->conn, $produits, 2))));
    }

    public function testFiltreNoteExclutLesProduitsSansAvis(): void
    {
        $produits = BD_tous_les_produits($this->conn);
        $this->assertSame([2, 1], array_map('intval', $this->ids(BD_appliquer_filtre_note($this->conn, $produits))));
    }

    // ---------- Lots (US16)

    public function testListeDesLotsAvecPrixEtSolde(): void
    {
        $lots = BD_appliquer_filtre_lots($this->conn, []);
        $this->assertSame(['Coffret bois', 'Duo teint'], array_column($lots, 'nom_produit'));
        $this->assertEquals(45.0, $lots[0]['prix_min']);
        $this->assertEquals(25, $lots[0]['solde_max']);
        $this->assertEquals(30.0, $lots[1]['prix_min']);
        $this->assertEquals(0, $lots[1]['solde_max']);
    }

    // ---------- Stock (US22)

    public function testStockDUneVariante(): void
    {
        $this->assertSame(7, BD_stock_article($this->conn, 10));
        $this->assertSame(0, BD_stock_article($this->conn, 20));
    }

    public function testStockDUnLotLimiteParSonComposant(): void
    {
        // 7 Santal pour 2 par lot = 3 lots ; 5 Blush pour 1 par lot = 5 lots
        $this->assertSame(3, BD_stock_article($this->conn, 100));
    }

    public function testStockDUnArticleInconnu(): void
    {
        $this->assertFalse(BD_stock_article($this->conn, 999));
    }
}
