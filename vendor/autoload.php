<?php

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'BaconQrCode\\' => __DIR__ . '/bacon/bacon-qr-code/src/',
        'DASPRiD\\Enum\\' => __DIR__ . '/dasprid/enum/src/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            continue;
        }

        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (is_file($file)) {
            require_once $file;
        }
    }
});
