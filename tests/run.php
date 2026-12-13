<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';
require __DIR__ . '/bootstrap.php';

$filtre = $argv[1] ?? '';
foreach (glob(__DIR__ . '/*Test.php') as $file) {
    if ($filtre !== '' && stripos($file, $filtre) === false) {
        continue;
    }
    echo "\n" . basename($file) . "\n";
    require $file;
}
exit(summary());
