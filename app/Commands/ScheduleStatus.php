<?php

declare(strict_types=1);

namespace App\Commands;

use App\Support\ServiceFactory;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Daur hidup schedule menurut §19 (AUDIT_AND_REFACTOR.md §19, §70, §121).
 *
 * Statusnya diturunkan dari kejadian, bukan dibaca dari kolom — sehingga
 * perintah ini juga menjadi cara memeriksa bahwa penurunannya masuk akal
 * terhadap data yang sesungguhnya.
 */
final class ScheduleStatus extends BaseCommand
{
    protected $group       = 'Schedule';
    protected $name        = 'schedule:status';
    protected $description = 'Daur hidup setiap schedule (§19), diturunkan dari kejadian.';

    public function run(array $params): void
    {
        $rows = db_connect()->table('transactions')
            ->select('id, code, status_sj, status_cancel')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        if ($rows === []) {
            CLI::write('Belum ada schedule.', 'yellow');

            return;
        }

        $lifecycle = ServiceFactory::scheduleLifecycleService();
        $table     = [];
        $open      = 0;

        foreach ($rows as $row) {
            $status = $lifecycle->statusOf((int) $row['id']);

            if ($status->isOpen()) {
                $open++;
            }

            $table[] = [
                $row['id'],
                $row['code'],
                $status->value,
                $status->label(),
                // Kolom lama ikut ditampilkan supaya penurunannya dapat
                // dibandingkan dengan penanda fase yang ada (§146).
                'sj=' . $row['status_sj'] . ' cancel=' . $row['status_cancel'],
            ];
        }

        CLI::table($table, ['ID', 'Kode', 'Status', 'Keterangan', 'Kolom lama']);

        CLI::newLine();
        CLI::write(sprintf('%d dari %d schedule masih menuntut pekerjaan.', $open, count($rows)), 'white');
        CLI::write('Status diturunkan dari kejadian (§70) — tidak ada kolom status kedelapan.', 'white');
    }
}
