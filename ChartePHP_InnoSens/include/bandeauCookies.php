<?php
    require_once(__DIR__ . '/cookies.php');
    $choixCookies = lireConsentement();

    // Le bandeau s'affiche à la première visite, ou quand le visiteur clique sur "Gérer mes cookies"
    if ($choixCookies === null || isset($_GET['gererCookies'])) {
        // Page sur laquelle revenir après le choix (sans le paramètre gererCookies)
        $retour = preg_replace('#[?&]gererCookies=1#', '', $_SERVER['REQUEST_URI']);
?>
<div class="position-fixed bottom-0 start-0 end-0 bg-white border-top shadow p-3" style="z-index: 1050;">
    <div class="container">
        <form method="post" action="<?php echo $racineSite; ?>traitCookies.php">
            <input type="hidden" name="retour" value="<?php echo htmlentities($retour); ?>">
            <p class="mb-2">
                InnoSens utilise des cookies. Les cookies essentiels sont nécessaires au fonctionnement du site (connexion, panier).
                Avec votre accord, nous utilisons aussi des cookies de préférences et de statistiques.
            </p>
            <div class="collapse mb-2" id="choixCookies">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="cookiesEssentiels" checked disabled>
                    <label class="form-check-label" for="cookiesEssentiels">Cookies essentiels (toujours actifs)</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="preferences" id="cookiesPreferences" value="1"
                           <?php if (!empty($choixCookies['preferences'])) { echo 'checked'; } ?>>
                    <label class="form-check-label" for="cookiesPreferences">Préférences (se souvenir de mon e-mail à la connexion)</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="statistiques" id="cookiesStatistiques" value="1"
                           <?php if (!empty($choixCookies['statistiques'])) { echo 'checked'; } ?>>
                    <label class="form-check-label" for="cookiesStatistiques">Statistiques (mesure de l'audience du site)</label>
                </div>
                <button type="submit" name="choix" value="personnaliser" class="btn btn-outline-primary btn-sm rounded-0 mt-2">Enregistrer mes choix</button>
            </div>
            <button type="submit" name="choix" value="accepter" class="btn btn-primary btn-sm rounded-0">Accepter</button>
            <button type="submit" name="choix" value="refuser" class="btn btn-outline-secondary btn-sm rounded-0">Refuser</button>
            <button type="button" class="btn btn-link btn-sm" data-bs-toggle="collapse" data-bs-target="#choixCookies">Personnaliser</button>
        </form>
    </div>
</div>
<?php
    }
?>
