<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Master seeder. Calls every table seeder in FK dependency order.
 * Run with: php spark db:seed DatabaseSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $seeders = [
            'UnitsSeeder',
            'RolesSeeder',
            'MasterCheckupsSeeder',
            'MenusSeeder',
            'MenuCategoriesSeeder',
            'MenuCategoryDetailsSeeder',
            'PermissionsSeeder',
            'SubconsSeeder',
            'EmployeesSeeder',
            'MachinesSeeder',
            'ServicesSeeder',
            'UsersSeeder',
            'RolePermissionsSeeder',
            'SubconUsersSeeder',
            'UnitConversionsSeeder',
            'MainProductsSeeder',
            'MaterialsSeeder',
            'ProductsSeeder',
            'SecondProductsSeeder',
            'BomsSeeder',
            'MainBomsSeeder',
            'MainBomDetailsSeeder',
            'MainPricelistsSeeder',
            'MainPricelistDetailsSeeder',
            'MainPricelistServicesSeeder',
            'MainPricelistServiceDetailsSeeder',
            'MainProductDetailsSeeder',
            'PricelistsSeeder',
            'MaterialOrdersSeeder',
            'MaterialOrderDetailsSeeder',
            'TransactionsSeeder',
            'TransactionDetailsSeeder',
            'MaterialTransactionsSeeder',
            'ProductTransactionsSeeder',
            'CheckupsSeeder',
            'NgCheckupsSeeder',
            'StockReservationsSeeder',
            'LoginAttemptsSeeder',
            'LogHistoriesSeeder',
        ];

        foreach ($seeders as $seeder) {
            $this->call($seeder);
        }
    }
}
