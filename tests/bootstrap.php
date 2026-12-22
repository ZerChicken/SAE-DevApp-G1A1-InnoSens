<?php
// Chargé une fois avant les tests : inclut les fichiers de fonctions du site.
// Seuls les fichiers qui ne contiennent que des fonctions peuvent être inclus ici
// (une page qui affiche du HTML ou fait une redirection ne peut pas être testée directement).

define('RACINE_SITE', __DIR__ . '/../ChartePHP_InnoSens');

require_once RACINE_SITE . '/include/cookies.php';
require_once RACINE_SITE . '/include/interactionBD.php';
