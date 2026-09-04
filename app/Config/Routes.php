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
    $routes->get('/forgot-password', 'Auth::forgotPassword', ['as' => 'auth.forgot-password']);
    $routes->post('/forgot-password', 'Auth::sendForgotPassword');
    $routes->get('/reset-password/(:any)', 'Auth::resetPassword/$1', ['as' => 'auth.reset-password']);
    $routes->post('/reset-password/(:any)', 'Auth::processResetPassword/$1');
});

$routes->get('/logout', 'Auth::logout', [
    'filter' => 'auth',
    'as' => 'auth.logout'
]);

// Dashboard Page
$routes->group('dashboard', [
    'filter' => 'auth'
], function($routes) {
    $routes->get('', 'Dashboard::index', ['as' => 'dashboard.index', 'filter' => 'permission:dashboard.view']);
    $routes->get('data', 'Dashboard::getDashboardData', ['as' => 'dashboard.data', 'filter' => 'permission:dashboard.view']);
    
    $routes->get('users', 'Dashboard::users', ['as' => 'dashboard.users', 'filter' => 'permission:users.view']);

    $routes->get('menu', 'Dashboard::menu', ['as' => 'dashboard.menu', 'filter' => 'permission:menu.view']);
    $routes->get('menu/(:num)/permissions', 'Dashboard::menuPermissions/$1', ['as' => 'menu.permissions', 'filter' => 'permission:menu.process']);

    $routes->get('permissions', 'Dashboard::permissions', ['as' => 'dashboard.permissions', 'filter' => 'permission:permissions.view']);
    $routes->get('get-role-permissions/(:num)', 'Dashboard::getRolePermissions/$1'); // JSON

    $routes->get('menu-categories', 'Dashboard::menuCategories', ['as' => 'dashboard.menucategories', 'filter' => 'permission:menucategories.view']);
    $routes->get('menu-category/(:num)/details', 'Dashboard::menuCategoryDetails/$1', ['as' => 'dashoard.menucategories.details', 'filter' => 'permission:menucategories.process']);
    $routes->get('menu-category/manage', 'Dashboard::menuCategoryManage', ['as' => 'dashoard.menucategories.manage', 'filter' => 'permission:menucategories.manage']);

    $routes->get('roles', 'Dashboard::roles', ['as' => 'dashboard.roles', 'filter' => 'permission:roles.view']);

    $routes->get('units', 'Dashboard::units', ['as' => 'dashboard.units', 'filter' => 'permission:units.view']);
    $routes->get('units/(:num)/conversion', 'Dashboard::unitConversions/$1', ['as' => 'dashboard.unit.conversions', 'filter' => 'permission:units.process']);

    $routes->get('schedules', 'Dashboard::schedules', ['as' => 'dashboard.schedules', 'filter' => 'permission:schedules.view']);
    $routes->get('subcons', 'Dashboard::subcons', ['as' => 'dashboard.subcons', 'filter' => 'permission:subcons.view']);
    $routes->get('machine', 'Dashboard::machine', ['as' => 'dashboard.machine', 'filter' => 'permission:machines.view']);
    $routes->get('employee', 'Dashboard::employee', ['as' => 'dashboard.employee', 'filter' => 'permission:employees.view']);
    $routes->get('subcon/(:any)/users', 'Dashboard::subconUsers/$1', ['as' => 'dashboard.subcon.users', 'filter' => 'permission:subcons.process']);
    $routes->get('pricelists', 'Dashboard::pricelists', ['as' => 'dashboard.pricelists', 'filter' => 'permission:pricelists.view']);
    $routes->get('services', 'Dashboard::services', ['as' => 'dashboard.services', 'filter' => 'permission:services.view']);
    $routes->get('products', 'Dashboard::products', ['as' => 'dashboard.products', 'filter' => 'permission:products.view']);
    $routes->get('product/(:any)/boms', 'Dashboard::productBoms/$1', ['as' => 'dashboard.product.boms', 'filter' => 'permission:products.process']);

    $routes->get('main_product', 'Dashboard::main_product', ['as' => 'dashboard.main_product', 'filter' => 'permission:mainproduct.view']);
    $routes->get('main_product_detail/(:any)', 'Dashboard::main_product_detail/$1', ['filter' => 'permission:mainproduct.manage']);
    $routes->get('main_bom', 'Dashboard::main_bom', ['as' => 'dashboard.main_bom', 'filter' => 'permission:mainbom.view']);
    $routes->get('main_bom_detail/(:any)', 'Dashboard::main_bom_detail/$1', ['filter' => 'permission:mainbom.manage']);
    $routes->get('main_pricelist', 'Dashboard::main_pricelist', ['as' => 'dashboard.main_pricelist', 'filter' => 'permission:mainpricelist.view']);
    $routes->get('main_pricelist_detail/(:any)', 'Dashboard::main_pricelist_detail/$1', ['filter' => 'permission:mainpricelist.manage']);
    $routes->get('main_pricelist_service', 'Dashboard::main_pricelist_service', ['as' => 'dashboard.main_pricelist_service', 'filter' => 'permission:mainpricelistservice.view']);
    $routes->get('main_pricelist_service_detail/(:any)', 'Dashboard::main_pricelist_service_detail/$1', ['filter' => 'permission:mainpricelistservice.manage']);

    $routes->get('materials', 'Dashboard::materials', ['as' => 'dashboard.materials', 'filter' => 'permission:materials.view']);
    
    $routes->get('transactions', 'Transaction::index', ['as' => 'dashboard.transactions', 'filter' => 'permission:transactions.view']);
    $routes->get('transactions/reports', 'Transaction::reports', [
        'as' => 'transactions.reports',
        'filter' => 'permission:transactions.view'
    ]);
    $routes->get('transactions/get-deliveries/(:num)', 'Transaction::getDeliveries/$1', [
        'as' => 'transactions.getDeliveries',
        'filter' => 'permission:transactions.view'
    ]);
    $routes->get('transactions/get-delivery-invoice/(:num)', 'Transaction::getDeliveryInvoice/$1', [
        'as' => 'transactions.getDeliveryInvoice',
        'filter' => 'permission:transactions.view'
    ]); 

    /**
 * Permintaan material (AUDIT_AND_REFACTOR.md §113, §114).
 *
 * §113 milik subcon (create/edit), §114 milik IRC (approve) — pemisahannya
 * ditegakkan lewat permission, dan kepemilikan dokumennya lewat scope
 * perusahaan di dalam controller (§5).
 */
/**
 * Keputusan atas barang jadi yang ditolak (§58, §120).
 *
 * Hak aksesnya menumpang `deliveryproducts` — keputusan ini adalah kelanjutan
 * dari penerimaan FG, dan memisahkannya menjadi menu tersendiri akan menuntut
 * pemberian hak baru tanpa alasan yang jelas (§141).
 */
$routes->group('fg-rejections', ['filter' => 'auth'], function ($routes) {
    $routes->get('', 'FgRejection::index', [
        'as' => 'fg_rejections.index', 'filter' => 'permission:deliveryproducts.view',
    ]);
    $routes->post('(:num)/decide', 'FgRejection::decide/$1', [
        'as' => 'fg_rejections.decide', 'filter' => 'permission:deliveryproducts.process',
    ]);
});

// §65/§69: jejak audit dan telusur dokumen. Keduanya sudah tercatat lengkap
// sejak port 12 dan 13; sampai layar ini ada, tidak ada yang dapat membacanya
// selain lewat nomor dokumen yang sudah diketahui lebih dulu.
$routes->group('audit-logs', ['filter' => 'auth'], function ($routes) {
    $routes->get('', 'AuditLog::index', [
        'as' => 'audit_logs.index', 'filter' => 'permission:audit_logs.view',
    ]);
    $routes->get('trace', 'AuditLog::trace', [
        'as' => 'audit_logs.trace', 'filter' => 'permission:audit_logs.view',
    ]);
    $routes->get('(:num)', 'AuditLog::view/$1', [
        'as' => 'audit_logs.view', 'filter' => 'permission:audit_logs.view',
    ]);
});

// §42/§43/§117: pengeluaran dan pengembalian material. Port 14 membangun
// service-nya; sampai layar ini ada, satu-satunya pemanggilnya adalah pemotongan
// otomatis dari BOM — sehingga konsumsi tercatat sebagai rencana, bukan kejadian.
$routes->group('material-issues', ['filter' => 'auth'], function ($routes) {
    $routes->get('', 'MaterialIssue::index', [
        'as' => 'material_issues.index', 'filter' => 'permission:material_issues.view',
    ]);
    $routes->get('create', 'MaterialIssue::create', [
        'as' => 'material_issues.create', 'filter' => 'permission:material_issues.create',
    ]);
    $routes->post('store', 'MaterialIssue::store', [
        'as' => 'material_issues.store', 'filter' => 'permission:material_issues.create',
    ]);
    $routes->get('(:num)', 'MaterialIssue::view/$1', [
        'as' => 'material_issues.view', 'filter' => 'permission:material_issues.view',
    ]);
    $routes->post('(:num)/confirm', 'MaterialIssue::confirm/$1', [
        'as' => 'material_issues.confirm', 'filter' => 'permission:material_issues.create',
    ]);
    $routes->post('(:num)/return', 'MaterialIssue::storeReturn/$1', [
        'as' => 'material_issues.return', 'filter' => 'permission:material_issues.create',
    ]);
});

// §45: alur QC per subcon. Sampai layar ini ada, alur hanya lahir dari seeder —
// mengubahnya berarti menyunting database dengan tangan.
$routes->group('quality-workflow', ['filter' => 'auth'], function ($routes) {
    $routes->get('', 'QualityWorkflow::index', [
        'as' => 'quality_workflows.index', 'filter' => 'permission:quality_workflows.view',
    ]);
    $routes->get('revisions', 'QualityWorkflow::revisions', [
        'as' => 'quality_workflows.revisions', 'filter' => 'permission:quality_workflows.view',
    ]);
    $routes->post('save', 'QualityWorkflow::save', [
        'as' => 'quality_workflows.save', 'filter' => 'permission:quality_workflows.edit',
    ]);
});

$routes->group('material-requests', ['filter' => 'auth'], function ($routes) {
    $routes->get('', 'MaterialRequest::index', [
        'as' => 'material_requests.index', 'filter' => 'permission:material_requests.view',
    ]);
    $routes->get('create', 'MaterialRequest::create', [
        'as' => 'material_requests.create', 'filter' => 'permission:material_requests.create',
    ]);
    $routes->post('store', 'MaterialRequest::store', [
        'as' => 'material_requests.store', 'filter' => 'permission:material_requests.create',
    ]);
    $routes->get('(:num)', 'MaterialRequest::view/$1', [
        'as' => 'material_requests.view', 'filter' => 'permission:material_requests.view',
    ]);
    $routes->post('(:num)/submit', 'MaterialRequest::submit/$1', [
        'as' => 'material_requests.submit', 'filter' => 'permission:material_requests.edit',
    ]);
    $routes->post('(:num)/approve', 'MaterialRequest::approve/$1', [
        'as' => 'material_requests.approve', 'filter' => 'permission:material_requests.approve',
    ]);
});

$routes->group('transaction_material', ['filter' => 'auth'], function($routes) {
        $routes->get('', 'TransactionMaterial::index', [
            'as' => 'dashboard.transaction_material', 
            'filter' => 'permission:transaction_material.view'
        ]);
        $routes->get('reports', 'TransactionMaterial::reports', [
            'as' => 'transaction_material.reports',
            'filter' => 'permission:transaction_material.view'
        ]);
        $routes->get('get-deliveries/(:num)', 'TransactionMaterial::getDeliveries/$1', [
            'as' => 'transaction_material.getDeliveries',
            'filter' => 'permission:transaction_material.view'
        ]);
        $routes->get('get-delivery-invoice/(:num)', 'TransactionMaterial::getDeliveryInvoice/$1', [
            'as' => 'transaction_material.getDeliveryInvoice',
            'filter' => 'permission:transaction_material.view'
        ]); 
    });


    $routes->get('checkups', 'Dashboard::checkups', ['as' => 'dashboard.checkups', 'filter' => 'permission:checkups.view']);
    $routes->get('master_checkups', 'Dashboard::master_checkups', ['as' => 'dashboard.master_checkups', 'filter' => 'permission:master_checkups.view']);
    $routes->get('delivery-product', 'Dashboard::deliveryProducts', ['as' => 'dashboard.deliveryproducts', 'filter' => 'permission:deliveryproducts.view']);
    $routes->get('delivery-material', 'Dashboard::deliveryMaterials', ['as' => 'dashboard.deliverymaterials', 'filter' => 'permission:deliverymaterials.view']);


    $routes->get('profile', 'Dashboard::profile', ['as' => 'dashboard.profile']);
    $routes->post('profile', 'Dashboard::profileUpdate');

    $routes->get('retur', 'Dashboard::retur', ['as' => 'dashboard.retur', 'filter' => 'permission:retur.view']);

    $routes->get('log-history', 'Dashboard::logHistory', ['as' => 'dashboard.loghistory', 'filter' => 'permission:loghistory.view']);
});

// Roles
$routes->group('role', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('', 'Role::create', ['as' => 'roles.create', 'filter' => 'permission:roles.create']);
    $routes->post('update/(:num)', 'Role::update/$1', ['as' => 'roles.update', 'filter' => 'permission:roles.edit']);
    $routes->get('delete/(:num)', 'Role::delete/$1', ['as' => 'roles.delete', 'filter' => 'permission:roles.delete']);
    $routes->get('restore/(:num)', 'Role::restore/$1', ['as' => 'roles.restore', 'filter' => 'permission:roles.restore']);
    $routes->get('destroy/(:num)', 'Role::destroy/$1', ['as' => 'roles.destroy', 'filter' => 'permission:roles.force_delete']);
});

// Users
$routes->group('user', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('', 'User::create', ['as' => 'users.create', 'filter' => 'permission:users.create']);
    $routes->post('update/(:num)', 'User::update/$1', ['as' => 'users.update', 'filter' => 'permission:users.edit']);
    $routes->get('delete/(:num)', 'User::delete/$1', ['as' => 'users.delete', 'filter' => 'permission:users.delete']);
    $routes->get('restore/(:num)', 'User::restore/$1', ['as' => 'users.restore', 'filter' => 'permission:users.restore']);
    $routes->get('destroy/(:num)', 'User::destroy/$1', ['as' => 'users.destroy', 'filter' => 'permission:users.force_delete']);
});

// Menu
$routes->group('menu', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('', 'Menu::create', ['as' => 'menu.create', 'filter' => 'permission:menu.create']);
    $routes->post('update/(:num)', 'Menu::update/$1', ['as' => 'menu.update', 'filter' => 'permission:menu.edit']);
    $routes->get('delete/(:num)', 'Menu::delete/$1', ['as' => 'menu.delete', 'filter' => 'permission:menu.delete']);
    
    $routes->group('(:num)/permission', function($routes) {
        $routes->post('', 'Menu::createPermission/$1', ['as' => 'menu.permission.create', 'filter' => 'permission:menu.process']);
        $routes->post('update/(:num)', 'Menu::updatePermission/$1/$2', ['as' => 'menu.permission.update', 'filter' => 'permission:menu.process']);
        $routes->get('delete/(:num)', 'Menu::deletePermission/$1/$2', ['as' => 'menu.permission.delete', 'filter' => 'permission:menu.process']);
    });
});

// Menu Categories
$routes->group('menu-category', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('', 'MenuCategory::create', ['as' => 'menucategories.create', 'filter' => 'permission:menucategories.create']);
    $routes->post('update/(:num)', 'MenuCategory::update/$1', ['as' => 'menucategories.update', 'filter' => 'permission:menucategories.edit']);
    $routes->get('delete/(:num)', 'MenuCategory::delete/$1', ['as' => 'menucategories.delete', 'filter' => 'permission:menucategories.delete']);
    
    $routes->group('(:num)/details', function($routes) {
        $routes->post('', 'MenuCategory::createDetails/$1', ['as' => 'menucategories.details.create', 'filter' => 'permission:menucategories.process']);
        $routes->post('update/(:num)', 'MenuCategory::updateDetails/$1/$2', ['as' => 'menucategories.details.update', 'filter' => 'permission:menucategories.process']);
        $routes->get('delete/(:num)', 'MenuCategory::deleteDetails/$1/$2', ['as' => 'menucategories.details.delete', 'filter' => 'permission:menucategories.process']);
    });

    $routes->post('manage', 'MenuCategory::manage', ['as' => 'menucategories.manage', 'filter' => 'permission:menucategories.process']);
});

// Permission
$routes->group('permission', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('setting/(:num)', 'Menu::settingRolePermission/$1', ['as' => 'menu.role.setting', 'filter' => 'permission:permissions.process']);
});

// Unit
$routes->group('unit', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Unit::create', ['as' => 'units.create', 'filter' => 'permission:units.create']);
    $routes->post('update/(:num)', 'Unit::update/$1', ['as' => 'units.update', 'filter' => 'permission:units.edit']);
    $routes->get('delete/(:num)', 'Unit::delete/$1', ['as' => 'units.delete', 'filter' => 'permission:units.delete']);
    $routes->get('restore/(:num)', 'Unit::restore/$1', ['as' => 'units.restore', 'filter' => 'permission:units.restore']);
    $routes->get('destroy/(:num)', 'Unit::destroy/$1', ['as' => 'units.destroy', 'filter' => 'permission:units.force_delete']);
});
$routes->group('conversion', ['filter' => 'auth'], function($routes) {
    $routes->post('(:num)', 'UnitConversion::create/$1', ['as' => 'units.conversions.create', 'filter' => 'permission:units.process']);
    $routes->post('update/(:num)', 'UnitConversion::update/$1', ['as' => 'units.conversions.update', 'filter' => 'permission:units.process']);
    $routes->get('delete/(:num)', 'UnitConversion::delete/$1', ['as' => 'units.conversions.delete', 'filter' => 'permission:units.process']);
});

// Subcon
$routes->group('subcon', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Subcon::create', ['as' => 'subcons.create', 'filter' => 'permission:subcons.create']);
    $routes->post('update/(:num)', 'Subcon::update/$1', ['as' => 'subcons.update', 'filter' => 'permission:subcons.edit']);
    $routes->get('delete/(:num)', 'Subcon::delete/$1', ['as' => 'subcons.delete', 'filter' => 'permission:subcons.delete']);
    $routes->get('restore/(:num)', 'Subcon::restore/$1', ['as' => 'subcons.restore', 'filter' => 'permission:subcons.restore']);
    $routes->get('destroy/(:num)', 'Subcon::destroy/$1', ['as' => 'subcons.destroy', 'filter' => 'permission:subcons.force_delete']);

    $routes->group('(:any)/users', function($routes) {
        $routes->post('', 'Subcon::createUser/$1', ['as' => 'subcons.users.create', 'filter' => 'permission:subcons.process']);
        $routes->post('update/(:num)', 'Subcon::updateUser/$1/$2', ['as' => 'subcons.users.update', 'filter' => 'permission:subcons.process']);
        $routes->get('delete/(:num)', 'Subcon::deleteUser/$1/$2', ['as' => 'subcons.users.delete', 'filter' => 'permission:subcons.process']);
    });
});

// machine
$routes->group('machine', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Machines::create', ['as' => 'machines.create', 'filter' => 'permission:machines.create']);
    $routes->post('update/(:num)', 'Machines::update/$1', ['as' => 'machines.update', 'filter' => 'permission:machines.edit']);
    $routes->get('delete/(:num)', 'Machines::delete/$1', ['as' => 'machines.delete', 'filter' => 'permission:machines.delete']);
    $routes->get('restore/(:num)', 'Machines::restore/$1', ['as' => 'machines.restore', 'filter' => 'permission:machines.restore']);
    $routes->get('destroy/(:num)', 'Machines::destroy/$1', ['as' => 'machines.destroy', 'filter' => 'permission:machines.force_delete']);
});

// employee
$routes->group('employee', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Employees::create', ['as' => 'employees.create', 'filter' => 'permission:employees.create']);
    $routes->post('update/(:num)', 'Employees::update/$1', ['as' => 'employees.update', 'filter' => 'permission:employees.edit']);
    $routes->get('delete/(:num)', 'Employees::delete/$1', ['as' => 'employees.delete', 'filter' => 'permission:employees.delete']);

    // Akun login karyawan. Digerbangi `employees.manage`, BUKAN `users.create`:
    // yang memakai layar ini PRINCIPAL, dan `users.create` akan membuatnya
    // dapat menerbitkan akun SUPER_ADMIN lewat layar Users (§4).
    $routes->post('grant-login/(:num)', 'Employees::grantLogin/$1', [
        'as' => 'employees.grant_login', 'filter' => 'permission:employees.manage',
    ]);
    $routes->post('revoke-login/(:num)', 'Employees::revokeLogin/$1', [
        'as' => 'employees.revoke_login', 'filter' => 'permission:employees.manage',
    ]);
});

// Pricelist
$routes->group('pricelist', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Pricelist::create', ['as' => 'pricelists.create', 'filter' => 'permission:pricelists.create']);
    $routes->post('update/(:num)', 'Pricelist::update/$1', ['as' => 'pricelists.update', 'filter' => 'permission:pricelists.edit']);
    $routes->get('delete/(:num)', 'Pricelist::delete/$1', ['as' => 'pricelists.delete', 'filter' => 'permission:pricelists.delete']);
    
    $routes->post('import', 'Pricelist::import', ['as' => 'pricelists.import', 'filter' => 'permission:pricelists.import']);
    $routes->get('template', 'Pricelist::downloadTemplate', ['as' => 'pricelists.template', 'filter' => 'permission:pricelists.import']);
});

// Service
$routes->group('service', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Service::create', ['as' => 'services.create', 'filter' => 'permission:services.create']);
    $routes->post('update/(:num)', 'Service::update/$1', ['as' => 'services.update', 'filter' => 'permission:services.edit']);
    $routes->get('delete/(:num)', 'Service::delete/$1', ['as' => 'services.delete', 'filter' => 'permission:services.delete']);
});

// Product
$routes->group('product', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Product::create', ['as' => 'products.create', 'filter' => 'permission:products.create']);
    $routes->post('update/(:num)', 'Product::update/$1', ['as' => 'products.update', 'filter' => 'permission:products.edit']);
    $routes->get('delete/(:num)', 'Product::delete/$1', ['as' => 'products.delete', 'filter' => 'permission:products.delete']);
    
    $routes->post('import', 'Product::import', ['as' => 'products.import', 'filter' => 'permission:products.import']);
    $routes->get('template', 'Product::downloadTemplate', ['as' => 'products.template', 'filter' => 'permission:products.import']);
    
    // Product BOMs routes
    $routes->post('(:any)/boms', 'Product::createBom/$1', ['as' => 'product.boms.create', 'filter' => 'permission:products.process']);
    $routes->post('(:any)/boms/update/(:num)', 'Product::updateBom/$1/$2', ['as' => 'product.boms.update', 'filter' => 'permission:products.process']);
    $routes->get('(:any)/boms/delete/(:num)', 'Product::deleteBom/$1/$2', ['as' => 'product.boms.delete', 'filter' => 'permission:products.process']);
});

// Main Product
$routes->group('main_product', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'MainProduct::create', ['as' => 'main_product.create', 'filter' => 'permission:mainproduct.create']);
    $routes->post('update/(:num)', 'MainProduct::update/$1', ['as' => 'main_product.update', 'filter' => 'permission:mainproduct.edit']);
    $routes->get('delete/(:num)', 'MainProduct::delete/$1', ['as' => 'main_product.delete', 'filter' => 'permission:mainproduct.delete']);
    $routes->get('restore/(:num)', 'MainProduct::restore/$1', ['as' => 'main_product.restore', 'filter' => 'permission:mainproduct.restore']);
    $routes->get('destroy/(:num)', 'MainProduct::destroy/$1', ['as' => 'main_product.destroy', 'filter' => 'permission:mainproduct.force_delete']);

    $routes->post('import', 'MainProduct::import', ['as' => 'main_product.import', 'filter' => 'permission:mainproduct.import']);
    $routes->get('template', 'MainProduct::downloadTemplate', ['as' => 'main_product.template', 'filter' => 'permission:mainproduct.import']);
});

// Main Product Detail
$routes->group('main_product_detail', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'MainProductDetail::create', ['as' => 'main_product_detail.create', 'filter' => 'permission:mainproduct.manage']);
    $routes->post('update/(:num)', 'MainProductDetail::update/$1', ['as' => 'main_product_detail.update', 'filter' => 'permission:mainproduct.manage']);
    $routes->get('delete/(:num)', 'MainProductDetail::delete/$1', ['as' => 'main_product_detail.delete', 'filter' => 'permission:mainproduct.manage']);
    
    $routes->post('import', 'MainProductDetail::import', ['as' => 'main_product_detail.import', 'filter' => 'permission:mainproduct.import']);
    $routes->get('template', 'MainProductDetail::downloadTemplate', ['as' => 'main_product_detail.template', 'filter' => 'permission:mainproduct.import']);
});

// Main Bom
$routes->group('main_bom', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'MainBom::create', ['as' => 'main_bom.create', 'filter' => 'permission:mainbom.create']);
    $routes->post('update/(:num)', 'MainBom::update/$1', ['as' => 'main_bom.update', 'filter' => 'permission:mainbom.edit']);
    $routes->get('delete/(:num)', 'MainBom::delete/$1', ['as' => 'main_bom.delete', 'filter' => 'permission:mainbom.delete']);
    $routes->get('restore/(:num)', 'MainBom::restore/$1', ['as' => 'main_bom.restore', 'filter' => 'permission:mainbom.restore']);
    $routes->get('destroy/(:num)', 'MainBom::destroy/$1', ['as' => 'main_bom.destroy', 'filter' => 'permission:mainbom.force_delete']);

    $routes->post('import', 'MainBom::import', ['as' => 'main_bom.import', 'filter' => 'permission:mainbom.import']);
    $routes->get('template', 'MainBom::downloadTemplate', ['as' => 'main_bom.template', 'filter' => 'permission:mainbom.import']);
});

// Main Bom Detail
$routes->group('main_bom_detail', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'MainBomDetail::create', ['as' => 'main_bom_detail.create', 'filter' => 'permission:mainbom.manage']);
    $routes->post('update/(:num)', 'MainBomDetail::update/$1', ['as' => 'main_bom_detail.update', 'filter' => 'permission:mainbom.manage']);
    $routes->get('delete/(:num)', 'MainBomDetail::delete/$1', ['as' => 'main_bom_detail.delete', 'filter' => 'permission:mainbom.manage']);
    
    $routes->post('import', 'MainBomDetail::import', ['as' => 'main_bom_detail.import', 'filter' => 'permission:mainbom.import']);
    $routes->get('template', 'MainBomDetail::downloadTemplate', ['as' => 'main_bom_detail.template', 'filter' => 'permission:mainbom.import']);
});

// Main Pricelist
$routes->group('main_pricelist', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'MainPricelist::create', ['as' => 'main_pricelist.create', 'filter' => 'permission:mainpricelist.create']);
    $routes->post('update/(:num)', 'MainPricelist::update/$1', ['as' => 'main_pricelist.update', 'filter' => 'permission:mainpricelist.edit']);
    $routes->get('delete/(:num)', 'MainPricelist::delete/$1', ['as' => 'main_pricelist.delete', 'filter' => 'permission:mainpricelist.delete']);
    $routes->get('restore/(:num)', 'MainPricelist::restore/$1', ['as' => 'main_pricelist.restore', 'filter' => 'permission:mainpricelist.restore']);
    $routes->get('destroy/(:num)', 'MainPricelist::destroy/$1', ['as' => 'main_pricelist.destroy', 'filter' => 'permission:mainpricelist.force_delete']);

    $routes->post('import', 'MainPricelist::import', ['as' => 'main_pricelist.import', 'filter' => 'permission:mainpricelist.import']);
    $routes->get('template', 'MainPricelist::downloadTemplate', ['as' => 'main_pricelist.template', 'filter' => 'permission:mainpricelist.import']);
});

// Main Pricelist Detail
$routes->group('main_pricelist_detail', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'MainPricelistDetail::create', ['as' => 'main_pricelist_detail.create', 'filter' => 'permission:mainpricelist.manage']);
    $routes->post('update/(:num)', 'MainPricelistDetail::update/$1', ['as' => 'main_pricelist_detail.update', 'filter' => 'permission:mainpricelist.manage']);
    $routes->get('delete/(:num)', 'MainPricelistDetail::delete/$1', ['as' => 'main_pricelist_detail.delete', 'filter' => 'permission:mainpricelist.manage']);

    // Mengisi satuan harga yang masih kosong. Digerbangi izin yang SAMA dengan
    // menyunting baris (`manage`) — ia memang menyunting baris, hanya beberapa
    // sekaligus, jadi tidak pantas lebih murah.
    $routes->post('fill-units/(:num)', 'MainPricelistDetail::fillMissingUnits/$1', [
        'as' => 'main_pricelist_detail.fill_units', 'filter' => 'permission:mainpricelist.manage',
    ]);
    
    $routes->post('import', 'MainPricelistDetail::import', ['as' => 'main_pricelist_detail.import', 'filter' => 'permission:mainpricelist.import']);
    $routes->get('template', 'MainPricelistDetail::downloadTemplate', ['as' => 'main_pricelist_detail.template', 'filter' => 'permission:mainpricelist.import']);
});

// Main Pricelist Service
$routes->group('main_pricelist_service', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'MainPricelistService::create', ['as' => 'main_pricelist_service.create', 'filter' => 'permission:mainpricelistservice.create']);
    $routes->post('update/(:num)', 'MainPricelistService::update/$1', ['as' => 'main_pricelist_service.update', 'filter' => 'permission:mainpricelistservice.edit']);
    $routes->get('delete/(:num)', 'MainPricelistService::delete/$1', ['as' => 'main_pricelist_service.delete', 'filter' => 'permission:mainpricelistservice.delete']);
    
    $routes->post('import', 'MainPricelistService::import', ['as' => 'main_pricelist_service.import', 'filter' => 'permission:mainpricelistservice.import']);
    $routes->get('template', 'MainPricelistService::downloadTemplate', ['as' => 'main_pricelist_service.template', 'filter' => 'permission:mainpricelistservice.import']);
});

// Main Pricelist Detail
$routes->group('main_pricelist_service_detail', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'MainPricelistServiceDetail::create', ['as' => 'main_pricelist_service_detail.create', 'filter' => 'permission:mainpricelistservice.manage']);
    $routes->post('update/(:num)', 'MainPricelistServiceDetail::update/$1', ['as' => 'main_pricelist_service_detail.update', 'filter' => 'permission:mainpricelistservice.manage']);
    $routes->get('delete/(:num)', 'MainPricelistServiceDetail::delete/$1', ['as' => 'main_pricelist_service_detail.delete', 'filter' => 'permission:mainpricelistservice.manage']);
    
    $routes->post('import', 'MainPricelistServiceDetail::import', ['as' => 'main_pricelist_service_detail.import', 'filter' => 'permission:mainpricelistservice.import']);
    $routes->get('template', 'MainPricelistServiceDetail::downloadTemplate', ['as' => 'main_pricelist_service_detail.template', 'filter' => 'permission:mainpricelistservice.import']);
});

// Material
$routes->group('material', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Material::create', ['as' => 'materials.create', 'filter' => 'permission:materials.create']);
    $routes->post('update/(:num)', 'Material::update/$1', ['as' => 'materials.update', 'filter' => 'permission:materials.edit']);
    $routes->get('delete/(:num)', 'Material::delete/$1', ['as' => 'materials.delete', 'filter' => 'permission:materials.delete']);

    $routes->post('import', 'Material::import', ['as' => 'materials.import', 'filter' => 'permission:materials.import']);
    $routes->get('template', 'Material::downloadTemplate', ['as' => 'materials.template', 'filter' => 'permission:materials.import']);
});

// Delivery Products
$routes->group('delivery-product', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'DeliveryProduct::create', ['as' => 'deliveryproducts.create', 'filter' => 'permission:deliveryproducts.create']);
    $routes->post('update/(:num)', 'DeliveryProduct::update/$1', ['as' => 'deliveryproducts.update', 'filter' => 'permission:deliveryproducts.edit']);
    $routes->get('delete/(:num)', 'DeliveryProduct::delete/$1', ['as' => 'deliveryproducts.delete', 'filter' => 'permission:deliveryproducts.delete']);
    $routes->post('status/(:num)', 'DeliveryProduct::updateStatus/$1', ['as' => 'deliveryproducts.status', 'filter' => 'permission:deliveryproducts.process']);
   
    $routes->get('get-transaction-details', 'DeliveryProduct::getTransactionDetails', ['filter' => 'permission:deliveryproducts.create']);
    $routes->get('get-multi-transaction-details', 'DeliveryProduct::getMultiTransactionDetails', ['filter' => 'permission:deliveryproducts.create']);
    $routes->get('get-delivery-details', 'DeliveryProduct::getDeliveryDetails', ['filter' => 'permission:deliveryproducts.view']);
    $routes->get('get-unit-conversions', 'DeliveryProduct::getUnitConversions', ['filter' => 'permission:deliveryproducts.create']);
});

// Delivery Materials
$routes->group('delivery-material', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'DeliveryMaterial::create', ['as' => 'deliverymaterials.create', 'filter' => 'permission:deliverymaterials.create']);
    $routes->post('update/(:num)', 'DeliveryMaterial::update/$1', ['as' => 'deliverymaterials.update', 'filter' => 'permission:deliverymaterials.edit']);
    $routes->get('delete/(:num)', 'DeliveryMaterial::delete/$1', ['as' => 'deliverymaterials.delete', 'filter' => 'permission:deliverymaterials.delete']);
    $routes->post('status/(:num)', 'DeliveryMaterial::updateStatus/$1', ['as' => 'deliverymaterials.status', 'filter' => 'permission:deliverymaterials.process']);
   
    $routes->get('get-transaction-details', 'DeliveryMaterial::getTransactionDetails', ['filter' => 'permission:deliverymaterials.create']);
    $routes->get('get-multi-transaction-details', 'DeliveryMaterial::getMultiTransactionDetails', ['filter' => 'permission:deliverymaterials.create']);
    $routes->get('get-delivery-details', 'DeliveryMaterial::getDeliveryDetails', ['filter' => 'permission:deliverymaterials.view']);
    $routes->get('get-unit-conversions', 'DeliveryMaterial::getUnitConversions', ['filter' => 'permission:deliverymaterials.create']);
});

// Transactions
$routes->group('transactions', ['filter' => 'auth'], function($routes) {
    
    // View transaction detail
    $routes->get('view/(:num)', 'Transaction::view/$1', [
        'as' => 'transactions.view',
        'filter' => 'permission:transactions.view'
    ]);
    
    // Edit transaction
    $routes->get('edit/(:num)', 'Transaction::edit/$1', [
        'as' => 'transactions.edit',
        'filter' => 'permission:transactions.view'
    ]);
    
    // Update transaction
    $routes->post('update/(:num)', 'Transaction::update/$1', [
        'as' => 'transactions.update',
        'filter' => 'permission:transactions.view'
    ]);
    
    // §19: koreksi schedule yang sudah dilepas. Terpisah dari `update` karena
    // ia bukan penyuntingan biasa — versi sebelumnya dibekukan lebih dulu, dan
    // itu tindakan yang disengaja, bukan efek samping sebuah form.
    $routes->post('revise/(:num)', 'Transaction::revise/$1', [
        'as' => 'transactions.revise',
        'filter' => 'permission:transactions.edit'
    ]);

    // Soft delete transaction
    $routes->get('delete/(:num)', 'Transaction::delete/$1', [
        'as' => 'transactions.delete',
        'filter' => 'permission:transactions.delete'
    ]);

    // Restore soft-deleted transaction
    $routes->get('restore/(:num)', 'Transaction::restore/$1', [
        'as' => 'transactions.restore',
        'filter' => 'permission:transactions.delete'
    ]);

    // Hard delete transaction (permanent)
    $routes->get('destroy/(:num)', 'Transaction::destroy/$1', [
        'as' => 'transactions.destroy',
        'filter' => 'permission:transactions.force_delete'
    ]);
    
    // Update status
    $routes->post('update-status/(:num)', 'Transaction::updateStatus/$1', [
        'as' => 'transactions.updateStatus',
        'filter' => 'permission:transactions.view'
    ]);
    
    // Import Excel routes
    $routes->post('import', 'Transaction::import', [
        'as' => 'transactions.import',
        'filter' => 'permission:transactions.view'
    ]);
    
    // Save imported data
    $routes->post('save', 'Transaction::save', [
        'as' => 'transactions.save',
        'filter' => 'permission:transactions.view'
    ]);
    
    // Save imported data
    $routes->get('cancel/(:num)', 'Transaction::cancel/$1', [
        'as' => 'transactions.cancel',
        'filter' => 'permission:transactions.view'
    ]);
    
    // Cancel import
    $routes->get('cancel-import', 'Transaction::cancelImport', [
        'as' => 'transactions.cancelImport',
        'filter' => 'permission:transactions.view'
    ]);
    
    // Download template
    $routes->get('download-template', 'Transaction::downloadTemplate', [
        'as' => 'transactions.downloadTemplate'
    ]);

    // View transaction material
    $routes->get('material/(:num)', 'Transaction::material/$1', [
        'as' => 'transactions.material',
        'filter' => 'permission:transactions.material'
    ]);
    
    // Save transaction material
    $routes->post('save/(:num)', 'Transaction::material_save/$1', [
        'as' => 'transactions.material_save',
        'filter' => 'permission:transactions.material'
    ]);
    
    // Approve transaction material
    $routes->post('approve/(:num)', 'Transaction::material_approve/$1', [
        'as' => 'transactions.material_approve',
        'filter' => 'permission:transactions.material'
    ]);
    
    // Approve transaction material
    $routes->post('finished/(:num)', 'Transaction::material_finished/$1', [
        'as' => 'transactions.material_finished',
        'filter' => 'permission:transactions.material'
    ]);
});

// Transaction Material
$routes->group('transaction_material', ['filter' => 'auth'], function($routes) {
    $routes->get('view/(:num)', 'TransactionMaterial::view/$1', [
        'as' => 'transaction_material.view',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->post('preview', 'TransactionMaterial::preview', [
        'as' => 'transaction_material.preview',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->get('edit/(:num)', 'TransactionMaterial::edit/$1', [
        'as' => 'transaction_material.edit',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->post('create', 'TransactionMaterial::create', [
        'as' => 'transaction_material.create',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->post('update/(:num)', 'TransactionMaterial::update/$1', [
        'as' => 'transaction_material.update',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->get('delete/(:num)', 'TransactionMaterial::delete/$1', [
        'as' => 'transaction_material.delete',
        'filter' => 'permission:transaction_material.delete'
    ]);
    $routes->get('restore/(:num)', 'TransactionMaterial::restore/$1', [
        'as' => 'transaction_material.restore',
        'filter' => 'permission:transaction_material.delete'
    ]);
    $routes->get('destroy/(:num)', 'TransactionMaterial::destroy/$1', [
        'as' => 'transaction_material.destroy',
        'filter' => 'permission:transaction_material.force_delete'
    ]);
    $routes->post('update-status/(:num)', 'TransactionMaterial::updateStatus/$1', [
        'as' => 'transaction_material.updateStatus',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->post('import', 'TransactionMaterial::import', [
        'as' => 'transaction_material.import',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->post('save', 'TransactionMaterial::save', [
        'as' => 'transaction_material.save',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->get('cancel/(:num)', 'TransactionMaterial::cancel/$1', [
        'as' => 'transaction_material.cancel',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->get('cancel-import', 'TransactionMaterial::cancelImport', [
        'as' => 'transaction_material.cancelImport',
        'filter' => 'permission:transaction_material.view'
    ]);
    $routes->get('download-template', 'TransactionMaterial::downloadTemplate', [
        'as' => 'transaction_material.downloadTemplate'
    ]);
    $routes->get('material/(:num)', 'TransactionMaterial::material/$1', [
        'as' => 'transaction_material.material',
        'filter' => 'permission:transaction_material.material'
    ]);
    $routes->post('save/(:num)', 'TransactionMaterial::material_save/$1', [
        'as' => 'transaction_material.material_save',
        'filter' => 'permission:transaction_material.material'
    ]);
    $routes->post('approve/(:num)', 'TransactionMaterial::material_approve/$1', [
        'as' => 'transaction_material.material_approve',
        'filter' => 'permission:transaction_material.material'
    ]);
    $routes->post('finished/(:num)', 'TransactionMaterial::material_finished/$1', [
        'as' => 'transaction_material.material_finished',
        'filter' => 'permission:transaction_material.material'
    ]);
    $routes->post('add-others-line/(:num)', 'TransactionMaterial::addOthersLine/$1', [
        'as' => 'transaction_material.addOthersLine',
        'filter' => 'permission:transaction_material.material'
    ]);
    $routes->post('delete-others-line/(:num)', 'TransactionMaterial::deleteOthersLine/$1', [
        'as' => 'transaction_material.deleteOthersLine',
        'filter' => 'permission:transaction_material.material'
    ]);

    // Menetapkan harga baris Others Material yang belum berharga.
    //
    // Digerbangi `transaction_material.approve`, BUKAN `.material` seperti
    // tetangganya: menambah dan menghapus baris adalah pekerjaan pelaksana,
    // sedangkan menetapkan nilainya adalah keputusan pemberi kerja (§4). Izin
    // itu juga terdaftar `principalOnly`, jadi kedudukan perusahaannya ikut
    // diperiksa saat dipakai (§141).
    $routes->post('price-others-line/(:num)', 'TransactionMaterial::priceOthersLine/$1', [
        'as' => 'transaction_material.priceOthersLine',
        'filter' => 'permission:transaction_material.approve'
    ]);
});

// Transaction Service
$routes->get('transaction_service', 'TransactionService::index', [
    'as'     => 'dashboard.transaction_service',
    'filter' => 'permission:transactionservice.view',
]);
$routes->group('transaction_service', ['filter' => 'auth'], function ($routes) {
    $routes->post('import', 'TransactionService::import', [
        'as'     => 'transaction_service.import',
        'filter' => 'permission:transactionservice.create',
    ]);
    $routes->post('save', 'TransactionService::save', [
        'as'     => 'transaction_service.save',
        'filter' => 'permission:transactionservice.create',
    ]);
    $routes->get('cancel-import', 'TransactionService::cancelImport', [
        'as' => 'transaction_service.cancelImport',
    ]);
    $routes->get('download-template', 'TransactionService::downloadTemplate', [
        'as' => 'transaction_service.downloadTemplate',
    ]);
    $routes->get('view/(:num)', 'TransactionService::view/$1', [
        'as'     => 'transaction_service.view',
        'filter' => 'permission:transactionservice.view',
    ]);
    $routes->get('delete/(:num)', 'TransactionService::delete/$1', [
        'as'     => 'transaction_service.delete',
        'filter' => 'permission:transactionservice.delete',
    ]);
    $routes->get('restore/(:num)', 'TransactionService::restore/$1', [
        'as'     => 'transaction_service.restore',
        'filter' => 'permission:transactionservice.delete',
    ]);
    $routes->get('destroy/(:num)', 'TransactionService::destroy/$1', [
        'as'     => 'transaction_service.destroy',
        'filter' => 'permission:transactionservice.force_delete',
    ]);
});

// Material Orders Routes
//
// §4/§141: grup ini sebelumnya hanya berfilter `auth`, sehingga lapis pertama
// otorisasi — "apa pekerjaan orang ini?" — tidak dipasang sama sekali pada
// kedua belas rutenya. Siapa pun yang berhasil login dapat memanggil
// `update`, `delete`, maupun `save-receipt`. Pembagiannya mengikuti grup
// `delivery-material` di atas: baca `view`, tulis `material`, hapus `delete`.
//
// Catatan: `PermissionFilter` hanya membaca argumen pertama, jadi ia tidak
// dapat menyatakan kondisi ATAU. Tombol Edit di `transaction_material/material.php`
// justru ber-ATAU (`approve` ATAU `create` ATAU `material`); dengan hibah yang
// berlaku sekarang keduanya dipegang `penjahit` dan `principal`, jadi tidak ada
// peran yang terkunci.
$routes->group('dashboard/material-orders', ['namespace' => 'App\Controllers', 'filter' => 'auth'], function($routes) {
    $routes->get('/', 'MaterialOrder::index', ['as' => 'dashboard.material_orders', 'filter' => 'permission:transaction_material.view']);
    $routes->get('view/(:num)', 'MaterialOrder::view/$1', ['as' => 'dashboard.material_orders.view', 'filter' => 'permission:transaction_material.view']);
    $routes->get('edit/(:num)', 'MaterialOrder::edit/$1', ['as' => 'dashboard.material_orders.edit', 'filter' => 'permission:transaction_material.view']);
    $routes->post('update/(:num)', 'MaterialOrder::update/$1', ['as' => 'dashboard.material_orders.update', 'filter' => 'permission:transaction_material.material']);
    $routes->post('update_receive/(:num)', 'MaterialOrder::update_receive/$1', ['as' => 'dashboard.material_orders.update_receive', 'filter' => 'permission:transaction_material.material']);
    $routes->post('update-status/(:num)', 'MaterialOrder::updateStatus/$1', ['as' => 'dashboard.material_orders.updateStatus', 'filter' => 'permission:transaction_material.material']);
    $routes->post('delete/(:num)', 'MaterialOrder::delete/$1', ['as' => 'dashboard.material_orders.delete', 'filter' => 'permission:transaction_material.delete']);

    // Receipt routes
    $routes->get('create-receipt/(:num)', 'MaterialOrder::createReceipt/$1', ['as' => 'dashboard.material_orders.createReceipt', 'filter' => 'permission:transaction_material.material']);
    $routes->post('save-receipt/(:num)', 'MaterialOrder::saveReceipt/$1', ['as' => 'dashboard.material_orders.saveReceipt', 'filter' => 'permission:transaction_material.material']);
    $routes->get('view-receipt/(:num)', 'MaterialOrder::viewReceipt/$1', ['as' => 'dashboard.material_orders.viewReceipt', 'filter' => 'permission:transaction_material.view']);

    // Reports
    $routes->get('reports', 'MaterialOrder::reports', ['as' => 'dashboard.material_orders.reports', 'filter' => 'permission:transaction_material.view']);
    $routes->get('get-unit-conversions', 'MaterialOrder::getUnitConversions', ['as' => 'dashboard.material_orders.get_unit_conversions', 'filter' => 'permission:transaction_material.view']);
});

// Checkups
$routes->group('checkup', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'Checkup::create', ['as' => 'checkups.create', 'filter' => 'permission:checkups.create']);
    $routes->post('update/(:num)', 'Checkup::update/$1', ['as' => 'checkups.update']);

    // Satu jalan untuk semua tahap QC, berapa pun jumlah tahap pada alurnya
    // (§45). Rute `process` lama menunjuk method yang tidak pernah ada.
    $routes->post('confirm-stage/(:num)', 'Checkup::confirmStage/$1', ['as' => 'checkups.confirm-stage']);
    $routes->get('stage-info/(:num)', 'Checkup::stageInfo/$1', ['as' => 'checkups.stage-info']);
    $routes->get('delete/(:num)', 'Checkup::delete/$1', ['as' => 'checkups.delete', 'filter' => 'permission:checkups.delete']);
});

// Master Checkup
$routes->group('master_checkup', ['filter' => 'auth'], function($routes) {
    $routes->post('', 'MasterCheckup::create', ['as' => 'master_checkups.create', 'filter' => 'permission:master_checkups.create']);
    $routes->post('update/(:num)', 'MasterCheckup::update/$1', ['as' => 'master_checkups.update', 'filter' => 'permission:master_checkups.edit']);
    $routes->get('delete/(:num)', 'MasterCheckup::delete/$1', ['as' => 'master_checkups.delete', 'filter' => 'permission:master_checkups.delete']);
});

// Retur CRUD Routes
$routes->group('retur', [
    'filter' => 'auth'
], function($routes) {
    $routes->post('', 'Retur::create', ['as' => 'retur.create', 'filter' => 'permission:retur.create']);
    $routes->post('from-rejections', 'Retur::createFromRejections', ['as' => 'retur.from-rejections', 'filter' => 'permission:retur.create']);
    $routes->post('update/(:num)', 'Retur::update/$1', ['as' => 'retur.update', 'filter' => 'permission:retur.edit']);
    $routes->get('delete/(:num)', 'Retur::delete/$1', ['as' => 'retur.delete', 'filter' => 'permission:retur.delete']);

    // Konfirmasi menerima qty diterima per baris (§37), jadi ia POST — GET
    // tidak dapat membawa isian, dan penerimaan yang mengubah stok memang bukan
    // permintaan yang aman diulang oleh peramban.
    $routes->post('confirm/(:num)', 'Retur::confirm/$1', ['as' => 'retur.confirm', 'filter' => 'permission:retur.process']);

    // API
    $routes->get('getQuarantined', 'Retur::getQuarantined');
    $routes->get('getSubconStock', 'Retur::getSubconStock');
    $routes->get('getReturDetails', 'Retur::getReturDetails');
});

// Report Routes Group
$routes->group('report', [
    'filter' => 'auth'
], function($routes) {
    $routes->get('', 'Report::index', ['as' => 'reports.index', 'filter' => 'permission:reports.view']);
    $routes->get('detail/(:num)', 'Report::detail/$1', ['as' => 'reports.detail', 'filter' => 'permission:reports.view']);
    
    $routes->get('export', 'Report::export', ['as' => 'reports.export', 'filter' => 'permission:reports.view']);
    $routes->get('print', 'Report::print', ['as' => 'reports.print', 'filter' => 'permission:reports.view']);
    $routes->get('print/(:num)', 'Report::print/$1', ['as' => 'reports.print.detail', 'filter' => 'permission:reports.view']);
    
    // API
    $routes->get('getData', 'Report::getReportData', ['filter' => 'permission:reports.view']);
    $routes->get('getStatsByEmployee', 'Report::getStatsByEmployee', ['filter' => 'permission:reports.view']);
    $routes->get('getStatsByProduct', 'Report::getStatsByProduct', ['filter' => 'permission:reports.view']);
    $routes->get('getStatsByMachine', 'Report::getStatsByMachine', ['filter' => 'permission:reports.view']);
});

// Temuan audit C-03: seluruh rute PDF di bawah ini berada DI LUAR group
// berfilter, sehingga siapa pun tanpa login dapat meng-enumerasi ID dan
// mengunduh dokumen milik subcon mana pun — termasuk harga dan kuantitasnya.
// §5, §74, dan §109 mewajibkan otorisasi diperiksa sebelum dokumen di-stream.
//
// Filter 'auth' menutup akses anonim. Pemeriksaan KEPEMILIKAN dokumen per
// subcon menyusul bersama port CompanyScopeService.
// Additional route for manual material order creation from transaction
$routes->post('dashboard/transactions/create-material-order/(:num)', 'Transaction::createMaterialOrderManual/$1', ['as' => 'dashboard.transactions.createMaterialOrder', 'filter' => 'auth']);
$routes->get('pdf/po_fg/(:num)', 'PdfController::poFg/$1', ['as' => 'dashboard.transactions.download_po_fg', 'filter' => 'auth']);
$routes->get('pdf/po_material/(:num)', 'PdfController::poMaterial/$1', ['as' => 'dashboard.transactions.download_po_material', 'filter' => 'auth']);
$routes->get('pdf/po_gr/(:num)', 'PdfController::poGr/$1', ['as' => 'dashboard.transactions.download_po_gr', 'filter' => 'auth']);
$routes->get('pdf/download_sj_mo/(:num)', 'PdfController::download_sj_mo/$1', ['as' => 'dashboard.transactions.download_sj_mo', 'filter' => 'auth']);

// Cron endpoints (guarded by ?token=CRON_TOKEN)
$routes->get('cron/expiry-check', 'Cron::expiryCheck');

$routes->get('pdf/delivery/sj/(:num)', 'PdfController::deliverySj/$1', ['as' => 'dashboard.transactions.delivery-sj', 'filter' => 'auth']);
$routes->get('pdf/delivery/po-gr/(:num)', 'PdfController::deliveryPoGr/$1', ['as' => 'dashboard.transactions.delivery-po-gr', 'filter' => 'auth']);

$routes->get('pdf/retur/sj/(:any)/(:num)', 'PdfController::returSj/$1/$2', ['as' => 'dashboard.transactions.retur-sj', 'filter' => 'auth']);
$routes->get('pdf/retur/po-gr/(:num)', 'PdfController::returPoGr/$1', ['as' => 'dashboard.transactions.retur-po-gr', 'filter' => 'auth']);

// PO jasa. Sebelum port 34 dokumen ini sama sekali tidak punya rute: view
// menautkan langsung ke berkasnya di `public/`, sehingga tidak ada satu titik
// pun tempat kepemilikannya dapat diperiksa (§5, §109).
$routes->get('pdf/po_service/(:num)', 'PdfController::poService/$1', ['as' => 'dashboard.transactions.download_po_service', 'filter' => 'auth']);

// ── Akuntansi: Jurnal Umum ────────────────────────────────────────────────────
$routes->get('jurnal-umum', 'JurnalUmum::index', [
    'as'     => 'dashboard.jurnal_umum',
    'filter' => 'permission:jurnal_umum.view',
]);
$routes->group('jurnal-umum', ['filter' => 'auth'], function ($routes) {
    $routes->get('create', 'JurnalUmum::create', [
        'as'     => 'jurnal_umum.create',
        'filter' => 'permission:jurnal_umum.create',
    ]);
    $routes->post('store', 'JurnalUmum::store', [
        'as'     => 'jurnal_umum.store',
        'filter' => 'permission:jurnal_umum.create',
    ]);
    $routes->get('view/(:num)', 'JurnalUmum::view/$1', [
        'as'     => 'jurnal_umum.view',
        'filter' => 'permission:jurnal_umum.view',
    ]);
    $routes->get('edit/(:num)', 'JurnalUmum::edit/$1', [
        'as'     => 'jurnal_umum.edit',
        'filter' => 'permission:jurnal_umum.edit',
    ]);
    $routes->post('update/(:num)', 'JurnalUmum::update/$1', [
        'as'     => 'jurnal_umum.update',
        'filter' => 'permission:jurnal_umum.edit',
    ]);
    $routes->get('delete/(:num)', 'JurnalUmum::delete/$1', [
        'as'     => 'jurnal_umum.delete',
        'filter' => 'permission:jurnal_umum.delete',
    ]);
});

// ── Akuntansi: Buku Besar ─────────────────────────────────────────────────────
$routes->get('buku-besar', 'BukuBesar::index', [
    'as'     => 'dashboard.buku_besar',
    'filter' => 'permission:buku_besar.view',
]);

// ── Akuntansi: Jurnal Penutup ─────────────────────────────────────────────────
$routes->get('jurnal-penutup', 'JurnalPenutup::index', [
    'as'     => 'dashboard.jurnal_penutup',
    'filter' => 'permission:jurnal_penutup.view',
]);
$routes->group('jurnal-penutup', ['filter' => 'auth'], function ($routes) {
    $routes->get('view/(:num)', 'JurnalPenutup::view/$1', [
        'as'     => 'jurnal_penutup.view',
        'filter' => 'permission:jurnal_penutup.view',
    ]);
    $routes->post('generate', 'JurnalPenutup::generate', [
        'as'     => 'jurnal_penutup.generate',
        'filter' => 'permission:jurnal_penutup.generate',
    ]);
    $routes->post('confirm/(:num)', 'JurnalPenutup::confirm/$1', [
        'as'     => 'jurnal_penutup.confirm',
        'filter' => 'permission:jurnal_penutup.confirm',
    ]);
    $routes->get('delete/(:num)', 'JurnalPenutup::delete/$1', [
        'as'     => 'jurnal_penutup.delete',
        'filter' => 'permission:jurnal_penutup.generate',
    ]);
});





/*
 * Ubah-massal master data.
 *
 * Tidak ada `'filter' => 'permission:...'` di sini, dan itu disengaja: izin yang
 * berlaku berbeda per modul dan baru diketahui setelah segmennya dibaca
 * (`products.edit` untuk Products, `subcons.process` untuk keanggotaan company).
 * Pemeriksaannya dikerjakan `BulkUpdateService::assertPermitted()` — di dalam
 * mesin yang menulis, sehingga tidak ada jalur tulis yang dapat melewatinya.
 *
 * Segmen tetap (`fields`, `apply`, `link`, `unlink`) mendahului nama modul
 * supaya tidak ada rute yang saling menutupi.
 */
$routes->group('bulk-edit', ['filter' => 'auth'], function ($routes) {
    $routes->get('fields/(:segment)', 'BulkEdit::fields/$1', ['as' => 'bulk_edit.fields']);
    $routes->post('apply/(:segment)', 'BulkEdit::apply/$1', ['as' => 'bulk_edit.apply']);

    $routes->get('link/(:segment)', 'BulkEdit::linkForm/$1', ['as' => 'bulk_edit.link.form']);
    $routes->post('link/(:segment)', 'BulkEdit::link/$1', ['as' => 'bulk_edit.link']);
    $routes->post('unlink/(:segment)', 'BulkEdit::unlink/$1', ['as' => 'bulk_edit.unlink']);
});
