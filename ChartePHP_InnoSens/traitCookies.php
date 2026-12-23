<?php
    require_once(__DIR__ . '/include/cookies.php');

    $choix = isset($_POST['choix']) ? $_POST['choix'] : '';

    if ($choix === 'accepter') {
        $consentement = ['preferences' => 1, 'statistiques' => 1];
    } elseif ($choix === 'personnaliser') {
        $consentement = [
            'preferences'  => isset($_POST['preferences']) ? 1 : 0,
            'statistiques' => isset($_POST['statistiques']) ? 1 : 0
        ];
    } else {
        // "Refuser" : uniquement les cookies essentiels
        $consentement = ['preferences' => 0, 'statistiques' => 0];
    }

    // Cookie essentiel qui mémorise le choix pendant 6 mois maximum
    setcookie('consentement_cookies', json_encode($consentement), time() + DUREE_CONSENTEMENT, '/');

    // Préférences refusées : on supprime le cookie "se souvenir de mon e-mail" s'il existe
    if (empty($consentement['preferences'])) {
        setcookie('email', '', time() - 3600);
    }

    // Retour sur la page d'origine : uniquement un chemin interne au site
    $retour = isset($_POST['retour']) ? $_POST['retour'] : '/';
    if (substr($retour, 0, 1) !== '/' || substr($retour, 0, 2) === '//') {
        $retour = '/';
    }
    header('Location: ' . $retour);
    exit();
?>
