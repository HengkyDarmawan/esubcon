<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\MigrationRunner;
use Config\Migrations as MigrationsConfig;

/**
 * Menjalankan migration pada database test (`subcon_b_test`).
 *
 * `php spark migrate -g tests` TIDAK melakukan itu, dan diamnya berbahaya:
 * `service('migrations')` memakai koneksi group **default**, sedangkan `-g`
 * hanya mengganti nama group untuk penyaringan riwayat. Riwayat pun dibaca dari
 * database kerja, disaring ke group `tests`, dan hasilnya kosong — sehingga
 * runner menyimpulkan "belum ada migration sama sekali" lalu menjalankan
 * SELURUHNYA, dari `InitialSchema`, **terhadap database kerja**. Yang
 * menyelamatkan keadaan hanyalah kegagalan di migration pertama.
 *
 * Perintah ini membuat runner-nya sendiri dengan koneksi group `tests`, jadi
 * yang dibaca maupun yang ditulis benar-benar database test.
 *
 * Dipakai setiap kali ada migration baru, sebelum menjalankan PHPUnit — test
 * berjalan dengan `$migrate = false` supaya suite tidak membangun ulang skema
 * pada setiap kelas.
 */
final class MigrateTests extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:tests';
    protected $description = 'Jalankan migration yang belum dijalankan pada database test.';

    public function run(array $params): void
    {
        $runner = new MigrationRunner(config(MigrationsConfig::class), 'tests');

        $before = count($runner->getHistory('tests'));

        $runner->latest('tests');

        $after = count($runner->getHistory('tests'));

        foreach ($runner->getCliMessages() as $message) {
            CLI::write($message);
        }

        CLI::write(sprintf('Database test: %d migration dijalankan.', $after - $before), 'green');
    }
}
