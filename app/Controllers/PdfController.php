<?php

namespace App\Controllers;
use Dompdf\Dompdf;
use App\Models\Transactions;
use App\Models\MaterialOrderModel;
use App\Models\MaterialOrderDetailModel;

class PdfController extends BaseController
{
    protected $transactionModel;
    protected $materialOrderModel;
    protected $materialOrderDetailModel;

    public function __construct(){
        $this->transactionModel = new Transactions();
        $this->materialOrderModel = new MaterialOrderModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
    }

    public function suratJalan($id)
    {
        $transaction = $this->transactionModel->getWithDetails($id);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($id);
        // echo json_encode($materialOrders);die;

        $data = [
            'company_name' => 'PT Subcon',
            'company_address' => 'Jl. Contoh No.1, Jakarta',
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
            'pengirim_name' => 'Subcon',
            'penerima_name' => $transaction['vendor'],
            'items' => $materialOrders,
            'total_qty' => 15,
        ];

        $html = view('pdf/surat_jalan', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('surat_jalan_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }

    public function poFg($id)
    {
        $transaction = $this->transactionModel->getWithDetails($id);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($id);


        // Hitung FG
        $globalStock = [];
        foreach ($transaction['details'] as $detail) {
            foreach ($detail['boms'] as $idx => $mat) {
                if (!isset($globalStock[$idx])) {
                    $globalStock[$idx] = $mat['material_quantity_real'];
                } else {
                    $globalStock[$idx] += $mat['material_quantity_real'];
                }
            }
        }

        $products = [];
        $materials = [];
        foreach ($transaction['details'] as $index => $detail):
            $main_shortage = (($detail['product'] ? $detail['product']['quantity'] : 0) - $detail['qty']);
            if ($main_shortage != $detail['qty']) {
                array_push($products, [
                    'product' => $detail['product'],
                    'qty' => ($main_shortage > 0) ? $detail['qty'] : $detail['qty']+$main_shortage ,
                ]);
            }
            foreach ($detail['boms'] as $index_bom => $material):
                $available_before = $globalStock[$index_bom];

                $needed = ($detail['product']['quantity'] - $detail['qty']) * $material['material_quantity'];

                $shortage = 0;
                $available_after = $available_before;

                if ($needed > 0) {
                    if ($needed <= $available_before) {
                        $available_after = $available_before - $needed;
                    } else {
                        $shortage = $needed - $available_before;
                        $available_after = 0;
                    }
                }

                if ($main_shortage < 0) {
                    array_push($materials, [
                        'material' => $material,
                        'qty' => ($available_before < ($needed*-1)) ? $available_before : ($needed*-1) ,
                    ]);
                }

                $globalStock[$index_bom] = $available_after;

            endforeach;
        endforeach;

        $data = [
            'company_name' => 'PT Subcon',
            'company_address' => 'Jl. Contoh No.1, Jakarta',
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
            'pengirim_name' => 'Subcon',
            'penerima_name' => $transaction['vendor'],
            'transaction' => $transaction,
            'items' => $materialOrders,
            'total_qty' => 15,
            'products' => $products,
            'materials' => $materials,
        ];
        // echo json_encode($transaction);die;

        $html = view('pdf/po_fg', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('po_fg_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }

    public function poMaterial($id)
    {
        $transaction = $this->transactionModel->getWithDetails($id);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($id);
        // echo json_encode($materialOrders);die;

        $data = [
            'company_name' => 'PT Subcon',
            'company_address' => 'Jl. Contoh No.1, Jakarta',
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
            'pengirim_name' => 'Subcon',
            'penerima_name' => $transaction['vendor'],
            'items' => $materialOrders,
            'total_qty' => 15,
            'transaction' => $transaction,
        ];

        $html = view('pdf/po_material', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('po_material_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }

    public function poGr($id)
    {
        $transaction = $this->transactionModel->getWithDetails($id);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($id);
        // echo json_encode($materialOrders);die;

        $data = [
            'company_name' => 'PT Subcon',
            'company_address' => 'Jl. Contoh No.1, Jakarta',
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
            'pengirim_name' => 'Subcon',
            'penerima_name' => $transaction['vendor'],
            'items' => $materialOrders,
            'total_qty' => 15,
            'transaction' => $transaction,
        ];

        $html = view('pdf/po_gr', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('po_material_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }
}
