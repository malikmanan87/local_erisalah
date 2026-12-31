<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->post('language', 'Language::update');

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Dashboard::index');
    $routes->post('logout', 'Auth::logout');
    $routes->get('password', 'Auth::password');
    $routes->post('password', 'Auth::updatePassword');

    foreach (['incoming', 'outgoing'] as $type) {
        $routes->get("{$type}-letters", "Letters::index/{$type}");
        $routes->get("{$type}-letters/create", "Letters::create/{$type}");
        $routes->get("{$type}-letters/(:num)", "Letters::show/{$type}/$1");
    }
});

$routes->group('admin', ['filter' => ['auth', 'role:super_admin'], 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes): void {
    foreach (['departments' => 'Departments', 'users' => 'Users'] as $path => $controller) {
        $routes->get($path, "{$controller}::index");
        $routes->post($path, "{$controller}::store");
        $routes->get("{$path}/create", "{$controller}::create");
        $routes->get("{$path}/(:num)/edit", "{$controller}::edit/$1");
        $routes->post("{$path}/(:num)", "{$controller}::update/$1");
        $routes->post("{$path}/(:num)/toggle", "{$controller}::toggle/$1");
    }

    $routes->post('users/(:num)/reset-password', 'Users::resetPassword/$1');
});
