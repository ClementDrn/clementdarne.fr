<!doctype html>
<html lang="<?= $langStr ?>">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= htmlspecialchars($lang['sections']['home']['description']) ?>">
    <meta name="author" content="Clément Darne">
    <title>Clément Darne – <?= htmlspecialchars($jobTitle) ?></title>
    <script type="application/ld+json"><?= profileJsonLd($langStr, $jobTitle) ?></script>

    <link rel="canonical" href="https://clementdarne.dev/<?= $langStr ?>/">
    <link rel="alternate" hreflang="fr" href="https://clementdarne.dev/fr/"/>
    <link rel="alternate" hreflang="en" href="https://clementdarne.dev/en/"/>
    <link rel="alternate" hreflang="x-default" href="https://clementdarne.dev/en/"/>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="/assets/css/core.css" rel="stylesheet">
    <link href="/assets/css/home.css" rel="stylesheet">
  </head>

  <?php displayBody($langStr, $lang); ?>

  <script type="text/javascript" src="/assets/js/home.js"></script>
</html>
