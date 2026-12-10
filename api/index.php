<?php

declare(strict_types=1);

// Siapkan direktori writable di /tmp untuk lingkungan stateless Vercel
$tmpDirs = [
    '/tmp/bootstrap/cache',
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
];

foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

require __DIR__ . '/../public/index.php';