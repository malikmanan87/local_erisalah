<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->post('language', 'Language::update');
$routes->get('logo/(:segment)', 'Logo::show/$1');

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Dashboard::index');
    $routes->post('logout', 'Auth::logout');
    $routes->get('password', 'Auth::password');
    $routes->post('password', 'Auth::updatePassword');

    $routes->get('notifications', 'Notifications::index');
    $routes->get('notifications/(:num)', 'Notifications::open/$1');
    $routes->post('notifications/read', 'Notifications::readAll');

    $routes->get('q/([0-9a-f]{20})', 'LetterLabels::scan/$1');
    $routes->get('(incoming|outgoing)-letters/(:num)/label', 'LetterLabels::show/$1/$2');

    $routes->get('incoming-letters', 'IncomingLetters::index');
    $routes->get('incoming-letters/export', 'LetterExports::incoming');
    $routes->get('incoming-letters/(:num)', 'IncomingLetters::show/$1');
    $routes->get('incoming-letters/(:num)/attachments/(:num)', 'IncomingLetters::attachment/$1/$2');

    $routes->get('outgoing-letters', 'OutgoingLetters::index');
    $routes->get('outgoing-letters/export', 'LetterExports::outgoing');
    $routes->get('outgoing-letters/(:num)', 'OutgoingLetters::show/$1');
    $routes->get('outgoing-letters/(:num)/attachments/(:num)', 'OutgoingLetters::attachment/$1/$2');
});

$routes->group('incoming-letters', ['filter' => ['auth', 'role:department_admin']], static function (RouteCollection $routes): void {
    $routes->get('deliveries', 'Deliveries::index');
    $routes->get('deliveries/(:num)', 'Deliveries::show/$1');
    $routes->get('deliveries/(:num)/attachment', 'Deliveries::attachment/$1');
    $routes->post('deliveries/(:num)/receive', 'Deliveries::receive/$1');
    $routes->post('deliveries/(:num)/reject', 'Deliveries::reject/$1');
    $routes->get('create', 'IncomingLetters::create');
    $routes->post('/', 'IncomingLetters::store');
    $routes->get('(:num)/edit', 'IncomingLetters::edit/$1');
    $routes->post('(:num)', 'IncomingLetters::update/$1');
    $routes->post('(:num)/cancel', 'IncomingLetters::cancel/$1');
    $routes->post('(:num)/number', 'LetterRenumbering::incoming/$1');
    $routes->post('(:num)/archive', 'IncomingLetters::archive/$1');
});

// Both only for people the letter is assigned to; the controllers check this.
$routes->post('incoming-letters/(:num)/progress', 'LetterProgress::store/$1', ['filter' => ['auth', 'role:officer,viewer']]);
$routes->group('incoming-letters', ['filter' => ['auth', 'role:officer']], static function (RouteCollection $routes): void {
    $routes->post('(:num)/delegate', 'LetterDelegations::store/$1');
    $routes->post('(:num)/delegate/withdraw', 'LetterDelegations::withdraw/$1');
});

$routes->group('incoming-letters', ['filter' => ['auth', 'role:department_head']], static function (RouteCollection $routes): void {
    $routes->post('(:num)/return', 'LetterReviews::returnToAdmin/$1');
    $routes->post('(:num)/distribute', 'LetterReviews::distribute/$1');
    $routes->post('(:num)/recall', 'LetterReviews::recall/$1');
    $routes->post('(:num)/reopen', 'LetterReviews::reopen/$1');
    $routes->post('(:num)/transfer', 'LetterReviews::transfer/$1');
    $routes->post('(:num)/declassify', 'LetterReviews::declassify/$1');
});

// Officers can only change letters they prepared; OutgoingLetters::findManaged() checks this.
$routes->group('outgoing-letters', ['filter' => ['auth', 'role:department_admin,officer']], static function (RouteCollection $routes): void {
    $routes->get('create', 'OutgoingLetters::create');
    $routes->post('/', 'OutgoingLetters::store');
    $routes->get('(:num)/edit', 'OutgoingLetters::edit/$1');
    $routes->post('(:num)', 'OutgoingLetters::update/$1');
    $routes->post('(:num)/submit', 'OutgoingLetters::submit/$1');
    $routes->post('(:num)/withdraw', 'OutgoingLetters::withdraw/$1');
    $routes->post('(:num)/sent', 'OutgoingLetters::markSent/$1');
    $routes->post('(:num)/archive', 'OutgoingLetters::archive/$1');
    $routes->post('(:num)/cancel', 'OutgoingLetters::cancel/$1');
});

$routes->post('outgoing-letters/(:num)/number', 'LetterRenumbering::outgoing/$1', ['filter' => ['auth', 'role:department_admin,department_head']]);

$routes->group('reports', ['filter' => ['auth', 'role:super_admin,department_admin,department_head']], static function (RouteCollection $routes): void {
    $routes->get('/', 'Reports::index');
    $routes->get('export', 'Reports::export');
});

// Not for someone who only acts as head; ActingHeads::departmentOrFail() checks this.
$routes->group('acting-heads', ['filter' => ['auth', 'role:super_admin,department_head']], static function (RouteCollection $routes): void {
    $routes->get('/', 'ActingHeads::index');
    $routes->post('/', 'ActingHeads::store');
    $routes->post('(:num)/stop', 'ActingHeads::stop/$1');
});

$routes->group('settings', ['filter' => ['auth', 'role:department_admin']], static function (RouteCollection $routes): void {
    $routes->get('/', 'Settings::index');
    $routes->post('/', 'Settings::update');
});

$routes->group('outgoing-letters', ['filter' => ['auth', 'role:department_head']], static function (RouteCollection $routes): void {
    $routes->post('(:num)/approve', 'OutgoingReviews::approve/$1');
    $routes->post('(:num)/return', 'OutgoingReviews::sendBack/$1');
    $routes->post('(:num)/revoke', 'OutgoingReviews::revoke/$1');
});

$routes->group('admin/settings', ['filter' => ['auth', 'role:super_admin'], 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes): void {
    $routes->get('/', 'SystemSettings::index');
    $routes->post('/', 'SystemSettings::update');
});

foreach (['departments' => 'super_admin', 'users' => 'super_admin,department_admin'] as $path => $roles) {
    $routes->group("admin/{$path}", ['filter' => ['auth', "role:{$roles}"], 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes) use ($path): void {
        $controller = ucfirst($path);
        $routes->get('/', "{$controller}::index");
        $routes->post('/', "{$controller}::store");
        $routes->get('create', "{$controller}::create");
        $routes->get('(:num)/edit', "{$controller}::edit/$1");
        $routes->post('(:num)', "{$controller}::update/$1");
        $routes->post('(:num)/toggle', "{$controller}::toggle/$1");

        // Users::findOrFail() limits a department admin to officers and viewers of their department.
        if ($path === 'users') {
            $routes->post('(:num)/reset-password', 'Users::resetPassword/$1');
        }
    });
}
