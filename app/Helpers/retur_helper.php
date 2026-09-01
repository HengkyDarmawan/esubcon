<?php

/**
 * Bantuan tampilan untuk retur (AUDIT_AND_REFACTOR.md §34, §35, §37, §64).
 *
 * Empat fungsi lama dihapus karena membaca bentuk yang sudah tidak ada:
 *
 *   - `get_retur_type_badge()` dan bagian `retur_type` pada `get_retur_summary()`
 *     memakai kolom `retur_type`, yang menyebut ASAL DOKUMEN, bukan arah barang.
 *     Penggantinya `get_retur_direction_badge()`, yang menyebut arahnya.
 *   - `validate_retur_stock()` membaca `ProductModel` dan membandingkan
 *     `quantity` sendiri. Kecukupan stok kini dijaga `InventoryService` saat
 *     mutasinya diposting — pemeriksaan kedua yang membaca tabel berbeda hanya
 *     akan berbeda pendapat dengan yang menentukan.
 *   - `generate_retur_invoice_html()` bercabang pada `retur_type` untuk memilih
 *     `material_name` atau `product_name`; barisnya kini selalu punya
 *     `product_name`.
 *
 * Keempatnya tidak dipanggil dari mana pun. Membiarkannya berarti meninggalkan
 * kode yang tampak berlaku tetapi pasti gagal saat pertama kali dipakai.
 */

if (!function_exists('get_retur_status_badge')) {
    function get_retur_status_badge($status)
    {
        $badges = [
            'draft'   => '<span class="badge badge-warning">Draft</span>',
            'confirm' => '<span class="badge badge-success">Dikonfirmasi</span>',
        ];

        return $badges[$status] ?? '<span class="badge badge-secondary">Tidak diketahui</span>';
    }
}

if (!function_exists('get_retur_direction_badge')) {
    function get_retur_direction_badge($direction)
    {
        $badges = [
            'MATERIAL_TO_IRC' => '<span class="badge badge-info">Material &rarr; IRC</span>',
            'FG_TO_SUBCON'    => '<span class="badge badge-danger">Barang Jadi &rarr; Subcon</span>',
        ];

        return $badges[$direction] ?? '<span class="badge badge-secondary">Tidak diketahui</span>';
    }
}

if (!function_exists('format_retur_date')) {
    function format_retur_date($date)
    {
        if (empty($date)) {
            return '-';
        }

        $timestamp = strtotime($date);
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $day = date('d', $timestamp);
        $month = $months[(int)date('m', $timestamp)];
        $year = date('Y', $timestamp);

        return "$day $month $year";
    }
}

if (!function_exists('can_edit_retur')) {
    function can_edit_retur($retur)
    {
        // §66: yang sudah dikonfirmasi tidak disunting; koreksinya lewat retur
        // baru, agar kejadian aslinya tetap terbaca.
        return $retur['status'] === 'draft' && user_permission('retur.edit');
    }
}

if (!function_exists('can_delete_retur')) {
    function can_delete_retur($retur)
    {
        return $retur['status'] === 'draft' && user_permission('retur.delete');
    }
}

if (!function_exists('can_confirm_retur')) {
    function can_confirm_retur($retur)
    {
        return $retur['status'] === 'draft' && user_permission('retur.process');
    }
}

if (!function_exists('get_retur_summary')) {
    function get_retur_summary()
    {
        $returModel = new \App\Models\ReturModel();

        return [
            'total'         => $returModel->countAll(),
            'draft'         => $returModel->where('status', 'draft')->countAllResults(false),
            'confirm'       => $returModel->where('status', 'confirm')->countAllResults(false),
            'material'      => $returModel->where('direction', 'MATERIAL_TO_IRC')->countAllResults(false),
            'finished_good' => $returModel->where('direction', 'FG_TO_SUBCON')->countAllResults(false),
        ];
    }
}

if (!function_exists('calculate_retur_total_qty')) {
    function calculate_retur_total_qty($details)
    {
        $total = 0;
        foreach ($details as $detail) {
            $total += (float)$detail['qty'];
        }
        return $total;
    }
}

if (!function_exists('log_retur_activity')) {
    function log_retur_activity($returId, $action, $description = '')
    {
        $db = \Config\Database::connect();

        $data = [
            'module' => 'retur',
            'module_id' => $returId,
            'action' => $action,
            'description' => $description,
            'user_id' => session()->get('user_id'),
            'ip_address' => \CodeIgniter\HTTP\IncomingRequest::class,
            'created_at' => date('Y-m-d H:i:s')
        ];

        try {
            $db->table('activity_logs')->insert($data);
        } catch (\Exception $e) {
            log_message('error', 'Failed to log retur activity: ' . $e->getMessage());
        }
    }
}
