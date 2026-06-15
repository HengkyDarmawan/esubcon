<?php

declare(strict_types=1);

namespace App\Commands;

use App\Support\ServiceFactory;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CheckExpiry extends BaseCommand
{
    protected $group       = 'Scheduler';
    protected $name        = 'expiry:check';
    protected $description = 'Flip status to 0 for main_boms / main_pricelists / main_pricelist_services (+ details) that have expired.';

    public function run(array $params)
    {
        $summary = ServiceFactory::expiryCheckService()->run();
        foreach ($summary as $target => $count) {
            CLI::write(sprintf('%-25s : %d row(s) flipped', $target, $count), 'green');
        }
    }
}
