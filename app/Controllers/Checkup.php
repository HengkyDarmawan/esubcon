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

            // §45, §49: tahap pertama ikut tercatat di `checkup_stages`,
            // bersamaan dengan kolom lama (dual-write, §96).
            $this->alsoRecordStage(
                (object) ['id' => (int) $insertId],
                $txRow,
                1,
                $this->request->getPost('total_ok1'),
                $this->request->getPost('total_ng1'),
                $this->request->getPost('employee_id'),
                $this->request->getPost('note1'),
            );

            foreach (($this->request->getPost('master_checkup_id') ?? []) as $i => $master_checkup_id) {
                if ($master_checkup_id) {
                    $this->ngCheckupModel->insert([
                        'checkup_id' => $insertId,
                        'master_checkup_id' => $master_checkup_id,
                        'note' => $this->request->getPost('note_ng')[$i],
                    ]);
                }
            }
            // §42: pengeluaran material kini berbentuk DOKUMEN, bukan mutasi
            // stok yang lepas tanpa rujukan.
            //
            // Sebelumnya stok dipotong langsung ke ledger dengan
            // `documentType: 'checkup'`, sehingga tidak ada dokumen yang dapat
            // dibuka, dikoreksi, atau dikembalikan sebagiannya (§43).
            //
            // Yang perlu dinyatakan terus terang: jumlahnya MASIH berasal dari
            // BOM — yaitu rencana. §42 menghendaki operator mengonfirmasi
            // jumlah sebenarnya, dan itu menunggu layar §117. Yang berubah di
            // sini adalah angka itu kini punya tempat untuk dikoreksi:
            // `recommended_qty` menyimpan usulan BOM, `issued_qty` menyimpan
            // yang tercatat keluar, dan pengembalian sisa dapat dicatat
            // terpisah tanpa menyunting keduanya (§43).
            $issueItems = [];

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

                $materialDetailId = $this->materialStockRowFor((int) $subconId, (int) $value['main_product_id']);

                if ($materialDetailId === null) {
                    continue;
                }

                $issueItems[] = [
                    'material_id'     => $materialDetailId,
                    'recommended_qty' => $issueQty,
                    'issued_qty'      => $issueQty,
                ];
            }

            if ($issueItems !== []) {
                try {
                    ServiceFactory::materialIssueService()->issue(
                        subconId: (int) $subconId,
                        items: $issueItems,
                        checkupId: (int) $insertId,
                        transactionId: $transactionId ?: null,
                        note: 'Dibuat otomatis dari BOM saat produksi dicatat.',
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
     * Tulis hasil tahap ke `checkup_stages` di samping kolom lama (§45, §49, §96).
     *
     * **Dual-write yang disengaja.** Kolom lama tetap ditulis karena layar,
     * PDF, dan laporan masih membacanya (§146); `checkup_stages` ditulis
     * bersamaan karena hanya di sanalah revisi dapat disimpan tanpa menimpa
     * nilai sebelumnya (§49), dan hanya di sanalah alur berlebih dari tiga
     * tahap punya tempat (§45).
     *
     * §96 menyebut pola ini sebagai langkah yang memang diharapkan: struktur
     * baru diisi lebih dulu, pembacaannya menyusul setelah terbukti.
     *
     * Kegagalan menulis di sini TIDAK menggagalkan pencatatan QC — kolom lama
     * sudah tersimpan, dan menggagalkan seluruh proses karena catatan pendamping
     * akan mendorong orang menghindarinya. Kegagalannya dicatat agar terlihat.
     */
    private function alsoRecordStage(
        object $checkup,
        ?object $transaction,
        int $sequence,
        mixed $good,
        mixed $ng,
        mixed $employeeId = null,
        ?string $note = null,
    ): void {
        try {
            ServiceFactory::qualityControlService()->recordStage(
                checkupId: (int) $checkup->id,
                subconId: $transaction?->subcon_id !== null ? (int) $transaction->subcon_id : null,
                sequence: $sequence,
                good: $good ?? 0,
                ng: $ng ?? 0,
                employeeId: $employeeId === null || $employeeId === '' ? null : (int) $employeeId,
                note: $note,
                // Pencatatan pertama tidak memerlukan alasan; bila tahap ini
                // sudah pernah tercatat, ini koreksi dan §49 menuntut alasannya.
                revisionReason: ServiceFactory::qualityControlService()
                    ->currentStage((int) $checkup->id, $sequence) !== null
                        ? 'Diperbarui lewat layar checkup.'
                        : null,
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );
        } catch (\Throwable $e) {
            log_message('error', '[QC] Gagal mencatat tahap ke checkup_stages: ' . $e->getMessage());
        }
    }

    /**
     * Baris stok material milik subcon ini.
     *
     * `main_bom_details` menyebut material lewat `main_product_id` (identitas
     * produk), sedangkan ledger dan dokumen pengeluaran bekerja dengan
     * `main_product_details.id` (identitas stok milik satu perusahaan).
     * Keduanya sengaja tidak disamakan: satu produk dapat punya stok di
     * beberapa subcon (§5).
     *
     * Mengembalikan null bila subcon ini belum punya baris stok untuk material
     * tersebut — dicatat, bukan dibuatkan diam-diam, karena baris stok yang
     * muncul sendiri akan menyembunyikan master data yang belum lengkap (§149).
     */
    private function materialStockRowFor(int $subconId, int $mainProductId): ?int
    {
        $row = db_connect()->table('main_product_details')
            ->select('id')
            ->where('subcon_id', $subconId)
            ->where('main_product_id', $mainProductId)
            ->get()->getFirstRow('array');

        if ($row === null) {
            log_message(
                'warning',
                '[MaterialIssue] Subcon ' . $subconId . ' belum punya baris stok untuk material '
                . $mainProductId . '; material ini dilewati saat pencatatan pengeluaran.',
            );

            return null;
        }

        return (int) $row['id'];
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

            $this->alsoRecordStage(
                $data_get, $data_transaction, 2, $total_ok2, $total_ng2,
                $employee_id, $this->request->getPost('note2'),
            );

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

            $this->alsoRecordStage(
                $data_get, $data_transaction, 3, $total_ok3, $total_ng3,
                $employee_id, $this->request->getPost('note3'),
            );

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