<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Enums\LogAction;
use CodeIgniter\Database\Seeder;

/**
 * Riwayat aktivitas lama: `log_histories` dan `login_attempts`.
 *
 * ---------------------------------------------------------------------------
 * `audit_logs` SENGAJA TIDAK DISENTUH DI SINI
 *
 * Tabel itu sudah terisi sendiri sepanjang seeder-seeder sebelumnya: setiap
 * `MaterialRequestService::approve()`, `QualityControlService::recordStage()`,
 * `FgReceiptService::decideDisposition()`, dan `ReturService::confirm()`
 * memanggil `AuditService::record()` di ujungnya. Menambahkan baris karangan ke
 * `audit_logs` justru akan merusak nilainya: jejak audit yang memuat kejadian
 * yang tidak pernah terjadi tidak lagi dapat dipercaya untuk kejadian yang
 * benar-benar terjadi.
 *
 * `log_histories` berbeda — ia riwayat generasi lama yang ditulis controller
 * secara ad hoc, bukan hasil satu service. Karena itu ia memang perlu diisi
 * agar layar Log History punya sesuatu untuk ditampilkan.
 * ---------------------------------------------------------------------------
 *
 * `login_attempts` diisi dua macam: satu percobaan gagal yang masih berjalan dan
 * satu yang sudah mencapai ambang penguncian, supaya perilaku pembatasan login
 * dapat diamati tanpa harus salah memasukkan sandi berkali-kali.
 */
final class DemoAuditTrailSeeder extends Seeder
{
    use DemoSeedTrait;

    /** [username, aksi, tabel, hari] */
    private const HISTORY = [
        ['superadmin',    LogAction::LOGIN,   'users',             5],
        ['principal.irc', LogAction::LOGIN,   'users',            20],
        ['principal.irc', LogAction::CREATE,  'transactions',     20],
        ['principal.irc', LogAction::IMPORT,  'transaction_details', 21],
        ['subcon.wki',    LogAction::CREATE,  'material_requests', 30],
        ['principal.irc', LogAction::APPROVE, 'material_requests', 31],
        ['principal.irc', LogAction::CREATE,  'material_orders',   32],
        ['subcon.wki',    LogAction::CREATE,  'checkups',          50],
        ['qc1.wki',       LogAction::UPDATE,  'checkups',          51],
        ['qc2.wki',       LogAction::UPDATE,  'checkups',          52],
        ['subcon.wki',    LogAction::CREATE,  'delivery_products', 70],
        ['principal.irc', LogAction::UPDATE,  'delivery_products', 71],
        ['principal.irc', LogAction::REJECT,  'fg_rejections',     72],
        ['principal.irc', LogAction::EXPORT,  'transactions',      80],
        ['subcon.nexa',   LogAction::LOGOUT,  'users',             82],
    ];

    public function run(): void
    {
        if ($this->db->table('log_histories')->where('table', 'material_requests')->countAllResults() > 0) {
            return;
        }

        foreach (self::HISTORY as [$username, $action, $table, $day]) {
            $this->db->table('log_histories')->insert([
                'user_id' => $this->idOf('users', ['username' => $username]),
                'action'  => $action->value,
                // `table` adalah kata kunci SQL; di skema ini kolomnya memang
                // bernama demikian dan sudah dikutip sejak `InitialSchema`.
                'table'      => $table,
                'created_at' => DemoScenario::dayTime($day),
                'updated_at' => DemoScenario::dayTime($day),
            ]);
        }

        $this->seedLoginAttempts();
    }

    /**
     * Percobaan login yang gagal.
     *
     * Satu alamat masih di bawah ambang, satu sudah melewatinya — keduanya
     * diperlukan supaya batas penguncian dapat diamati dari kedua sisinya.
     */
    private function seedLoginAttempts(): void
    {
        $rows = [
            ['192.168.10.24', 'subcon.wki@demo.test',  2, 4],
            ['192.168.10.77', 'qc1.nexa@demo.test',    5, 2],
        ];

        foreach ($rows as [$ip, $email, $attempts, $daysAgo]) {
            $this->upsert('login_attempts', ['ip_address' => $ip, 'email' => $email], [
                'attempts'        => $attempts,
                'last_attempt_at' => date('Y-m-d H:i:s', strtotime(sprintf('-%d days', $daysAgo))),
            ]);
        }
    }
}
