<?php

const POPULATION_REFRESH_INTERVAL = 86400;

function getWorldPopulationString(): string {
  return cachedWorldPopulation(__DIR__.'/../var/population', 'fetchWorldPopulation', 'time');
}

function fetchWorldPopulation(): ?int {
  require_once __DIR__.'/base.php';
  loadEnv();
  $key = $_ENV['RAPIDAPI_KEY'] ?? '';
  if ($key === '' || !function_exists('curl_init')) {
    return null;
  }

  $curl = curl_init('https://get-population.p.rapidapi.com/population');
  if ($curl === false) {
    return null;
  }
  curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_TIMEOUT => 5,
    CURLOPT_HTTPHEADER => [
      'x-rapidapi-host: get-population.p.rapidapi.com',
      'x-rapidapi-key: '.$key,
    ],
  ]);
  $response = curl_exec($curl);
  $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
  if ($response === false || $status < 200 || $status >= 300) {
    return null;
  }

  $data = json_decode($response, true);
  $count = $data['count'] ?? $data['readable_format'] ?? null;
  if (is_string($count) && preg_match('/^\d{1,3}(?:,\d{3})+$/D', $count)) {
    $count = str_replace(',', '', $count);
  }
  if (!is_int($count) && !is_string($count)) {
    return null;
  }
  $count = filter_var($count, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
  return $count === false ? null : $count;
}

function cachedWorldPopulation(string $directory, callable $fetch, callable $clock): string {
  $path = $directory.'/cache.json';
  $state = readPopulationCache($path);
  $now = $clock();
  if (isset($state['lastAttempt']) && $now - $state['lastAttempt'] < POPULATION_REFRESH_INTERVAL) {
    return formatPopulationEstimate($state, $now);
  }

  if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
    return formatPopulationEstimate($state, $now);
  }
  // The lock file stays in place while the JSON file is atomically replaced.
  $lock = @fopen($directory.'/refresh.lock', 'c');
  if ($lock === false) {
    return formatPopulationEstimate($state, $now);
  }
  try {
    if (!flock($lock, LOCK_EX | LOCK_NB)) {
      return formatPopulationEstimate($state, $now);
    }
    $state = readPopulationCache($path);
    $now = $clock();
    if (isset($state['lastAttempt']) && $now - $state['lastAttempt'] < POPULATION_REFRESH_INTERVAL) {
      return formatPopulationEstimate($state, $now);
    }
    $state['lastAttempt'] = $now;
    if (!writePopulationCache($path, $state)) {
      return formatPopulationEstimate($state, $now);
    }

    $count = $fetch();
    $now = $clock();
    if ($count !== null) {
      // January 2025 US Census Bureau projection: 4.2 births minus 2.0 deaths per second.
      $rate = $state['rate'] ?? 2.2;
      if (isset($state['observedAt']) && $now > $state['observedAt']) {
        $rate = ($count - $state['count']) / ($now - $state['observedAt']);
      }
      $state['count'] = $count;
      $state['observedAt'] = $now;
      $state['rate'] = $rate;
      writePopulationCache($path, $state);
    }
    return formatPopulationEstimate($state, $now);
  } finally {
    fclose($lock);
  }
}

function readPopulationCache(string $path): array {
  $contents = @file_get_contents($path);
  $state = $contents === false ? null : json_decode($contents, true);
  if (!is_int($state['lastAttempt'] ?? null)) {
    return [];
  }
  if (!is_int($state['count'] ?? null) || !is_int($state['observedAt'] ?? null)
      || !is_numeric($state['rate'] ?? null)) {
    return ['lastAttempt' => $state['lastAttempt']];
  }
  return $state;
}

function writePopulationCache(string $path, array $state): bool {
  $json = json_encode($state);
  // Only the lock holder writes this temporary file.
  return @file_put_contents($path.'.tmp', $json) === strlen($json)
    && @rename($path.'.tmp', $path);
}

function formatPopulationEstimate(array $state, int $now): string {
  if (!isset($state['count'])) {
    return '';
  }
  $elapsed = max(0, $now - $state['observedAt']);
  return number_format($state['count'] + $elapsed * $state['rate'], 0, '.', ',');
}
