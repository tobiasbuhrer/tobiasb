<?php
$config_directories['sync'] = '/var/www/tobiasb/config/sync';
$settings["config_sync_directory"] = '/var/www/tobiasb/config/sync';
$databases['default']['default'] = array (
    'database' => 'tobiasb',
    'username' => 'root',
    'password' => 'NUmbers3.14',
    'prefix' => '',
    'host' => 'localhost',
    'port' => '',
    'namespace' => 'Drupal\\Core\\Database\\Driver\\mysql',
    'driver' => 'mysql',
    'init_commands' => [
      'isolation_level' => 'SET SESSION tx_isolation=\'READ-COMMITTED\'',
    ],
);
$settings['file_private_path'] = '/var/www/tobiasb/private';
$settings['hash_salt'] = '_N_TakMvsrp5dWdUfIfprMWe_yJqOq1e2YrjIx8JHu_cAgWBc329Sd2cgWEAihN8wF9FYbwb_A';
$settings['state_cache'] = TRUE;
$settings['trusted_host_patterns'] = [
  '^localhost$',
  '^tobiasb$',
  '127\.0\.0\.1',
  // Or use preg_quote() to escape the dots and other characters.
  preg_quote('127.0.0.1'),
];
$settings['enable_html5_validation'] = FALSE;
$settings['container_yamls'][] = DRUPAL_ROOT . '/web/sites/default/services.yml';
