<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests des fonctions de include/interactionBD.php qui interrogent la base (US08 et US11).
 * Une base SQLite en mémoire remplace MariaDB : elle est recréée avant chaque test avec quelques lignes,
 * ce qui rend les tests rapides et indépendants des données du site.
 */
class requetesCatalogueTest extends TestCase
{
    private PDO $conn;

    protected function setUp(): void
    {
        $this->conn = new PDO('sqlite::memory:');
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->conn->exec("
            CREATE TABLE Regroupement (id_regroupement INTEGER PRIMARY KEY, nom_regroupement TEXT);
            CREATE TABLE Produit_Regroupement (id_type_produit INTEGER, id_regroupement INTEGER);
            CREATE TABLE Categorie (id_categorie INTEGER PRIMARY KEY, nom_categorie TEXT, id_categorie_parent INTEGER);

            INSERT INTO Regroupement VALUES (1, 'Nouveautés'), (2, 'Soldes');
            INSERT INTO Produit_Regroupement VALUES (1, 1), (2, 2), (3, 1);

            INSERT INTO Categorie VALUES (13, 'Parfums', NULL), (14, 'Parfums mixtes', 13),
                                         (16, 'Boisés et ambrés', 14), (1, 'Maquillage', NULL);
        ");
    }

    private function produits(array $ids): array
    {
        return array_map(fn($id) => ['id_type_produit' => $id], $ids);
    }

    // ---------- Nouveautés (US11)

    public function testFiltreNouveautes(): void
    {
        $res = BD_appliquer_filtre_nouveautes($this->conn, $this->produits([1, 2, 3, 4]));
        $this->assertSame([1, 3], array_column($res, 'id_type_produit'));
    }

    public function testFiltreNouveautesGardeLaCategorieOuverte(): void
    {
        // Le filtre s'applique à la liste reçue : un produit nouveau absent de la liste n'est pas ajouté
        $res = BD_appliquer_filtre_nouveautes($this->conn, $this->produits([2, 3]));
        $this->assertSame([3], array_column($res, 'id_type_produit'));
    }

    // ---------- Catégories et fil d'Ariane (US08)

    public function testFilArianeDeLaRacineALaCategorie(): void
    {
        $chemin = array_column(BD_fil_ariane($this->conn, 16), 'nom_categorie');
        $this->assertSame(['Parfums', 'Parfums mixtes', 'Boisés et ambrés'], $chemin);
    }

    public function testFilArianeCategorieInconnue(): void
    {
        $this->assertSame([], BD_fil_ariane($this->conn, 999));
    }

    public function testArbreDesCategories(): void
    {
        $categories = $this->conn->query('SELECT * FROM Categorie ORDER BY nom_categorie')->fetchAll(PDO::FETCH_ASSOC);
        $arbre = construire_arbre_categories($categories, null, 1);

        $this->assertSame(['Maquillage', 'Parfums'], array_column($arbre, 'nom_categorie'));
        $this->assertSame('Parfums mixtes', $arbre[1]['enfants'][0]['nom_categorie']);
        $this->assertSame('Boisés et ambrés', $arbre[1]['enfants'][0]['enfants'][0]['nom_categorie']);
    }

    public function testArbreLimiteA4Niveaux(): void
    {
        // 5 niveaux en base : le 5e n'est pas affiché dans le menu
        $categories = [];
        for ($i = 1; $i <= 5; $i++) {
            $categories[] = ['id_categorie' => $i, 'nom_categorie' => 'Niveau ' . $i, 'id_categorie_parent' => $i == 1 ? null : $i - 1];
        }
        $arbre = construire_arbre_categories($categories, null, 1);
        $niveau4 = $arbre[0]['enfants'][0]['enfants'][0]['enfants'][0];

        $this->assertSame('Niveau 4', $niveau4['nom_categorie']);
        $this->assertSame([], $niveau4['enfants']);
    }
}
