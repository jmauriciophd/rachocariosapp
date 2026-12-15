<?php

$native = static function (string $name): string {
    if (PHP_OS_FAMILY !== 'Windows') {
        return $name;
    }
    // PHP_BINARY can point to php.exe at the CLI, or to Apache's httpd.exe.
    foreach ([dirname(PHP_BINARY, 2), dirname(PHP_BINARY, 3)] as $base) {
        $candidate = $base.'/mysql/bin/'.$name.'.exe';
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    return $name.'.exe';
};

return [
    'root' => env('RANCHO_BACKUP_ROOT', storage_path('app/private/backups')),
    'web_root' => env('RANCHO_BACKUP_WEB_ROOT'),
    'dump_binary' => env('RANCHO_BACKUP_DUMP_BINARY', $native('mysqldump')),
    'client_binary' => env('RANCHO_BACKUP_CLIENT_BINARY', $native('mysql')),
    'timeout' => (int) env('RANCHO_BACKUP_TIMEOUT', 900),
    'restore_database' => env('RANCHO_BACKUP_RESTORE_DATABASE'),
    'restore_username' => env('RANCHO_BACKUP_RESTORE_USERNAME'),
    'restore_password' => env('RANCHO_BACKUP_RESTORE_PASSWORD'),
];
