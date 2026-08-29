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

    /**
     * Subcon pemilik sebuah schedule.
     *
     * Seluruh dokumen PDF di controller ini bermuara pada satu schedule, baik
     * langsung (PO FG, PO Material, SJ MO) maupun lewat pengiriman/retur.
     */
    private function subconOfTransaction(int|string|null $transactionId): ?int
    {
        if ($transactionId === null || $transactionId === '') {
            return null;
        }

        $row = db_connect()->table('transactions')
            ->select('subcon_id')
            ->where('id', $transactionId)
            ->get()
            ->getFirstRow('array');

        return isset($row['subcon_id']) ? (int) $row['subcon_id'] : null;
    }

    /** Subcon pemilik sebuah pengiriman, lewat schedule induknya. */
    private function subconOfDelivery(int|string $deliveryId): ?int
    {
        foreach (['delivery_products', 'delivery_materials'] as $table) {
            $row = db_connect()->table($table)
                ->select('transaction_id')
                ->where('id', $deliveryId)
                ->get()
                ->getFirstRow('array');

            if ($row !== null) {
                return $this->subconOfTransaction($row['transaction_id'] ?? null);
            }
        }

        return null;
    }

    /** Subcon pemilik sebuah retur, lewat schedule induknya. */
    private function subconOfRetur(int|string $returId): ?int
    {
        $row = db_connect()->table('returs')
            ->select('transaction_id')
            ->where('id', $returId)
            ->get()
            ->getFirstRow('array');

        return $this->subconOfTransaction($row['transaction_id'] ?? null);
    }

    /**
     * Tolak permintaan dokumen milik subcon lain (§5, §109).
     *
     * Rute PDF sudah dijaga filter `auth`, tetapi itu hanya memastikan
     * pengguna sudah login. Tanpa pemeriksaan ini, pengguna subcon mana pun
     * masih dapat mengunduh dokumen subcon lain hanya dengan menebak ID —
     * termasuk harga dan kuantitasnya.
     */
    private function denyUnlessOwnsDocument(?int $subconId): ?\CodeIgniter\HTTP\RedirectResponse
    {
        return $this->denyUnlessSubcon($subconId, 'dashboard.transactions');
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
        return $this->buildDeliveryNumbers($id, $column, $this->deliveryProductModel);
    }

    public function getNumberDeliveryMaterial($id, $column){
        return $this->buildDeliveryNumbers($id, $column, $this->deliveryMaterialModel);
    }

    private function buildDeliveryNumbers($id, $column, $model): array
    {
        $result = [
            'no' => '-', 'po' => '-', 'so' => '-', 'pr' => '-',
            'bob' => '-', 'sj' => '-', 'sjlc' => '-',
        ];

        $data = $model->where('EXTRACT(YEAR FROM ' . $column . ')', date('Y'), false)
            ->get()->getResultArray();

        foreach ($data as $i => $value) {
            if ($value['id'] == $id) {
                $ts     = strtotime($value[$column]);
                $thn    = date('Y', $ts);
                $bln    = date('m', $ts);
                $tgl    = date('d', $ts);
                $urutan = str_pad($i + 1, 3, '0', STR_PAD_LEFT);
                $suffix = $thn . $bln . $tgl . $urutan;

                $result = [
                    'no'   => 'NO'   . $suffix,
                    'po'   => 'PO'   . $suffix,
                    'so'   => 'SO'   . $suffix,
                    'pr'   => 'PR'   . $suffix,
                    'bob'  => 'BOB'  . $suffix,
                    'sj'   => 'SJ'   . $suffix,
                    'sjlc' => 'SJLC' . $suffix,
                ];
                break;
            }
        }

        return $result;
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
        if ($denied = $this->denyUnlessOwnsDocument($this->subconOfTransaction($id))) {
            return $denied;
        }

        $service = \App\Support\ServiceFactory::poFgPdfService();
        $path    = $service->saveToFile((int) $id);
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
            ->setBody((string) file_get_contents($path));
    }

    public function poMaterial($id)
    {
        if ($denied = $this->denyUnlessOwnsDocument($this->subconOfTransaction($id))) {
            return $denied;
        }

        $service = \App\Support\ServiceFactory::poMaterialPdfService();
        $path    = $service->saveToFile((int) $id);
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
            ->setBody((string) file_get_contents($path));
    }

    public function download_sj_mo($id)
    {
        if ($denied = $this->denyUnlessOwnsDocument($this->subconOfTransaction($id))) {
            return $denied;
        }

        $service = \App\Support\ServiceFactory::sjMoPdfService();
        $path    = $service->saveToFile((int) $id);
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
            ->setBody((string) file_get_contents($path));
    }

    public function poGr($id)
    {
        if ($denied = $this->denyUnlessOwnsDocument($this->subconOfTransaction($id))) {
            return $denied;
        }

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
        if ($denied = $this->denyUnlessOwnsDocument($this->subconOfDelivery($id))) {
            return $denied;
        }

        $isProduct = $this->deliveryProductModel->getWithDetails($id) !== null;
        if ($isProduct) {
            $path = \App\Support\ServiceFactory::deliveryProductSjPdfService()->saveToFile((int) $id);
        } else {
            $path = \App\Support\ServiceFactory::deliveryMaterialSjPdfService()->saveToFile((int) $id);
        }
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
            ->setBody((string) file_get_contents($path));
    }

    public function deliveryPoGr($id)
    {
        if ($denied = $this->denyUnlessOwnsDocument($this->subconOfDelivery($id))) {
            return $denied;
        }

        $isProduct = $this->deliveryProductModel->getWithDetails($id) !== null;
        if ($isProduct) {
            $path = \App\Support\ServiceFactory::deliveryProductPoGrPdfService()->saveToFile((int) $id);
        } else {
            $path = \App\Support\ServiceFactory::deliveryMaterialPoGrPdfService()->saveToFile((int) $id);
        }
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
            ->setBody((string) file_get_contents($path));
    }
    
    public function returSj($type, $id)
    {
        if ($denied = $this->denyUnlessOwnsDocument($this->subconOfRetur($id))) {
            return $denied;
        }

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
        if ($denied = $this->denyUnlessOwnsDocument($this->subconOfRetur($id))) {
            return $denied;
        }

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
