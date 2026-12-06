<?php

use App\Services\DatabaseAvailability;

require __DIR__.'/../app/Services/DatabaseAvailability.php';

$cases = [
    ['HY000', 1053, true, 'shutdown'],
    ['HY000', 2002, true, 'cannot connect'],
    ['HY000', 2003, true, 'connection refused'],
    ['HY000', 2006, true, 'server went away'],
    ['HY000', 2013, true, 'connection lost'],
    ['08006', null, true, 'connection failure SQLSTATE'],
    ['08S01', null, true, 'communication failure SQLSTATE'],
    ['HY000', 1045, false, 'bad database credentials'],
    ['HY000', 1049, false, 'unknown database'],
    ['HY000', 5, false, 'SQLite write lock'],
    ['HY000', 1205, false, 'lock timeout'],
    ['40001', 1213, false, 'deadlock'],
    ['23000', 1062, false, 'duplicate data'],
    ['42000', 1064, false, 'SQL syntax error'],
    ['42S02', 1146, false, 'missing table'],
    ['HY000', null, false, 'unrecognized error'],
];

foreach ($cases as [$state, $code, $expected, $label]) {
    $exception = new PDOException('synthetic database error');
    $exception->errorInfo = [$state, $code, 'not returned to clients'];
    if (DatabaseAvailability::connectionFailed($exception) !== $expected) {
        throw new RuntimeException('Unexpected outage classification: '.$label);
    }
}

echo 'Database availability classification: '.count($cases)." cases passed.\n";
