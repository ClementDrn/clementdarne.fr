<?php

require_once __DIR__.'/../src/api.php';

function expectSame($expected, $actual): void {
  if ($actual !== $expected) {
    throw new RuntimeException('Expected '.var_export($expected, true).', got '.var_export($actual, true));
  }
}

$directory = sys_get_temp_dir().'/population-test-'.bin2hex(random_bytes(8));
$now = 1700000000;
$clock = static function () use (&$now) { return $now; };
$calls = 0;
$nextCount = null;
$fetch = static function () use (&$calls, &$nextCount) {
  ++$calls;
  return $nextCount;
};
$read = static function () use ($directory, $fetch, $clock) {
  return cachedWorldPopulation($directory, $fetch, $clock);
};

try {
  // An unsuccessful first attempt leaves the page free to use its localized fallback.
  expectSame('', $read());
  $now += 86399;
  expectSame('', $read());
  expectSame(1, $calls);

  ++$now;
  $nextCount = 8000000000;
  expectSame('8,000,000,000', $read());
  $now += 60;
  expectSame('8,000,000,132', $read());
  expectSame(2, $calls);

  // Another worker is refreshing at the boundary. Readers can use the old estimate.
  $now += 86400 - 60;
  $lock = fopen($directory.'/refresh.lock', 'c');
  flock($lock, LOCK_EX);
  expectSame('8,000,190,080', $read());
  expectSame(2, $calls);
  fclose($lock);

  $nextCount = null;
  expectSame('8,000,190,080', $read());
  $now += 86399;
  expectSame('8,000,380,158', $read());
  expectSame(3, $calls);

  // Two days between observations, with net growth of one person per second.
  ++$now;
  $nextCount = 8000172800;
  expectSame('8,000,172,800', $read());
  $now += 60;
  expectSame('8,000,172,860', $read());
  expectSame(4, $calls);

  // Failure to reserve the attempt must prevent the outbound request.
  $now += 86400;
  mkdir($directory.'/cache.json.tmp');
  expectSame('8,000,259,260', $read());
  expectSame(4, $calls);
  rmdir($directory.'/cache.json.tmp');
} finally {
  foreach (glob($directory.'/*') as $entry) {
    is_dir($entry) ? rmdir($entry) : unlink($entry);
  }
  rmdir($directory);
}

echo "Population cache checks passed.\n";
