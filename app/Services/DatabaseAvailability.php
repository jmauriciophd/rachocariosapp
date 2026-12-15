<?php

namespace App\Services;

use PDOException;

final class DatabaseAvailability
{
    public static function connectionFailed(PDOException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = (string) ($exception->errorInfo[1] ?? '');

        return in_array($sqlState, ['08000', '08001', '08003', '08006', '08S01'], true)
            || ($sqlState === 'HY000' && in_array($driverCode, [
                '1053', // MySQL/MariaDB is shutting down.
                '2002', '2003', // Could not establish the database connection.
                '2006', '2013', // Established database connection was lost.
            ], true));
    }
}
