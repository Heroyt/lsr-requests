<?php
/**
 * Front controller of one request: the constructor of Request either sends a file and exits, or parses the route.
 *
 * Arguments: ROOT of the application, path of the request URI, JSON of the GET parameters.
 */

declare(strict_types=1);

define('ROOT', $argv[1]);

require dirname(__DIR__, 2).'/vendor/autoload.php';

$_GET = json_decode($argv[3], true, 512, JSON_THROW_ON_ERROR);
$request = new Lsr\Core\Requests\Request(new Lsr\Core\Requests\Uri('http://localhost'.$argv[2]));

echo 'ROUTED:'.implode('/', $request->getPath());
