<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Dashboard::index');
$routes->get('login', 'Auth::login');

foreach (['incoming', 'outgoing'] as $type) {
    $routes->get("{$type}-letters", "Letters::index/{$type}");
    $routes->get("{$type}-letters/create", "Letters::create/{$type}");
    $routes->get("{$type}-letters/(:num)", "Letters::show/{$type}/$1");
}
