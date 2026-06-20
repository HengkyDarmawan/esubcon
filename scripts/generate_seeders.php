<?php
// ponytail: dev tool, jalankan ulang saat data live berubah -> regenerasi semua seeder dari DB.
// Usage: php scripts/generate_seeders.php
// Membaca DB live (kredensial dari .env) dan menulis ulang app/Database/Seeds/*Seeder.php.

$root  = dirname(__DIR__);
$seeds = $root . '/app/Database/Seeds';

// --- baca kredensial dari .env ---
$env = [];
foreach (file($root . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if ($line[0] === '#' || strpos($line, '=') === false) continue;
    [$k, $v] = array_map('trim', explode('=', $line, 2));
    $env[$k] = $v;
}
$host = $env['database.default.hostname'] ?? 'localhost';
$port = $env['database.default.port'] ?? '5432';
$name = $env['database.default.database'] ?? 'db_subcont';
$user = $env['database.default.username'] ?? 'postgres';
$pass = $env['database.default.password'] ?? '';

$pdo = new PDO("pgsql:host=$host;port=$port;dbname=$name", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// tabel => NamaSeederClass, dalam urutan FK-dependency (dipakai juga untuk DatabaseSeeder).
$map = [
    'units'                          => 'UnitsSeeder',
    'roles'                          => 'RolesSeeder',
    'master_checkups'                => 'MasterCheckupsSeeder',
    'menus'                          => 'MenusSeeder',
    'menu_categories'                => 'MenuCategoriesSeeder',
    'menu_category_details'          => 'MenuCategoryDetailsSeeder',
    'permissions'                    => 'PermissionsSeeder',
    'subcons'                        => 'SubconsSeeder',
    'employees'                      => 'EmployeesSeeder',
    'machines'                       => 'MachinesSeeder',
    'services'                       => 'ServicesSeeder',
    'users'                          => 'UsersSeeder',
    'role_permissions'               => 'RolePermissionsSeeder',
    'subcon_users'                   => 'SubconUsersSeeder',
    'unit_conversions'               => 'UnitConversionsSeeder',
    'main_products'                  => 'MainProductsSeeder',
    'materials'                      => 'MaterialsSeeder',
    'products'                       => 'ProductsSeeder',
    'second_products'                => 'SecondProductsSeeder',
    'boms'                           => 'BomsSeeder',
    'main_boms'                      => 'MainBomsSeeder',
    'main_bom_details'               => 'MainBomDetailsSeeder',
    'main_pricelists'                => 'MainPricelistsSeeder',
    'main_pricelist_details'         => 'MainPricelistDetailsSeeder',
    'main_pricelist_services'        => 'MainPricelistServicesSeeder',
    'main_pricelist_service_details' => 'MainPricelistServiceDetailsSeeder',
    'main_product_details'           => 'MainProductDetailsSeeder',
    'pricelists'                     => 'PricelistsSeeder',
    'material_orders'                => 'MaterialOrdersSeeder',
    'material_order_details'         => 'MaterialOrderDetailsSeeder',
    'transactions'                   => 'TransactionsSeeder',
    'transaction_details'            => 'TransactionDetailsSeeder',
    // --- tabel tanpa seeder sebelumnya (urutan FK) ---
    'delivery_products'              => 'DeliveryProductsSeeder',
    'delivery_product_details'       => 'DeliveryProductDetailsSeeder',
    'delivery_materials'             => 'DeliveryMaterialsSeeder',
    'delivery_material_details'      => 'DeliveryMaterialDetailsSeeder',
    'returs'                         => 'RetursSeeder',
    'retur_details'                  => 'ReturDetailsSeeder',
    'purchase_orders'                => 'PurchaseOrdersSeeder',
    'purchase_order_details'         => 'PurchaseOrderDetailsSeeder',
    'material_receipts'              => 'MaterialReceiptsSeeder',
    'material_receipt_details'       => 'MaterialReceiptDetailsSeeder',
    'transaction_reports'            => 'TransactionReportsSeeder',
    // ---
    'material_transactions'          => 'MaterialTransactionsSeeder',
    'product_transactions'           => 'ProductTransactionsSeeder',
    'checkups'                       => 'CheckupsSeeder',
    'ng_checkups'                    => 'NgCheckupsSeeder',
    'finish_goods'                   => 'FinishGoodsSeeder',
    'stock_reservations'             => 'StockReservationsSeeder',
    'login_attempts'                 => 'LoginAttemptsSeeder',
    'log_histories'                  => 'LogHistoriesSeeder',
];

// kolom boolean per tabel (untuk render true/false).
$boolCols = [];
$bstmt = $pdo->query("
    SELECT table_name, column_name FROM information_schema.columns
    WHERE table_schema='public' AND data_type='boolean'");
foreach ($bstmt as $r) {
    $boolCols[$r['table_name']][$r['column_name']] = true;
}

function render_value($val, bool $isBool): string
{
    if ($val === null) return 'null';
    if ($isBool)       return ($val === 't' || $val === true || $val === '1') ? 'true' : 'false';
    return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], (string) $val) . "'";
}

$generated = [];
foreach ($map as $table => $class) {
    $rows = $pdo->query("SELECT * FROM public.\"$table\" ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $bcols = $boolCols[$table] ?? [];

    $rowsPhp = '';
    foreach ($rows as $row) {
        $rowsPhp .= "            [\n";
        foreach ($row as $col => $val) {
            $rowsPhp .= "                '$col' => " . render_value($val, isset($bcols[$col])) . ",\n";
        }
        $rowsPhp .= "            ],\n";
    }

    $insert = $rows
        ? "        \$this->db->table('$table')->insertBatch(\$data);\n\n"
        : "        // ponytail: tabel kosong di DB live saat generate\n";

    $php = <<<PHP
<?php

namespace App\\Database\\Seeds;

use CodeIgniter\\Database\\Seeder;

class $class extends Seeder
{
    public function run()
    {
        \$data = [
$rowsPhp        ];

$insert        // Reset sequence so subsequent inserts continue past seeded ids
        \$this->db->query("SELECT setval(pg_get_serial_sequence('public.$table','id'), COALESCE((SELECT MAX(id) FROM public.$table), 1))");
    }
}

PHP;

    file_put_contents("$seeds/$class.php", $php);
    $generated[] = sprintf('%-34s %4d rows -> %s.php', $table, count($rows), $class);
}

// --- tulis ulang DatabaseSeeder dengan urutan yang sama ---
$list = '';
foreach ($map as $class) $list .= "            '$class',\n";
$dbSeeder = <<<PHP
<?php

namespace App\\Database\\Seeds;

use CodeIgniter\\Database\\Seeder;

/**
 * Master seeder. Calls every table seeder in FK dependency order.
 * Run with: php spark db:seed DatabaseSeeder
 * Regenerate seeders with: php scripts/generate_seeders.php
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        \$seeders = [
$list        ];

        foreach (\$seeders as \$seeder) {
            \$this->call(\$seeder);
        }
    }
}

PHP;
file_put_contents("$seeds/DatabaseSeeder.php", $dbSeeder);

echo implode("\n", $generated) . "\n";
echo "\nDatabaseSeeder.php updated (" . count($map) . " seeders).\n";
