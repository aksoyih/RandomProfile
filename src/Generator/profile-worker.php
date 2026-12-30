<?php

declare(strict_types=1);

use Aksoyih\RandomProfile\Generator\DynamicProfileGenerator;

if (PHP_SAPI !== 'cli' || !isset($argv[1])) {
    exit(1);
}

require $argv[1];

$input = stream_get_contents(STDIN);
if ($input === false) {
    throw new RuntimeException('Could not read the profile worker request.');
}

$request = json_decode($input, true, flags: JSON_THROW_ON_ERROR);
date_default_timezone_set($request['timezone']);
$generator = new DynamicProfileGenerator($request['fields']);
echo serialize($generator->generateMultiple($request['count'], $request['gender'], false));
