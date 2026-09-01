<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CheckAkuntansiPerms extends BaseCommand
{
    protected $group       = 'custom';
    protected $name        = 'check:akuntansi-perms';
    protected $description = 'Cek permission akuntansi untuk user tertentu';
    protected $usage       = 'check:akuntansi-perms [email]';
    protected $arguments   = ['email' => 'Email user (default: admin@gmail.com)'];
    protected $options     = [];

    public function run(array $params)
    {
        $email = $params[0] ?? 'admin@gmail.com';
        $db    = \Config\Database::connect();

        $user = $db->table('users')->where('email', $email)->get()->getRowArray();
        if (! $user) {
            CLI::error("User {$email} tidak ditemukan.");
            return;
        }

        CLI::write("User    : {$user['username']} ({$user['email']})", 'green');
        CLI::write("Role ID : {$user['role_id']}", 'cyan');

        $role = $db->table('roles')->where('id', $user['role_id'])->get()->getRowArray();
        CLI::write("Role    : " . ($role['name'] ?? '-'), 'cyan');
        CLI::write('');

        $menuCodes = ['jurnal_umum', 'buku_besar', 'jurnal_penutup'];
        $menus     = $db->table('menus')->whereIn('code', $menuCodes)->get()->getResultArray();

        foreach ($menus as $menu) {
            CLI::write("[{$menu['code']}] {$menu['name']}", 'yellow');
            $perms = $db->table('permissions')->where('menu_id', $menu['id'])->get()->getResultArray();

            foreach ($perms as $perm) {
                $assigned = $db->table('role_permissions')
                    ->where('role_id', $user['role_id'])
                    ->where('permission_id', $perm['id'])
                    ->countAllResults() > 0;

                $label = $assigned ? CLI::color('✓ ASSIGNED', 'green') : CLI::color('✗ MISSING', 'red');
                CLI::write("  perm #{$perm['id']} [{$perm['name']}]: {$label}");
            }
            CLI::write('');
        }
    }
}
