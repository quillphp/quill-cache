<?php

declare(strict_types=1);

$loader = require __DIR__ . '/../../../quill/vendor/autoload.php';

// Register the Cache and Container namespaces
$loader->addPsr4('Quill\\Cache\\', __DIR__ . '/../src/');
$loader->addPsr4('Quill\\Cache\\Tests\\', __DIR__ . '/tests/');
$loader->addPsr4('Quill\\Container\\', __DIR__ . '/../../quill-container/src/');

return $loader;
