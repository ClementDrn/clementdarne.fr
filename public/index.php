<?php
// Inform browser that content depends on the Accept-Language header
header('Vary: Accept-Language');

// Check if the browser language is French
$lang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', 0, 2);
if ($lang === 'fr') {
    header("Location: /fr/", true, 302);    // 302 means temporary redirect
    exit;
}

// Default redirection to English version
header("Location: /en/", true, 302);
exit;
?>
