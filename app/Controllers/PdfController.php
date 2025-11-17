<?php

namespace App\Controllers;
use Dompdf\Dompdf;
use App\Models\ReturModel;
use App\Models\SubconModel;
use App\Models\Transactions;
use App\Models\MaterialOrderModel;
use App\Models\DeliveryProductModel;
use App\Models\MaterialOrderDetailModel;

class PdfController extends BaseController
{
    protected $transactionModel;
    protected $materialOrderModel;
    protected $materialOrderDetailModel;
    protected $subconModel;
    protected $deliveryProductModel;
    protected $returModel;

    public function __construct(){
        $this->transactionModel = new Transactions();
        $this->materialOrderModel = new MaterialOrderModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
        $this->subconModel = new SubconModel();
        $this->deliveryProductModel = new DeliveryProductModel();
        $this->returModel = new ReturModel();
    }

    public function getNumber($id, $column){
        $no = "-";
        $data_no = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_po = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_so = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_pr = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_bob = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_sj = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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

        $sjlc = "-";
        $data_sjlc = $this->transactionModel->where('status_cancel',0)->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
        foreach ($data_sjlc as $i => $value) {
            if ($value['id'] == $id) {
                $thn = date("Y",strtotime($value[$column]));
                $bln = date("m",strtotime($value[$column]));
                $tgl = date("d",strtotime($value[$column]));
                $urutan = $code_padded = str_pad($i+1, 3, '0', STR_PAD_LEFT);
                $sjlc = "SJLC".$thn.$bln.$tgl.$urutan;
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
            'sjlc' => $sjlc,
        ];
    }

    public function getNumberDelivery($id, $column){
        $no = "-";
        $data_no = $this->deliveryProductModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_po = $this->deliveryProductModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_so = $this->deliveryProductModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_pr = $this->deliveryProductModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_bob = $this->deliveryProductModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_sj = $this->deliveryProductModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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

        $sjlc = "-";
        $data_sjlc = $this->deliveryProductModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
        foreach ($data_sjlc as $i => $value) {
            if ($value['id'] == $id) {
                $thn = date("Y",strtotime($value[$column]));
                $bln = date("m",strtotime($value[$column]));
                $tgl = date("d",strtotime($value[$column]));
                $urutan = $code_padded = str_pad($i+1, 3, '0', STR_PAD_LEFT);
                $sjlc = "SJLC".$thn.$bln.$tgl.$urutan;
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
            'sjlc' => $sjlc,
        ];
    }

    public function getNumberRetur($id, $column){
        $no = "-";
        $data_no = $this->returModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_po = $this->returModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_so = $this->returModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_pr = $this->returModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_bob = $this->returModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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
        $data_sj = $this->returModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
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

        $sjlc = "-";
        $data_sjlc = $this->returModel->where('EXTRACT(YEAR FROM '.$column.')',date('Y'), false)->get()->getResultArray();
        foreach ($data_sjlc as $i => $value) {
            if ($value['id'] == $id) {
                $thn = date("Y",strtotime($value[$column]));
                $bln = date("m",strtotime($value[$column]));
                $tgl = date("d",strtotime($value[$column]));
                $urutan = $code_padded = str_pad($i+1, 3, '0', STR_PAD_LEFT);
                $sjlc = "SJLC".$thn.$bln.$tgl.$urutan;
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
            'sjlc' => $sjlc,
        ];
    }

    public function poFg($id)
    {
        $transaction = $this->transactionModel->getWithDetails($id);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($id);
        $irc = $this->subconModel->where('main',1)->first();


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
            'irc' => $irc,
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
        $transaction_no = $this->getNumber($id,'created_at');
        $irc = $this->subconModel->where('main',1)->first();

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
            'irc' => $irc,
        ];

        $html = view('pdf/po_material', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('po_material_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }

    public function download_sj_mo($id)
    {
        $transaction = $this->transactionModel->getWithDetails($id);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($id);
        $transaction_no = $this->getNumber($id,'created_at');
        $irc = $this->subconModel->where('main',1)->first();

        $data = [
            'company_name' => 'PT Subcon',
            'company_address' => 'Jl. Contoh No.1, Jakarta',
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
            'pengirim_name' => 'Subcon',
            'penerima_name' => $transaction['vendor'],
            'items' => $materialOrders,
            'total_qty' => 15,
            'transaction_no' => $transaction_no,
            'irc' => $irc,
            'transaction' => $transaction,
        ];

        $html = view('pdf/sj_mo', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('surat_jalan_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }

    public function poGr($id)
    {
        $transaction = $this->transactionModel->getWithDetails($id);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($id);
        $transaction_no = $this->getNumber($id,'created_at');
        $irc = $this->subconModel->where('main',1)->first();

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
            'irc' => $irc,
        ];

        $html = view('pdf/po_gr', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('po_material_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }

    public function deliverySj($id)
    {
        $deliveryProduct = $this->deliveryProductModel->getWithDetails($id);
        $transaction = $this->transactionModel->getWithDetails($deliveryProduct['transaction_id']);
        $transaction_no = $this->getNumberDelivery($id,'created_at');
        $irc = $this->subconModel->where('main',1)->first();

        $data = [
            'company_name' => 'PT Subcon',
            'company_address' => 'Jl. Contoh No.1, Jakarta',
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
            'pengirim_name' => 'Subcon',
            'penerima_name' => $transaction['vendor'],
            'total_qty' => 15,
            'transaction_no' => $transaction_no,
            'irc' => $irc,
            'transaction' => $transaction,
            'deliveryProduct' => $deliveryProduct
        ];

        $html = view('pdf/sj_delivery', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('surat_jalan_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }

    public function deliveryPoGr($id)
    {
        $deliveryProduct = $this->deliveryProductModel->getWithDetails($id);
        $transaction = $this->transactionModel->getWithDetails($deliveryProduct['transaction_id']);
        $transaction_no = $this->getNumberDelivery($id,'created_at');
        $irc = $this->subconModel->where('main',1)->first();

        $data = [
            'company_name' => 'PT Subcon',
            'company_address' => 'Jl. Contoh No.1, Jakarta',
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
            'pengirim_name' => 'Subcon',
            'penerima_name' => $transaction['vendor'],
            'total_qty' => 15,
            'transaction' => $transaction,
            'transaction_no' => $transaction_no,
            'irc' => $irc,
            'deliveryProduct' => $deliveryProduct
        ];

        $html = view('pdf/po_gr_delivery', $data);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('po_material_'.$data['no_surat'].'.pdf', ['Attachment' => false]);
    }
    
    public function returSj($type, $id)
    {
        switch ($type) {
            case 'transaction':
                $retur = $this->returModel->getWithDetails($id);
                
                if (!$retur) {
                    return redirect()->back()->with('error', 'Retur tidak ditemukan');
                }
                
                $transaction = $this->transactionModel->getWithDetails($retur['transaction_id']);
                $transaction_no = $this->getNumberRetur($id, 'created_at');
                $irc = $this->subconModel->where('main', 1)->first();
                
                $returDetails = [];
                foreach ($retur['details'] as $detail) {
                    $returDetails[] = [
                        'product_name' => $detail['material_name'] ?? '-',
                        'product_code' => $detail['material_code'] ?? '-',
                        'qty' => $detail['qty'] ?? 0,
                        'unit_name' => $detail['unit_name'] ?? '-'
                    ];
                }
                
                $data = [
                    'transaction_no' => $transaction_no,
                    'irc' => $irc,
                    'transaction' => $transaction,
                    'deliveryProduct' => [
                        'code' => $retur['code'],
                        'details' => $returDetails
                    ],
                    'tanggal' => $retur['date'] ?? date('Y-m-d'),
                    'ref' => $retur['code'] ?? '-',
                    'catatan' => $retur['notes'] ?? 'Barang retur dari transaksi ' . $transaction['code'],
                    'type' => $type
                ];
                
                $html = view('pdf/sj_retur', $data);
                $dompdf = new Dompdf();
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                $dompdf->stream('surat_jalan_retur_'.$retur['code'].'.pdf', ['Attachment' => false]);
                break;
                
            case 'delivery':
                $retur = $this->returModel->getWithDetails($id);
                
                if (!$retur) {
                    return redirect()->back()->with('error', 'Retur tidak ditemukan');
                }
                
                $deliveryProduct = $this->deliveryProductModel->getWithDetails($retur['delivery_product_id']);
                $transaction = $this->transactionModel->getWithDetails($deliveryProduct['transaction_id']);
                $transaction_no = $this->getNumber($deliveryProduct['transaction_id'], 'created_at');
                $irc = $this->subconModel->where('main', 1)->first();
                
                $returDetails = [];
                foreach ($retur['details'] as $detail) {
                    $returDetails[] = [
                        'product_name' => $detail['product_name'] ?? '-',
                        'product_code' => $detail['product_code'] ?? '-',
                        'qty' => $detail['qty'] ?? 0,
                        'unit_name' => $detail['unit_name'] ?? '-'
                    ];
                }
                
                $data = [
                    'transaction_no' => $transaction_no,
                    'irc' => $irc,
                    'transaction' => $transaction,
                    'deliveryProduct' => [
                        'code' => $retur['code'],
                        'details' => $returDetails
                    ],
                    'tanggal' => $retur['date'] ?? date('Y-m-d'),
                    'ref' => $deliveryProduct['code'] ?? '-',
                    'catatan' => $retur['notes'] ?? 'Barang retur dari delivery ' . $deliveryProduct['code'],
                    'type' => $type
                ];
                
                $html = view('pdf/sj_retur', $data);
                $dompdf = new Dompdf();
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                $dompdf->stream('surat_jalan_retur_'.$retur['code'].'.pdf', ['Attachment' => false]);
                break;
                
            default:
                return redirect()->back()->with('error', 'Tipe retur tidak valid');
                break;
        }
    }

    public function returPoGr($id)
    {
        $retur = $this->returModel->getWithDetails($id);
        
        if (!$retur) {
            return redirect()->back()->with('error', 'Retur tidak ditemukan');
        }
        
        if ($retur['retur_type'] === 'delivery') {
            $deliveryProduct = $this->deliveryProductModel->getWithDetails($retur['delivery_product_id']);
            $transaction = $this->transactionModel->getWithDetails($deliveryProduct['transaction_id']);
        } else {
            $transaction = $this->transactionModel->getWithDetails($retur['transaction_id']);
        }
        
        $transaction_no = $this->getNumberRetur($id, 'created_at');
        $irc = $this->subconModel->where('main', 1)->first();
        
        $data = [
            'transaction' => $transaction,
            'transaction_no' => $transaction_no,
            'irc' => $irc,
            'retur' => $retur
        ];
        
        $html = view('pdf/po_gr_retur', $data);
        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('po_gr_retur_'.$retur['code'].'.pdf', ['Attachment' => false]);
    }
}
