<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

final class ExpiryCheckService
{
    /** @var array<string, array{parent_table:string, parent_expiry_col:string, detail_table:string, detail_fk:string}> */
    private const TARGETS = [
        'main_boms' => [
            'parent_table'      => 'main_boms',
            'parent_expiry_col' => 'expired_date',
            'detail_table'      => 'main_bom_details',
            'detail_fk'         => 'main_bom_id',
        ],
        'main_pricelists' => [
            'parent_table'      => 'main_pricelists',
            'parent_expiry_col' => 'end_date',
            'detail_table'      => 'main_pricelist_details',
            'detail_fk'         => 'main_pricelist_id',
        ],
        'main_pricelist_services' => [
            'parent_table'      => 'main_pricelist_services',
            'parent_expiry_col' => 'end_date',
            'detail_table'      => 'main_pricelist_service_details',
            'detail_fk'         => 'main_pricelist_id',
        ],
    ];

    public function __construct(private readonly LoggerInterface $logger) {}

    /** @return array<string,int> Number of parent rows flipped per target. */
    public function run(): array
    {
        $db      = \Config\Database::connect();
        $today   = date('Y-m-d');
        $summary = [];

        foreach (self::TARGETS as $key => $cfg) {
            $summary[$key] = $this->flipOne($db, $today, $cfg);
        }
        return $summary;
    }

    private function flipOne(BaseConnection $db, string $today, array $cfg): int
    {
        $db->transBegin();
        try {
            $query = $db->query(
                'SELECT id FROM ' . $cfg['parent_table']
                . " WHERE status = '1' AND " . $cfg['parent_expiry_col'] . ' IS NOT NULL'
                . ' AND ' . $cfg['parent_expiry_col'] . ' < ?',
                [$today],
            );
            if ($query === false) {
                $err = $db->error();
                throw new \RuntimeException('Expiry select failed for ' . $cfg['parent_table'] . ': ' . json_encode($err));
            }
            $expired = $query->getResultArray();

            $ids = array_map(static fn (array $r): int => (int) $r['id'], $expired);
            if ($ids === []) {
                $db->transCommit();
                return 0;
            }

            $db->table($cfg['parent_table'])
                ->whereIn('id', $ids)
                ->update(['status' => '0', 'updated_at' => date('Y-m-d H:i:s')]);

            $db->table($cfg['detail_table'])
                ->whereIn($cfg['detail_fk'], $ids)
                ->update(['status' => '0', 'updated_at' => date('Y-m-d H:i:s')]);

            $db->transCommit();
            return count($ids);
        } catch (\Throwable $e) {
            $db->transRollback();
            $this->logger->error('ExpiryCheck failed', [
                'target' => $cfg['parent_table'],
                'error'  => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
