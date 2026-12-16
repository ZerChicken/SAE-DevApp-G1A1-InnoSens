<?php
    // Gestion du consentement aux cookies (US05)
    // Le cookie "consentement_cookies" est un cookie essentiel : il mémorise le choix du visiteur.
    define('DUREE_CONSENTEMENT', 183 * 24 * 3600);  // environ 6 mois

    // Renvoie le choix enregistré (tableau) ou null si le visiteur n'a pas encore choisi
    function lireConsentement() {
        if (!isset($_COOKIE['consentement_cookies'])) {
            return null;
        }
        $choix = json_decode($_COOKIE['consentement_cookies'], true);
        if (!is_array($choix)) {
            return null;
        }
        return $choix;
    }

    // Renvoie true si la catégorie ("preferences" ou "statistiques") a été acceptée
    function cookieAccepte($categorie) {
        $choix = lireConsentement();
        return $choix !== null && !empty($choix[$categorie]);
    }
?>
