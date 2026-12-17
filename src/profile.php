<?php

function profileJsonLd(string $language, string $jobTitle): string {
  $data = json_decode(file_get_contents(__DIR__.'/../data/profile.json'), true, 512, JSON_THROW_ON_ERROR);
  $person = $data['person'];
  $person['jobTitle'] = $jobTitle;
  $person['knowsAbout'] = $person['knowsAbout'][$language];

  $profile = [
    '@context' => 'https://schema.org',
    '@type' => 'ProfilePage',
    'url' => "{$data['site']}/$language/",
    'inLanguage' => $language,
    'mainEntity' => $person,
  ];

  return json_encode($profile, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
}
