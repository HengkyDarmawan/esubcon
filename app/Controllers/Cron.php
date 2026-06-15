<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\ServiceFactory;
use CodeIgniter\HTTP\ResponseInterface;

class Cron extends BaseController
{
    public function expiryCheck(): ResponseInterface
    {
        $token    = (string) $this->request->getGet('token');
        $expected = (string) env('CRON_TOKEN');
        if ($expected === '' || ! hash_equals($expected, $token)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }
        try {
            $summary = ServiceFactory::expiryCheckService()->run();
        } catch (\Throwable $e) {
            log_message('error', 'Cron expiry-check failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Internal error']);
        }
        return $this->response->setJSON(['ok' => true, 'flipped' => $summary]);
    }
}
