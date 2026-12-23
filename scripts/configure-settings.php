<?php

/**
 * @file
 * Appends private-file and trusted-host settings after Drupal install.
 */

$settings_file = dirname(__DIR__) . '/web/sites/default/settings.php';
if (!is_file($settings_file)) {
  fwrite(STDERR, "settings.php is missing.\n");
  exit(1);
}

$contents = file_get_contents($settings_file);
$marker = '// rental-manager settings';
if (!str_contains($contents, $marker)) {
  $append = <<<'PHP'

// rental-manager settings
$settings['file_private_path'] = dirname(DRUPAL_ROOT) . '/private';
$settings['trusted_host_patterns'] = [
  '^localhost$',
  '^127\.0\.0\.1$',
  '^\d{1,3}(\.\d{1,3}){3}$',
  '^[a-z0-9.-]+$',
];

PHP;
  file_put_contents($settings_file, $contents . $append);
}

$private = dirname(__DIR__) . '/private/rental';
if (!is_dir($private) && !mkdir($private, 0775, TRUE) && !is_dir($private)) {
  fwrite(STDERR, "Unable to create private directory.\n");
  exit(1);
}

echo "Settings configured.\n";
