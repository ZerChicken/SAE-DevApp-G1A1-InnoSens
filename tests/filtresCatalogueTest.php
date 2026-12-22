<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests des filtres du catalogue qui travaillent sur une liste de produits (include/interactionBD.php)
 * US10 (prix), US11 (soldes) et US09 (recherche). Ces fonctions n'utilisent pas la base : on passe null pour $conn.
 */
class filtresCatalogueTest extends TestCase
{
    private array $produits;

    protected function setUp(): void
    {
        // Petit catalogue de test, avec les colonnes utilisées par les filtres
        $this->produits = [
            ['id_type_produit' => 1, 'nom_produit' => 'Eau de parfum Santal', 'description_generale' => 'Boisé, crémeux et enveloppant.', 'prix_min' => '39.90', 'solde_max' => '0'],
            ['id_type_produit' => 2, 'nom_produit' => 'Blush crème', 'description_generale' => 'Fini satiné, enrichi en beurre de karité.', 'prix_min' => '15.12', 'solde_max' => '20'],
            ['id_type_produit' => 3, 'nom_produit' => 'Eau de parfum Ambre doux', 'description_generale' => 'Chaud et réconfortant, aux accents résineux.', 'prix_min' => '39.90', 'solde_max' => '0'],
            ['id_type_produit' => 4, 'nom_produit' => 'Peigne en bois', 'description_generale' => 'Peigne à dents larges.', 'prix_min' => null, 'solde_max' => null],
        ];
    }

    /** Renvoie les identifiants des produits, pour comparer facilement */
    private function ids(array $produits): array
    {
        return array_column($produits, 'id_type_produit');
    }

    // ---------- Soldes (US11)

    public function testFiltreSoldesGardeSeulementLesProduitsSoldes(): void
    {
        $this->assertSame([2], $this->ids(BD_appliquer_filtre_soldes(null, $this->produits)));
    }

    public function testFiltreSoldesSurUneListeVide(): void
    {
        $this->assertSame([], BD_appliquer_filtre_soldes(null, []));
    }

    // ---------- Prix (US10)

    public function testFiltrePrixAvecMinimumEtMaximum(): void
    {
        $this->assertSame([2], $this->ids(BD_appliquer_filtre_prix(null, $this->produits, '10', '20')));
    }

    public function testFiltrePrixBornesComprises(): void
    {
        $this->assertSame([1, 3], $this->ids(BD_appliquer_filtre_prix(null, $this->produits, '39.90', '39.90')));
    }

    public function testFiltrePrixAvecSeulementUnMinimum(): void
    {
        $this->assertSame([1, 3], $this->ids(BD_appliquer_filtre_prix(null, $this->produits, '20', '')));
    }

    public function testFiltrePrixAvecSeulementUnMaximum(): void
    {
        $this->assertSame([2], $this->ids(BD_appliquer_filtre_prix(null, $this->produits, '', '20')));
    }

    public function testFiltrePrixIgnoreLesProduitsSansPrix(): void
    {
        $this->assertNotContains(4, $this->ids(BD_appliquer_filtre_prix(null, $this->produits, '', '')));
    }

    public function testFiltrePrixMinimumSuperieurAuMaximum(): void
    {
        $this->assertSame([], BD_appliquer_filtre_prix(null, $this->produits, '50', '10'));
    }

    // ---------- Recherche (US09)

    public function testRechercheSansTenirCompteDesMajuscules(): void
    {
        $this->assertSame([1], $this->ids(BD_appliquer_filtre_recherche(null, $this->produits, 'SANTAL')));
    }

    public function testRechercheIgnoreLesEspaces(): void
    {
        $this->assertSame([1], $this->ids(BD_appliquer_filtre_recherche(null, $this->produits, '  santal  ')));
    }

    public function testRechercheDansPlusieursNoms(): void
    {
        $this->assertSame([1, 3], $this->ids(BD_appliquer_filtre_recherche(null, $this->produits, 'eau de parfum')));
    }

    public function testRechercheVideRenvoieTousLesProduits(): void
    {
        $this->assertCount(4, BD_appliquer_filtre_recherche(null, $this->produits, '   '));
    }

    public function testRechercheSansResultat(): void
    {
        $this->assertSame([], BD_appliquer_filtre_recherche(null, $this->produits, 'xyz'));
    }

    public function testRechercheDansLaDescription(): void
    {
        // Le mot n'est que dans la description d'Ambre doux (voir le test RE-05 du cahier de recettes)
        $this->assertSame([3], $this->ids(BD_appliquer_filtre_recherche(null, $this->produits, 'résineux')));
    }
}
