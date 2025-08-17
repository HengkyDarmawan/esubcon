<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Auth::checkAuth');

// Authentication
$routes->group('', [
    'filter' => 'noauth'
], function($routes) {
    $routes->get('/login', 'Auth::login', ['as' => 'auth.login']);
    $routes->post('/login', 'Auth::attemptLogin');
    $routes->post('/register', 'Auth::register');
});
$routes->get('/logout', 'Auth::logout', [
    'filter' => 'auth',
    'as' => 'auth.logout'
]);

// Dashboard Page
$routes->group('dashboard', [
    'filter' => 'auth'
], function($routes) {
    $routes->get('', 'Dashboard::index', ['as' => 'dashboard.index']);
    $routes->get('users', 'Dashboard::users', ['as' => 'dashboard.users']);

    $routes->get('menu', 'Dashboard::menu', ['as' => 'dashboard.menu']);
    $routes->get('menu/(:num)/permissions', 'Dashboard::menuPermissions/$1', ['as' => 'menu.permissions']);

    $routes->get('permissions', 'Dashboard::permissions', ['as' => 'dashboard.permissions']);
    $routes->get('get-role-permissions/(:num)', 'Dashboard::getRolePermissions/$1'); // JSON

    $routes->get('roles', 'Dashboard::roles', ['as' => 'dashboard.roles']);
    $routes->get('units', 'Dashboard::units', ['as' => 'dashboard.units']);
    $routes->get('subcons', 'Dashboard::subcons', ['as' => 'dashboard.subcons']);
    $routes->get('pricelists', 'Dashboard::pricelists', ['as' => 'dashboard.pricelists']);
    $routes->get('services', 'Dashboard::services', ['as' => 'dashboard.services']);
    $routes->get('products', 'Dashboard::products', ['as' => 'dashboard.products']);
    $routes->get('product/(:any)/boms', 'Dashboard::productBoms/$1', ['as' => 'dashboard.product.boms']);
    $routes->get('materials', 'Dashboard::materials', ['as' => 'dashboard.materials']);
});

// Roles
$routes->group('role', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('', 'Role::create', ['as' => 'roles.create']);
    $routes->post('update/(:num)', 'Role::update/$1', ['as' => 'roles.update']);
    $routes->get('delete/(:num)', 'Role::delete/$1', ['as' => 'roles.delete']);
});

// Users
$routes->group('user', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('', 'User::create', ['as' => 'users.create']);
    $routes->post('update/(:num)', 'User::update/$1', ['as' => 'users.update']);
    $routes->get('delete/(:num)', 'User::delete/$1', ['as' => 'users.delete']);
});

// Menu
$routes->group('menu', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('', 'Menu::create', ['as' => 'menu.create']);
    $routes->post('update/(:num)', 'Menu::update/$1', ['as' => 'menu.update']);
    $routes->get('delete/(:num)', 'Menu::delete/$1', ['as' => 'menu.delete']);
    
    $routes->group('(:num)/permission', function($routes) {
        $routes->post('', 'Menu::createPermission/$1', ['as' => 'menu.permission.create']);
        $routes->post('update/(:num)', 'Menu::updatePermission/$1/$2', ['as' => 'menu.permission.update']);
        $routes->get('delete/(:num)', 'Menu::deletePermission/$1/$2', ['as' => 'menu.permission.delete']);
    });
});

// Permission
$routes->group('permission', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('setting/(:num)', 'Menu::settingRolePermission/$1', ['as' => 'menu.role.setting']);
});

// Unit
$routes->group('unit', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Unit::create', ['as' => 'units.create']);
    $routes->post('update/(:num)', 'Unit::update/$1', ['as' => 'units.update']);
    $routes->get('delete/(:num)', 'Unit::delete/$1', ['as' => 'units.delete']);
});

// Subcon
$routes->group('subcon', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Subcon::create', ['as' => 'subcons.create']);
    $routes->post('update/(:num)', 'Subcon::update/$1', ['as' => 'subcons.update']);
    $routes->get('delete/(:num)', 'Subcon::delete/$1', ['as' => 'subcons.delete']);
});

// Pricelist
$routes->group('pricelist', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Pricelist::create', ['as' => 'pricelists.create']);
    $routes->post('update/(:num)', 'Pricelist::update/$1', ['as' => 'pricelists.update']);
    $routes->get('delete/(:num)', 'Pricelist::delete/$1', ['as' => 'pricelists.delete']);
});

// Service
$routes->group('service', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Service::create', ['as' => 'services.create']);
    $routes->post('update/(:num)', 'Service::update/$1', ['as' => 'services.update']);
    $routes->get('delete/(:num)', 'Service::delete/$1', ['as' => 'services.delete']);
});

// Product
$routes->group('product', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Product::create', ['as' => 'products.create']);
    $routes->post('update/(:num)', 'Product::update/$1', ['as' => 'products.update']);
    $routes->get('delete/(:num)', 'Product::delete/$1', ['as' => 'products.delete']);
    
    // Product BOMs routes
    $routes->post('(:any)/boms', 'Product::createBom/$1', ['as' => 'product.boms.create']);
    $routes->post('(:any)/boms/update/(:num)', 'Product::updateBom/$1/$2', ['as' => 'product.boms.update']);
    $routes->get('(:any)/boms/delete/(:num)', 'Product::deleteBom/$1/$2', ['as' => 'product.boms.delete']);
});

// Material
$routes->group('material', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Material::create', ['as' => 'materials.create']);
    $routes->post('update/(:num)', 'Material::update/$1', ['as' => 'materials.update']);
    $routes->get('delete/(:num)', 'Material::delete/$1', ['as' => 'materials.delete']);
});
