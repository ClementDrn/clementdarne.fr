<?php
// Uncomment for debugging
// ini_set('display_errors', '1');
// ini_set('display_startup_errors', '1');
// error_reporting(E_ALL);

require_once __DIR__.'/../../src/profile.php';
require_once __DIR__.'/../../src/home.php';
$lang = loadLanguage('fr');
$jobTitle = $lang['sections']['home']['subtitle'];
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Clément Darne, ingénieur R&D en informatique spécialisé dans les accélérateurs matériels d'IA. Découvrez mes projets, mes travaux de recherche et mon parcours.">
    <meta name="author" content="Clément Darne">
    <title>Clément Darne – <?= htmlspecialchars($jobTitle) ?></title>
    <script type="application/ld+json"><?= profileJsonLd('fr', $jobTitle) ?></script>

    <link rel="canonical" href="https://clementdarne.dev/fr/">
    <link rel="alternate" hreflang="fr" href="https://clementdarne.dev/fr/"/>
    <link rel="alternate" hreflang="en" href="https://clementdarne.dev/en/"/>
    <link rel="alternate" hreflang="x-default" href="https://clementdarne.dev/en/"/>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="/assets/css/core.css" rel="stylesheet">
    <link href="/assets/css/home.css" rel="stylesheet">
  </head>

  <?php displayBody('fr', $lang); ?>
    
  <script type="text/javascript" src="/assets/js/home.js"></script>
</html>
