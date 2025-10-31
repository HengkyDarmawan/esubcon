<?php

if (!function_exists('get_retur_status_badge')) {
    function get_retur_status_badge($status)
    {
        $badges = [
            'pending' => '<span class="badge badge-warning">Pending</span>',
            'approved' => '<span class="badge badge-success">Approved</span>',
            'rejected' => '<span class="badge badge-danger">Rejected</span>'
        ];

        return $badges[$status] ?? '<span class="badge badge-secondary">Unknown</span>';
    }
}

if (!function_exists('get_retur_type_badge')) {
    function get_retur_type_badge($type)
    {
        $badges = [
            'transaction' => '<span class="badge badge-info">Transaction</span>',
            'delivery' => '<span class="badge badge-warning">Delivery</span>'
        ];

        return $badges[$type] ?? '<span class="badge badge-secondary">Unknown</span>';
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
        return $retur['status'] === 'pending' && user_permission('returs.edit');
    }
}

if (!function_exists('can_delete_retur')) {
    function can_delete_retur($retur)
    {
        return $retur['status'] === 'pending' && user_permission('returs.delete');
    }
}

if (!function_exists('can_approve_retur')) {
    function can_approve_retur($retur)
    {
        return $retur['status'] === 'pending' && user_permission('returs.approve');
    }
}

if (!function_exists('get_retur_summary')) {
    function get_retur_summary()
    {
        $returModel = new \App\Models\ReturModel();
        
        return [
            'total' => $returModel->countAll(),
            'pending' => $returModel->where('status', 'pending')->countAllResults(false),
            'approved' => $returModel->where('status', 'approved')->countAllResults(false),
            'rejected' => $returModel->where('status', 'rejected')->countAllResults(false),
            'transaction_type' => $returModel->where('retur_type', 'transaction')->countAllResults(false),
            'delivery_type' => $returModel->where('retur_type', 'delivery')->countAllResults(false)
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

if (!function_exists('validate_retur_stock')) {
    function validate_retur_stock($retur)
    {
        if ($retur['retur_type'] === 'transaction') {
            return ['valid' => true, 'message' => ''];
        }

        $productModel = new \App\Models\ProductModel();
        
        foreach ($retur['details'] as $detail) {
            $product = $productModel->find($detail['product_id']);
            
            if (!$product || $product['quantity'] < $detail['qty']) {
                return [
                    'valid' => false,
                    'message' => "Insufficient stock for product: " . ($product['name'] ?? 'Unknown')
                ];
            }
        }

        return ['valid' => true, 'message' => ''];
    }
}

if (!function_exists('generate_retur_invoice_html')) {
    function generate_retur_invoice_html($retur)
    {
        $html = '<div class="invoice-container">';
        $html .= '<div class="invoice-header text-center mb-4">';
        $html .= '<h2>RETUR INVOICE</h2>';
        $html .= '<p class="text-muted">Code: ' . esc($retur['code']) . '</p>';
        $html .= '</div>';
        
        $html .= '<div class="invoice-info row mb-4">';
        $html .= '<div class="col-md-6">';
        $html .= '<h6>Retur Information</h6>';
        $html .= '<table class="table table-sm table-borderless">';
        $html .= '<tr><td>Date</td><td>: ' . format_retur_date($retur['date']) . '</td></tr>';
        $html .= '<tr><td>Type</td><td>: ' . get_retur_type_badge($retur['retur_type']) . '</td></tr>';
        $html .= '<tr><td>Status</td><td>: ' . get_retur_status_badge($retur['status']) . '</td></tr>';
        $html .= '</table>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<div class="invoice-items">';
        $html .= '<h6>Items</h6>';
        $html .= '<table class="table table-bordered">';
        $html .= '<thead><tr><th>#</th><th>Item</th><th>Quantity</th><th>Reason</th></tr></thead>';
        $html .= '<tbody>';
        
        $counter = 1;
        foreach ($retur['details'] as $detail) {
            $itemName = $retur['retur_type'] === 'transaction' 
                ? $detail['material_name'] 
                : $detail['product_name'];
            
            $html .= '<tr>';
            $html .= '<td>' . $counter++ . '</td>';
            $html .= '<td>' . esc($itemName) . '</td>';
            $html .= '<td>' . number_format($detail['qty'], 2) . ' ' . esc($detail['unit_name']) . '</td>';
            $html .= '<td>' . esc($detail['reason'] ?? '-') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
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