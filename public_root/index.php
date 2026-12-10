<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Served under a folder of a site (https://example.com/mail): "/mail" without the slash would be
// read as a page of the root site. Send it to "/mail/", where the app answers.
$folder = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
if ($folder !== '' && strtok($_SERVER['REQUEST_URI'] ?? '', '?') === $folder) {
    $query = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    header('Location: '.$folder.'/'.($query !== '' ? '?'.$query : ''), true, 301);
    exit;
}

// Works two ways: the web root points straight at openmeru-app/public_root,
// or this folder is copied to ~/htdocs/<domain> next to ~/openmeru-app (CloudPanel).
$base = is_file(dirname(__DIR__).'/artisan') ? dirname(__DIR__) : dirname(__DIR__, 2).'/openmeru-app';

if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
