<?php

use App\Models\LogHistoryModel;

if (!function_exists('addLogHistory')) {
    function addLogHistory(int $userId, string $action, string $table): bool
    {
        try {
            $logModel = new LogHistoryModel();
            return $logModel->insert([
                'user_id'   => $userId,
                'action'    => strtoupper($action),
                'table'     => $table,
                'created_at'=> date('Y-m-d H:i:s')
            ]) !== false;
        } catch (\Throwable $th) {
            log_message('error', 'Gagal menambahkan log history: ' . $th->getMessage());
            return false;
        }
    }
}
