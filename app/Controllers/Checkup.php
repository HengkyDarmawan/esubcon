<?php

namespace App\Controllers;

use App\Enums\InventoryMovementType;
use App\Enums\DocumentType;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use App\Models\CheckupModel;
use App\Models\NgCheckupModel;
use App\Models\EmployeeModel;
use App\Models\MachineModel;
use App\Models\Transactions;
use App\Models\MainProductModel;
use App\Models\MainProductDetailModel;
use App\Models\MainBomModel;
use App\Models\MainBomDetailModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Checkup extends BaseController
{
    protected $checkupModel;
    protected $ngCheckupModel;
    protected $employeeModel;
    protected $machineModel;
    protected $transactionModel;
    protected $mainProductModel;
    protected $mainBomModel;
    protected $mainBomDetailModel;
    
    public function __construct()
    {
        $this->checkupModel = new CheckupModel();
        $this->ngCheckupModel = new NgCheckupModel();
        $this->employeeModel = new EmployeeModel();
        $this->machineModel = new MachineModel();
        $this->transactionModel = new Transactions();
        $this->mainProductModel = new MainProductModel();
        $this->mainProductDetailModel = new MainProductDetailModel();
        $this->mainBomModel = new MainBomModel();
        $this->mainBomDetailModel = new MainBomDetailModel();
    }
    
    public function create()
    {
        $validationRules = [
            'date_use'   => 'required',
            'employee_id'   => 'required',
            'machine_id'   => 'required',
            'transaction_id'   => 'required',
            'product_id'   => 'required',
            'total_production'   => 'required',
            'total_ok1'   => 'required',
            'total_ng1'   => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }


        $txRow    = $this->transactionModel->where('id', $this->request->getPost('transaction_id'))->get()->getFirstRow();
        $subconId = $txRow ? $txRow->subcon_id : null;

        $productDetail = $this->mainProductDetailModel->find($this->request->getPost('product_id'));
        $boms = $this->mainBomModel
            ->join('main_bom_details', 'main_boms.id = main_bom_details.main_bom_id', 'left')
            ->join('main_products as mat', 'main_bom_details.main_product_id = mat.id', 'left')
            ->select('main_bom_details.*, mat.unit_id as stock_unit_id')
            ->where('main_boms.main_product_id', $productDetail['main_product_id'] ?? 0)
            ->get()->getResultArray();

        $total_production = (int) $this->request->getPost('total_production');

        foreach ($boms as $value) {
            $detail = $this->mainProductDetailModel
                ->where('main_product_id', $value['main_product_id'])
                ->where('subcon_id', $subconId)
                ->get()->getRowArray();
            $bomQty    = $this->bomQtyToStockUnit(
                (float) $value['quantity'],
                (int) ($value['unit_id'] ?? 0) ?: null,
                (int) ($value['stock_unit_id'] ?? 0) ?: null,
            );
            $remaining = $detail ? ($detail['quantity'] - ($bomQty * $total_production)) : -1;
            if ($remaining < 0) {
                return redirect()->back()->withInput()->with('error', 'Stok material tidak mencukupi');
            }
        }

        // if ($unit1 != null && $unit2 != null) {
        //             $unit_conversions = $this->unitConversionModel->where('unit_id',$unit1['id'])->where('unit_id2',$unit2['id'])->get()->getFirstRow('array');
        //             if ($unit_conversions == null) {

        //                 $unit_conversions = $this->unitConversionModel->where('unit_id',$unit2['id'])->where('unit_id2',$unit1['id'])->get()->getFirstRow('array');
        //                 if ($unit_conversions == null) {
        //                     return redirect()->back()->with('error', 'Unit Conversion not found');
        //                 }else{
        //                     $quantity_received = $quantity_received * $unit_conversions['ratio2'] / $unit_conversions['ratio'];
        //                 }

        //             }else{
        //                 $quantity_received = $quantity_received * $unit_conversions['ratio'] / $unit_conversions['ratio2'];
        //             }
        //         }
        
        $date_now = date("Y-m-d");
        $last_data = $this->checkupModel
            ->where('date_fix', $date_now)
            ->orderBy('id', 'DESC')
            ->first();
        if ($last_data) {
            $last_number = substr($last_data['lot_produksi'], -3);
            $next_production = str_pad(((int)$last_number + 1), 3, '0', STR_PAD_LEFT);

        } else {
            $next_production = '001';
        }
        $lot_produksi = date('Ymd',strtotime($date_now)) . $next_production;


        $last_data = $this->checkupModel
            ->where('date_use', $this->request->getPost('date_use'))
            ->orderBy('id', 'DESC')
            ->first();
        if ($last_data) {
            $last_number = substr($last_data['lot_compound'], -3);
            $next_compound = str_pad(((int)$last_number + 1), 3, '0', STR_PAD_LEFT);
        } else {
            $next_compound = '001';
        }
        $lot_compound = date('Ymd', strtotime($this->request->getPost('date_use'))) . $next_compound;

        $data = [
            'date_fix' => $date_now,
            'date_use' => $this->request->getPost('date_use'),
            'employee_id' => $this->request->getPost('employee_id'),
            'machine_id' => $this->request->getPost('machine_id'),
            'transaction_id' => $this->request->getPost('transaction_id'),
            'product_id' => $this->request->getPost('product_id'),
            'total_production' => $this->request->getPost('total_production'),
            'total_ok1' => $this->request->getPost('total_ok1'),
            'total_ng1' => $this->request->getPost('total_ng1'),
            'note1' => $this->request->getPost('note1'),
            'confirm1_by' => $this->request->getPost('confirm1_by'),
            'confirm1_at' => $this->request->getPost('confirm1_at').date(" H:i:s"),
            'status' => 1,
            'lot_produksi' => $lot_produksi,
            'lot_compound' => $lot_compound,
        ];
        
        // §48, §102: aritmetika tahap diperiksa SEBELUM apa pun tersimpan.
        // Sebelum ini tidak ada satu pun pemeriksaan — good + ng boleh melebihi
        // jumlah produksi, dan angkanya mengalir sampai ke stok FG.
        try {
            $qc = ServiceFactory::qualityControlService();
            $qc->assertStageIsPossible(
                checkup: ['total_production' => $this->request->getPost('total_production')],
                subconId: $subconId !== null ? (int) $subconId : null,
                sequence: 1,
                good: $this->request->getPost('total_ok1') ?? 0,
                ng: $this->request->getPost('total_ng1') ?? 0,
            );
        } catch (BusinessRuleException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $insertId = $this->checkupModel->insert($data);

        if ($insertId) {
            // §40, §63: produksi dijalankan atas sebuah schedule, dan relasinya
            // dicatat saat itu juga.
            if ($transactionId = (int) $this->request->getPost('transaction_id')) {
                ServiceFactory::documentReferenceService()->link(
                    sourceType: DocumentType::TRANSACTION,
                    sourceId: $transactionId,
                    targetType: DocumentType::CHECKUP,
                    targetId: (int) $insertId,
                    actorId: (int) (session()->get('user_id') ?? 0) ?: null,
                );
            }

            foreach (($this->request->getPost('master_checkup_id') ?? []) as $i => $master_checkup_id) {
                if ($master_checkup_id) {
                    $this->ngCheckupModel->insert([
                        'checkup_id' => $insertId,
                        'master_checkup_id' => $master_checkup_id,
                        'note' => $this->request->getPost('note_ng')[$i],
                    ]);
                }
            }
            // §42: pengeluaran material ke produksi adalah mutasi stok yang
            // sesungguhnya, bukan sekadar rencana dari BOM.
            //
            // Bentuk lamanya menyimpan bug yang sulit terlihat:
            //
            //     $newQty = $detail['quantity'] - ($bomQty * $total_production);
            //     if ($newQty >= 0) { ...update... }
            //
            // Ketika stok TIDAK cukup, pengurangannya dilewati sepenuhnya —
            // produksi tetap jalan, material tetap terpakai, tetapi stok di
            // sistem tidak bergerak sama sekali. §102 melarangnya; sekarang
            // kekurangan stok menghentikan proses dengan pesan yang jelas.
            foreach ($boms as $value) {
                $bomQty = $this->bomQtyToStockUnit(
                    (float) $value['quantity'],
                    (int) ($value['unit_id'] ?? 0) ?: null,
                    (int) ($value['stock_unit_id'] ?? 0) ?: null,
                );
                $issueQty = $bomQty * $total_production;

                if ($issueQty <= 0) {
                    continue;
                }

                try {
                    ServiceFactory::inventoryService()->post(
                        subconId: (int) $subconId,
                        mainProductId: (int) $value['main_product_id'],
                        type: InventoryMovementType::PRODUCTION_ISSUE,
                        baseQty: -$issueQty,
                        documentType: 'checkup',
                        documentId: (int) $insertId,
                        actorId: (int) (session()->get('user_id') ?? 0) ?: null,
                    );
                } catch (BusinessRuleException $e) {
                    return redirect()->back()->withInput()->with('error', $e->getMessage());
                }
            }

            addLogHistory(session()->get('user_id'), 'CREATE', 'checkups');
            return redirect()->to('/dashboard/checkups')->with('success', 'Product created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create product!');
        }
    }
    
    /**
     * Tolak tahap QC yang aritmetikanya mustahil (§48, §102).
     *
     * Mengembalikan response penolakan bila tidak sah, atau `null` bila boleh
     * lanjut — sehingga pemanggilnya tetap terbaca sebagai satu penjaga.
     */
    private function rejectImpossibleStage(
        object $checkup,
        ?object $transaction,
        int $sequence,
        mixed $good,
        mixed $ng,
    ): ?\CodeIgniter\HTTP\RedirectResponse {
        try {
            ServiceFactory::qualityControlService()->assertStageIsPossible(
                checkup: (array) $checkup,
                subconId: $transaction?->subcon_id !== null ? (int) $transaction->subcon_id : null,
                sequence: $sequence,
                good: $good ?? 0,
                ng: $ng ?? 0,
            );
        } catch (BusinessRuleException $e) {
            // §107: sampaikan kegagalan bisnisnya, bukan galat teknisnya.
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return null;
    }

    public function update($id)
    {   
        $data = [];
        $data_get = $this->checkupModel->where('id', $id)->get()->getFirstRow();
        $data_transaction = $this->transactionModel->where('id', $data_get->transaction_id)->get()->getFirstRow();

        if($this->request->getPost('status') == null){
            $data = array_merge($data, [
                'date_use' => $this->request->getPost('date_use'),
                'employee_id' => $this->request->getPost('employee_id'),
                'machine_id' => $this->request->getPost('machine_id'),
                'transaction_id' => $this->request->getPost('transaction_id'),
                'product_id' => $this->request->getPost('product_id'),
                'total_production' => $this->request->getPost('total_production'),
            ]);
        }elseif ($this->request->getPost('status') == 1) {
            $confirmAt2 = $this->request->getPost('confirm2_at');
            $total_ok2 = $this->request->getPost('total_ok2');
            $total_ng2 = $this->request->getPost('total_ng2');
            $employee_id = $this->request->getPost('employee_id');
            if ($total_ok2 == null && $total_ng2 == null && $employee_id == null ) {
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan proses checkup, lengkapi data terlebih dahulu');
            }

            // §48: input tahap ini berasal dari good tahap sebelumnya, bukan
            // dari angka yang diketik ulang — kalau tidak, rantainya dapat
            // diputus tanpa ketahuan.
            if ($denied = $this->rejectImpossibleStage($data_get, $data_transaction, 2, $total_ok2, $total_ng2)) {
                return $denied;
            }

            $data = array_merge($data, [
                'total_ok2'    => $total_ok2,
                'total_ng2'    => $total_ng2,
                'employee_id2' => $employee_id,
                'note2'        => $this->request->getPost('note2'),
                'confirm2_by'  => $this->request->getPost('confirm2_by') ?: null,
                'confirm2_at'  => $confirmAt2 ? $confirmAt2 . date(' H:i:s') : null,
                'status'       => 2,
            ]);
        }elseif ($this->request->getPost('status') == 2) {
            $confirmAt3 = $this->request->getPost('confirm3_at');
            $total_ok3 = $this->request->getPost('total_ok3');
            $total_ng3 = $this->request->getPost('total_ng3');
            $employee_id = $this->request->getPost('employee_id');
            if ($total_ok3 == null && $total_ng3 == null && $employee_id == null ) {
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan proses checkup, lengkapi data terlebih dahulu');
            }

            // §102: angka tahap ini LANGSUNG menjadi stok FG, jadi justru di
            // sinilah pemeriksaannya paling menentukan — satu salah ketik
            // menambah persediaan yang tidak pernah diproduksi.
            if ($denied = $this->rejectImpossibleStage($data_get, $data_transaction, 3, $total_ok3, $total_ng3)) {
                return $denied;
            }

            $data = array_merge($data, [
                'total_ok3'    => $total_ok3,
                'total_ng3'    => $total_ng3,
                'employee_id3' => $employee_id,
                'note3'        => $this->request->getPost('note3'),
                'confirm3_by'  => $this->request->getPost('confirm3_by') ?: null,
                'confirm3_at'  => $confirmAt3 ? $confirmAt3 . date(' H:i:s') : null,
                'status'       => 3,
            ]);

            // Finishing (Check 3): update checkup dan stok FG harus atomic.
            // Checkup update DULU, baru stok FG — supaya kalau checkup gagal, stok tidak ikut berubah.
            $db = \Config\Database::connect();
            $db->transStart();

            $this->checkupModel->update($id, $data);

            $productDetailRow = $this->mainProductDetailModel
                ->where('id', $data_get->product_id)
                ->get()->getFirstRow();
            if ($productDetailRow) {
                // §51: jumlah good dari QC final langsung menjadi persediaan FG subcon.
                $finalGood = (int) $this->request->getPost('total_ok3');
                if ($finalGood > 0) {
                    ServiceFactory::inventoryService()->postForDetail(
                        mainProductDetailId: (int) $productDetailRow->id,
                        type: InventoryMovementType::FG_PRODUCTION,
                        baseQty: $finalGood,
                        documentType: 'checkup',
                        documentId: (int) $id,
                        actorId: (int) (session()->get('user_id') ?? 0) ?: null,
                    );
                }
            }

            $this->ngCheckupModel->where('checkup_id', $id)->delete();
            foreach (($this->request->getPost('master_checkup_id') ?? []) as $i => $master_checkup_id) {
                if ($master_checkup_id) {
                    $this->ngCheckupModel->insert([
                        'checkup_id' => $id,
                        'master_checkup_id' => $master_checkup_id,
                        'note' => $this->request->getPost('note_ng')[$i],
                    ]);
                }
            }

            if (! $db->transComplete()) {
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data finishing checkup');
            }

            addLogHistory(session()->get('user_id'), 'UPDATE', 'checkups');
            return redirect()->to('/dashboard/checkups')->with('success', 'Product updated successfully!');
        }

        if ($this->checkupModel->update($id, $data)) {
            $this->ngCheckupModel->where('checkup_id', $id)->delete();
            foreach (($this->request->getPost('master_checkup_id') ?? []) as $i => $master_checkup_id) {
                if ($master_checkup_id) {
                    $this->ngCheckupModel->insert([
                        'checkup_id' => $id,
                        'master_checkup_id' => $master_checkup_id,
                        'note' => $this->request->getPost('note_ng')[$i],
                    ]);
                }
            }
            addLogHistory(session()->get('user_id'), 'UPDATE', 'checkups');
            return redirect()->to('/dashboard/checkups')->with('success', 'Product updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update product!');
        }
    }
    
    private function bomQtyToStockUnit(float $qty, ?int $bomUnitId, ?int $stockUnitId): float
    {
        if (!$bomUnitId || !$stockUnitId || $bomUnitId === $stockUnitId) {
            return $qty;
        }
        $db = \Config\Database::connect();
        $conv = $db->table('unit_conversions')
            ->where('unit_id', $bomUnitId)->where('unit_id2', $stockUnitId)
            ->get()->getRowArray();
        if ($conv) {
            return $qty * (float) $conv['ratio2'] / (float) $conv['ratio'];
        }
        $conv = $db->table('unit_conversions')
            ->where('unit_id', $stockUnitId)->where('unit_id2', $bomUnitId)
            ->get()->getRowArray();
        if ($conv) {
            return $qty * (float) $conv['ratio'] / (float) $conv['ratio2'];
        }
        return $qty;
    }

    public function delete($id)
    {
        $checkup = $this->checkupModel->where('id',$id)->get()->getFirstRow();
        $data_transaction = $this->transactionModel->where('id', $checkup->transaction_id)->get()->getFirstRow();
        
        $product_id = $checkup->product_id;
        $total_production = $checkup->total_production;

        if (!$checkup) {
            return redirect()->to('/dashboard/checkups')->with('error', 'Product not found!');
        }

        // §66, §73: checkup yang QC finalnya sudah selesai tidak boleh dihapus.
        //
        // Bukan sekadar aturan formal. Penghapusan mengembalikan material lewat
        // mutasi lawan, tetapi FG yang dikreditkan pada QC final (§51) TIDAK
        // ikut dibatalkan — sehingga stok FG yang tidak pernah diproduksi
        // tertinggal di sistem, lalu mengalir ke pengiriman dan pemenuhan
        // schedule.
        try {
            ServiceFactory::documentFinalityService()->assertDeletable(DocumentType::CHECKUP, (int) $id);
        } catch (BusinessRuleException $e) {
            return redirect()->to('/dashboard/checkups')->with('error', $e->getMessage());
        }

        $beforeDelete = (array) $checkup;

        if ($this->checkupModel->delete($id)) {
            ServiceFactory::auditService()->recordDocument(
                action: 'DELETE',
                type: DocumentType::CHECKUP,
                documentId: (int) $id,
                before: $beforeDelete,
                reason: 'Checkup dihapus sebelum QC final.',
            );

            $boms = $this->mainBomModel
                ->join('main_bom_details', 'main_boms.id = main_bom_details.main_bom_id', 'left')
                ->join('main_products as mat', 'main_bom_details.main_product_id = mat.id', 'left')
                ->select('main_bom_details.*, mat.unit_id as stock_unit_id')
                ->where('main_product_id', $product_id)
                ->get()->getResultArray();

            foreach ($boms as $value) {
                $detail = $this->mainProductDetailModel
                    ->where('main_product_id', $value['main_product_id'])
                    ->where('subcon_id', $data_transaction->subcon_id)
                    ->get()->getRowArray();
                if ($detail) {
                    $bomQty = $this->bomQtyToStockUnit(
                        (float) $value['quantity'],
                        (int) ($value['unit_id'] ?? 0) ?: null,
                        (int) ($value['stock_unit_id'] ?? 0) ?: null,
                    );
                    $returnQty = $bomQty * $total_production;

                    if ($returnQty > 0) {
                        // §66: checkup yang dihapus tidak menghapus mutasinya —
                        // materialnya dikembalikan lewat mutasi lawan.
                        ServiceFactory::inventoryService()->post(
                            subconId: (int) $data_transaction->subcon_id,
                            mainProductId: (int) $value['main_product_id'],
                            type: InventoryMovementType::REVERSAL,
                            baseQty: $returnQty,
                            documentType: 'checkup',
                            documentId: (int) $id,
                            note: 'Pengembalian material karena checkup dihapus.',
                            actorId: (int) (session()->get('user_id') ?? 0) ?: null,
                        );
                    }
                }
            }

            addLogHistory(session()->get('user_id'), 'DELETE', 'checkups');
            return redirect()->to('/dashboard/checkups')->with('success', 'Product deleted successfully!');
        } else {
            return redirect()->to('/dashboard/checkups')->with('error', 'Failed to delete product!');
        }
    }
}