<?php
// Point d'entrée unique : toute la configuration est dans app/config/bootstrap.php
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestedFile = is_string($requestPath) ? realpath(__DIR__ . $requestPath) : false;
$publicRoot = realpath(__DIR__);

if (
	PHP_SAPI === 'cli-server'
	&& $requestedFile !== false
	&& $publicRoot !== false
	&& str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR)
	&& is_file($requestedFile)
) {
	return false;
}

require __DIR__ . '/../app/config/bootstrap.php';
