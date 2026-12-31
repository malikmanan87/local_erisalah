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

    $routes->get('incoming-letters', 'IncomingLetters::index');
    $routes->get('incoming-letters/(:num)', 'IncomingLetters::show/$1');
    $routes->get('incoming-letters/(:num)/attachments/(:num)', 'IncomingLetters::attachment/$1/$2');

    // Template pages with sample data, until outgoing letters are built.
    $routes->get('outgoing-letters', 'Letters::index/outgoing');
    $routes->get('outgoing-letters/create', 'Letters::create/outgoing');
    $routes->get('outgoing-letters/(:num)', 'Letters::show/outgoing/$1');
});

$routes->group('incoming-letters', ['filter' => ['auth', 'role:department_admin']], static function (RouteCollection $routes): void {
    $routes->get('create', 'IncomingLetters::create');
    $routes->post('/', 'IncomingLetters::store');
    $routes->get('(:num)/edit', 'IncomingLetters::edit/$1');
    $routes->post('(:num)', 'IncomingLetters::update/$1');
    $routes->post('(:num)/cancel', 'IncomingLetters::cancel/$1');
});

$routes->group('incoming-letters', ['filter' => ['auth', 'role:department_head']], static function (RouteCollection $routes): void {
    $routes->post('(:num)/return', 'LetterReviews::returnToAdmin/$1');
    $routes->post('(:num)/distribute', 'LetterReviews::distribute/$1');
    $routes->post('(:num)/recall', 'LetterReviews::recall/$1');
    $routes->post('(:num)/declassify', 'LetterReviews::declassify/$1');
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
