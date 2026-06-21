<?php

namespace App\Controllers;
use Dompdf\Dompdf;
use App\Models\ReturModel;
use App\Models\SubconModel;
use App\Models\Transactions;
use App\Models\MaterialOrderModel;
use App\Models\DeliveryProductModel;
use App\Models\MaterialOrderDetailModel;
use App\Models\DeliveryMaterialModel;

class PdfController extends BaseController
{
    protected $transactionModel;
    protected $materialOrderModel;
    protected $materialOrderDetailModel;
    protected $subconModel;
    protected $deliveryProductModel;
    protected $deliveryMaterialModel;
    protected $returModel;

    public function __construct(){
        $this->transactionModel = new Transactions();
        $this->materialOrderModel = new MaterialOrderModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
        $this->subconModel = new SubconModel();
        $this->deliveryProductModel = new DeliveryProductModel();
        $this->deliveryMaterialModel = new DeliveryMaterialModel();
        $this->returModel = new ReturModel();
    }

    public function getNumber($id, $column){
        $result = [
            'no'   => '-',
            'po'   => '-',
            'so'   => '-',
            'pr'   => '-',
            'bob'  => '-',
            'sj'   => '-',
            'sjlc' => '-',
            'pos'  => '-',
            'sji'  => '-',
            'grs'  => '-',
            'poi'  => '-',
            'sjs'  => '-',
            'gri'  => '-',
        ];

        $prefix = [
            'no'   => 'NO',
            'po'   => 'PO',
            'so'   => 'SO',
            'pr'   => 'PR',
            'bob'  => 'BOB',
            'sj'   => 'SJ',
            'sjlc' => 'SJLC',
            'pos'  => 'POS',
            'sji'  => 'SJI',
            'grs'  => 'GRS',
            'poi'  => 'POI',
            'sjs'  => 'SJS',
            'gri'  => 'GRI',
        ];

        $data = $this->transactionModel
            ->where('status_cancel', 0)
            ->where('EXTRACT(YEAR FROM '.$column.')', date('Y'), false)
            ->get()
            ->getResultArray();

        foreach ($data as $i => $value) {
            if ($value['id'] == $id) {

                $date = strtotime($value[$column]);

                $ymd = date('Ymd', $date);
                $urutan = str_pad($i + 1, 3, '0', STR_PAD_LEFT);

                foreach ($prefix as $key => $code) {
                    $result[$key] = $code . $ymd . $urutan;
                }

                break;
            }
        }

        return $result;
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
        $service = \App\Support\ServiceFactory::poFgPdfService();
        $path    = $service->saveToFile((int) $id);
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
            ->setBody((string) file_get_contents($path));
    }

    public function poMaterial($id)
    {
        $service = \App\Support\ServiceFactory::poMaterialPdfService();
        $path    = $service->saveToFile((int) $id);
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
            ->setBody((string) file_get_contents($path));
    }

    public function download_sj_mo($id)
    {
        $transaction = $this->transactionModel->getWithDetails($id);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($id);
        $transaction_no = $this->getNumber($id,'created_at');
        $irc = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);

        $data = [
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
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
        $irc = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);

        $data = [
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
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
        if ($deliveryProduct == null) {
            $deliveryProduct = $this->deliveryMaterialModel->getWithDetails($id);
        }

        // transaction_id bisa NULL untuk multi-transaction delivery material
        // Fallback ke transaction_id dari detail baris pertama
        $transactionId = $deliveryProduct['transaction_id']
            ?? $deliveryProduct['details'][0]['detail_transaction_id']
            ?? null;

        $transaction = $transactionId ? $this->transactionModel->getWithDetails($transactionId) : null;
        if (!$transaction) {
            return redirect()->back()->with('error', 'Transaksi tidak ditemukan untuk SJ ini');
        }

        $transaction_no = $this->getNumberDelivery($id,'created_at');
        $irc = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);

        $data = [
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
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
        if ($deliveryProduct == null) {
            $deliveryProduct = $this->deliveryMaterialModel->getWithDetails($id);
        }

        $transactionId = $deliveryProduct['transaction_id']
            ?? $deliveryProduct['details'][0]['detail_transaction_id']
            ?? null;

        $transaction = $transactionId ? $this->transactionModel->getWithDetails($transactionId) : null;
        if (!$transaction) {
            return redirect()->back()->with('error', 'Transaksi tidak ditemukan untuk dokumen ini');
        }

        $transaction_no = $this->getNumberDelivery($id,'created_at');
        $irc = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);

        $data = [
            'no_surat' => $transaction['code'],
            'tanggal' => $transaction['date'],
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
                $irc = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);
                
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
                $irc = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);
                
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
        $irc = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);
        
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
