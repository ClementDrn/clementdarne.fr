<?php

use RenanBr\BibTexParser\Exception\ExceptionInterface;
use RenanBr\BibTexParser\Listener;
use RenanBr\BibTexParser\Parser;
use RenanBr\BibTexParser\Processor\NamesProcessor;
use RenanBr\BibTexParser\Processor\TagNameCaseProcessor;

require_once __DIR__.'/../vendor/autoload.php';

function publicationText(string $value): string {
  // Common BibTeX accent commands, e.g. {\'e}, \'{e}, and \c{c}.
  $accents = ["'" => 'acute', '`' => 'grave', '"' => 'uml', '^' => 'circ', '~' => 'tilde', 'c' => 'cedil'];
  $accentPattern = <<<'REGEX'
/\\(['`"^~]|c(?![a-zA-Z]))\s*\{?([a-zA-Z])\}?/
REGEX;
  $value = preg_replace_callback($accentPattern, static function ($match) use ($accents) {
    $entity = '&'.$match[2].$accents[$match[1]].';';
    $letter = html_entity_decode($entity, ENT_HTML5, 'UTF-8');
    return $letter === $entity ? $match[0] : $letter;
  }, $value);
  $value = strtr($value, ['\\&' => '&', '\\%' => '%', '\\_' => '_', '{' => '', '}' => '']);
  return trim(preg_replace('/\s+/u', ' ', $value));
}

function publicationAuthors(array $authors): string {
  $names = [];
  foreach ($authors as $author) {
    $first = publicationText($author['first']);
    $initials = preg_replace('/(\p{L})[\p{L}\p{M}]*\.?/u', '$1.', $first);
    $name = trim($initials.' '.publicationText(trim($author['von'].' '.$author['last'])));
    if ($author['jr'] !== '') {
      $name .= ', '.publicationText($author['jr']);
    }
    $name = htmlspecialchars($name);
    $isOwner = $author['von'] === '' && $author['jr'] === ''
        && strcasecmp(publicationText($author['last']), 'Darne') === 0
        && preg_match('/^(?:Cl[ée]ment(?: |$)|C\. ?G\. ?D\.$)/iu', $first);
    $names[] = $isOwner ? '<strong>'.$name.'</strong>' : $name;
  }
  if (count($names) < 3) {
    return implode(' and ', $names);
  }
  $last = array_pop($names);
  return implode(', ', $names).', and '.$last;
}

function publicationCitation(array $entry): string {
  $type = strtolower($entry['_type']);
  $venues = ['article' => 'journal', 'inproceedings' => 'booktitle', 'conference' => 'booktitle'];
  $key = $entry['citation-key'] ?? '(unnamed)';
  if (!isset($venues[$type]) || trim($entry['title'] ?? '') === '') {
    throw new UnexpectedValueException("Check publications.bib entry '$key': expected a titled article or conference paper.");
  }

  $title = htmlspecialchars(publicationText($entry['title']));
  $url = trim($entry['url'] ?? '');
  $doi = trim($entry['doi'] ?? '');
  if ($doi !== '') {
    $doi = preg_replace('~^(?:https?://(?:dx\.)?doi\.org/|doi:\s*)~i', '', $doi);
    $url = 'https://doi.org/'.$doi;
  }
  if (preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL)) {
    $title = '<a href="'.htmlspecialchars($url).'">'.$title.'</a>';
  }

  $details = [];
  $venue = publicationText($entry[$venues[$type]] ?? '');
  $shortVenue = $type === 'article' ? '' : publicationText($entry['venueacronym'] ?? '');
  $venueLabel = implode(' — ', array_unique(array_filter([$shortVenue, $venue], 'strlen')));
  if ($venueLabel !== '') {
    $details[] = '<em>'.htmlspecialchars($venueLabel).'</em>';
  }
  foreach (['volume' => 'vol.', 'number' => 'no.'] as $field => $label) {
    if (isset($entry[$field]) && $entry[$field] !== '') {
      $details[] = $label.' '.htmlspecialchars(publicationText($entry[$field]));
    }
  }
  $pages = publicationText($entry['pages'] ?? '');
  if (!empty($entry['eid'])) {
    $details[] = 'art. '.htmlspecialchars(publicationText($entry['eid']));
  } elseif ($pages !== '') {
    $pages = preg_replace('/\s*[-–—]+\s*/u', '–', $pages);
    $prefix = preg_match('/[,;–]/u', $pages) ? 'pp. ' : 'p. ';
    $details[] = $prefix.htmlspecialchars($pages);
  }
  $date = $entry['date'] ?? trim(($entry['month'] ?? '').' '.($entry['year'] ?? ''));
  if ($date !== '') {
    $details[] = htmlspecialchars(publicationText($date));
  }

  $lines = ['<h3>'.$title.'</h3>'];
  $authors = publicationAuthors($entry['author'] ?? []);
  if ($authors !== '') {
    $lines[] = '<p class="publication-authors">'.$authors.'</p>';
  }
  if ($details) {
    $lines[] = '<p class="publication-details">'.implode(', ', $details).'</p>';
  }
  return implode("\n", $lines);
}

function publicationList(string $path): string {
  $listener = new Listener();
  $listener->addProcessor(new TagNameCaseProcessor(CASE_LOWER));
  $listener->addProcessor(new NamesProcessor());
  $parser = new Parser();
  $parser->addListener($listener);
  try {
    $parser->parseString(file_get_contents($path));
    $entries = $listener->export();
  } catch (ExceptionInterface $error) {
    throw new RuntimeException(basename($path).': '.$error->getMessage(), 0, $error);
  }

  $items = [];
  foreach ($entries as $entry) {
    if (in_array(strtolower($entry['_type']), ['string', 'preamble', 'comment'], true)) {
      continue;
    }
    $class = strtolower($entry['_type']) === 'article' ? 'publication-journal' : 'publication-conference';
    $items[] = '<li class="'.$class.'">'.publicationCitation($entry).'</li>';
  }
  return "<ol>\n".implode("\n", $items)."\n</ol>";
}
