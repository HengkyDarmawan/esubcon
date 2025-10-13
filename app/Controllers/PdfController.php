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

    public function getNumber($id, $column){
        $no = "-";
        $data_no = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(MONTH FROM '.$column.')',date('m'), false)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
        foreach ($data_no as $i => $value) {
            if ($value['id'] == $id) {
                $thn = date("Y",strtotime($value[$column]));
                $bln = date("m",strtotime($value[$column]));
                $tgl = date("d",strtotime($value[$column]));
                $urutan = $code_padded = str_pad($i+1, 3, '0', STR_PAD_LEFT);
                $no = "NO".$thn.$bln.$tgl.$urutan;
                break;
            }
        }

        $po = "-";
        $data_po = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(MONTH FROM '.$column.')',date('m'), false)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
        foreach ($data_po as $i => $value) {
            if ($value['id'] == $id) {
                $thn = date("Y",strtotime($value[$column]));
                $bln = date("m",strtotime($value[$column]));
                $tgl = date("d",strtotime($value[$column]));
                $urutan = $code_padded = str_pad($i+1, 3, '0', STR_PAD_LEFT);
                $po = "PO".$thn.$bln.$tgl.$urutan;
                break;
            }
        }

        $so = "-";
        $data_so = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(MONTH FROM '.$column.')',date('m'), false)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
        foreach ($data_so as $i => $value) {
            if ($value['id'] == $id) {
                $thn = date("Y",strtotime($value[$column]));
                $bln = date("m",strtotime($value[$column]));
                $tgl = date("d",strtotime($value[$column]));
                $urutan = $code_padded = str_pad($i+1, 3, '0', STR_PAD_LEFT);
                $so = "SO".$thn.$bln.$tgl.$urutan;
                break;
            }
        }

        $pr = "-";
        $data_pr = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(MONTH FROM '.$column.')',date('m'), false)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
        foreach ($data_pr as $i => $value) {
            if ($value['id'] == $id) {
                $thn = date("Y",strtotime($value[$column]));
                $bln = date("m",strtotime($value[$column]));
                $tgl = date("d",strtotime($value[$column]));
                $urutan = $code_padded = str_pad($i+1, 3, '0', STR_PAD_LEFT);
                $pr = "PR".$thn.$bln.$tgl.$urutan;
                break;
            }
        }

        $bob = "-";
        $data_bob = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(MONTH FROM '.$column.')',date('m'), false)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
        foreach ($data_bob as $i => $value) {
            if ($value['id'] == $id) {
                $thn = date("Y",strtotime($value[$column]));
                $bln = date("m",strtotime($value[$column]));
                $tgl = date("d",strtotime($value[$column]));
                $urutan = $code_padded = str_pad($i+1, 3, '0', STR_PAD_LEFT);
                $bob = "BOB".$thn.$bln.$tgl.$urutan;
                break;
            }
        }

        $sj = "-";
        $data_sj = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(MONTH FROM '.$column.')',date('m'), false)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
        foreach ($data_sj as $i => $value) {
            if ($value['id'] == $id) {
                $thn = date("Y",strtotime($value[$column]));
                $bln = date("m",strtotime($value[$column]));
                $tgl = date("d",strtotime($value[$column]));
                $urutan = $code_padded = str_pad($i+1, 3, '0', STR_PAD_LEFT);
                $sj = "SJ".$thn.$bln.$tgl.$urutan;
                break;
            }
        }

        return [
            'no' => $no,
            'po' => $po,
            'so' => $so,
            'pr' => $pr,
            'bob' => $bob,
            'sj' => $sj,
        ];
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

        $transaction_no = $this->getNumber($id,'created_at');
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
            'transaction_no' => $transaction_no,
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
        $transaction_no = $this->getNumber($id,'confirm_po_material_subcon_at');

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
            'transaction_no' => $transaction_no,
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
        $transaction_no = $this->getNumber($id,'finished_irc_at');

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
            'transaction_no' => $transaction_no,
        ];

        $html = view('pdf/po_gr', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('po_material_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }
}
