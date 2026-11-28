<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Guest routes (Public)
$routes->group('', ['namespace' => 'App\Controllers\Guest'], static function ($routes) {
    $routes->get('about', 'About::index');
    $routes->get('register', 'Register::registerView', ['as' => 'register']);
    $routes->post('register', 'Register::registerAction');
    $routes->get('invite/(:segment)', 'Invite::show/$1');
    $routes->post('invite/(:segment)', 'Invite::accept/$1');
});

// route ของ Shield: ยกเว้น register เพราะเราต้องสร้าง tenant ให้ owner ใหม่
service('auth')->routes($routes, ['except' => ['register']]);

// Admin routes (Protected)
$routes->group('', ['namespace' => 'App\Controllers\Admin', 'filter' => 'session'], static function ($routes) {
    $routes->get('admin', 'Dashboard::index');
    $routes->get('dashboard', 'Dashboard::index');

    // หน้า tenant: ต้องมี tenant ใน session, เป็นสมาชิก และมี permission ของ role
    $routes->get('team', 'Team::index', ['filter' => ['tenant', 'permission:tenant.team.view']]);
    $routes->post('team/invite', 'Team::store', ['filter' => ['tenant', 'permission:tenant.team.invite']]);

    // หน้า platform: ตัดสินด้วย permission เท่านั้น (service ตรวจซ้ำ)
    $routes->get('platform/admins', 'PlatformAdmins::index', ['filter' => 'permission:platform.admins.view']);
    $routes->post('platform/admins/invite', 'PlatformAdmins::store', ['filter' => 'permission:platform.admins.manage']);
});
