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
        ];

        $html = view('pdf/po_gr', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('po_material_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }
}
