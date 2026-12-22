<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests de include/cookies.php (US05 - bandeau de cookies)
 */
class cookiesTest extends TestCase
{
    protected function setUp(): void
    {
        // Chaque test part d'un navigateur sans cookie de consentement
        unset($_COOKIE['consentement_cookies']);
    }

    public function testSansCookieLeConsentementEstNull(): void
    {
        $this->assertNull(lireConsentement());
    }

    public function testCookieIllisibleEstIgnore(): void
    {
        $_COOKIE['consentement_cookies'] = 'pas du json';
        $this->assertNull(lireConsentement());
    }

    public function testLeChoixEnregistreEstRelu(): void
    {
        $_COOKIE['consentement_cookies'] = json_encode(['preferences' => 1, 'statistiques' => 0]);
        $this->assertSame(['preferences' => 1, 'statistiques' => 0], lireConsentement());
    }

    public function testAucuneCategorieAccepteeSansChoix(): void
    {
        $this->assertFalse(cookieAccepte('preferences'));
        $this->assertFalse(cookieAccepte('statistiques'));
    }

    public function testCategorieAccepteeOuRefusee(): void
    {
        $_COOKIE['consentement_cookies'] = json_encode(['preferences' => 1, 'statistiques' => 0]);
        $this->assertTrue(cookieAccepte('preferences'));
        $this->assertFalse(cookieAccepte('statistiques'));
    }

    public function testToutRefuse(): void
    {
        $_COOKIE['consentement_cookies'] = json_encode(['preferences' => 0, 'statistiques' => 0]);
        $this->assertFalse(cookieAccepte('preferences'));
    }

    public function testCategorieInconnueRefusee(): void
    {
        $_COOKIE['consentement_cookies'] = json_encode(['preferences' => 1, 'statistiques' => 1]);
        $this->assertFalse(cookieAccepte('publicite'));
    }
}
