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

        $date_now = date("Y-m-d");

        // §62, §72: nomor lot dulu dibuat `MAX + 1` di sini — dibaca lalu
        // ditulis tanpa kunci dan tanpa unique constraint, sehingga dua
        // penyimpanan pada hari yang sama menghasilkan lot yang sama. Lot
        // adalah penanda telusur produksi (§40); dua produksi berbagi satu lot
        // berarti jejaknya tidak lagi dapat dipisahkan.
        //
        // `DocumentCodeService` menaikkan penghitungnya dalam satu pernyataan
        // atomik. Bentuk nomornya tidak berubah (§62 membolehkan penamaan
        // mapan dipertahankan) — yang berubah hanya cara ia dihasilkan.
        $codes         = ServiceFactory::documentCodeService();
        $lot_produksi  = $codes->next('lot_produksi', $date_now);
        $lot_compound  = $codes->next('lot_compound', (string) $this->request->getPost('date_use'));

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
            // §41: siapa yang memeriksa dan kapan diturunkan dari sesi yang
            // terautentikasi, bukan dari isian yang dikirim peramban. Sebelum
            // ini keduanya datang dari POST — persis peniruan yang §41 larang:
            // siapa pun dapat menandatangani pemeriksaan atas nama orang lain,
            // dan menuliskan waktunya sendiri.
            'confirm1_by' => (int) (session()->get('user_id') ?? 0) ?: null,
            'confirm1_at' => date('Y-m-d H:i:s'),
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

            // Tahap pertama dicatat lewat jalan yang sama dengan tahap
            // lainnya, dan kegagalannya TIDAK ditelan.
            //
            // Sebelumnya pencatatan ke `checkup_stages` hanya pendamping kolom
            // lama, jadi kegagalannya cukup dicatat di log. Sekarang layar
            // membaca dari sana — sebuah kegagalan yang ditelan berarti tahap
            // yang sudah dikerjakan menghilang dari layar, dan operator akan
            // memasukkannya untuk kedua kalinya.
            try {
                ServiceFactory::checkupStageService()->confirm(
                    checkupId: (int) $insertId,
                    sequence: 1,
                    good: $this->request->getPost('total_ok1') ?? 0,
                    ng: $this->request->getPost('total_ng1') ?? 0,
                    employeeId: (int) $this->request->getPost('employee_id') ?: null,
                    note: $this->request->getPost('note1') ?: null,
                    actorId: (int) (session()->get('user_id') ?? 0) ?: null,
                );
            } catch (BusinessRuleException $e) {
                // Checkup-nya sudah tersimpan; yang gagal adalah tahapnya.
                // Menghapus checkup di sini akan menghilangkan produksi yang
                // memang terjadi, jadi yang dikatakan adalah keadaan
                // sebenarnya: catat ulang tahapnya lewat tombol Process.
                log_message('error', '[QC] Tahap 1 gagal dicatat: ' . $e->getMessage());

                return redirect()->to('/dashboard/checkups')->with(
                    'error',
                    'Checkup tersimpan, tetapi tahap pertamanya belum tercatat: ' . $e->getMessage(),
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

                        // §117: angkanya masih RENCANA. Ia menunggu operator
                        // menyatakan bahwa itu memang yang keluar — dan sampai
                        // itu terjadi, layar pengeluaran menagihnya.
                        isAuto: true,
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
     * Konfirmasi satu tahap QC — tahap ke berapa pun (§45, §48, §49, §51).
     *
     * Menggantikan dua cabang `status == 1` dan `status == 2` di `update()`.
     * Keduanya memakai nama kolom sendiri (`total_ok2`, `total_ok3`), sehingga
     * alur dengan tahap keempat tidak punya jalan masuk sama sekali, dan FG
     * diposting pada tahap 3 tanpa memeriksa apakah tahap itu memang yang
     * terakhir.
     *
     * Seluruh akibatnya ada di `CheckupStageService` (§2.2); di sini hanya
     * penerjemahan permintaan HTTP.
     */
    public function confirmStage($id)
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('checkup', $id, 'dashboard.checkups')) {
            return $denied;
        }

        $sequence = (int) $this->request->getPost('sequence');
        $good     = $this->request->getPost('good');
        $ng       = $this->request->getPost('ng');

        if ($sequence <= 0 || ($good === null && $ng === null)) {
            return redirect()->back()->withInput()
                ->with('error', 'Gagal menyimpan proses checkup, lengkapi data terlebih dahulu');
        }

        try {
            $result = ServiceFactory::checkupStageService()->confirm(
                checkupId: (int) $id,
                sequence: $sequence,
                good: $good ?? 0,
                ng: $ng ?? 0,
                employeeId: (int) $this->request->getPost('employee_id') ?: null,
                note: $this->request->getPost('note') ?: null,
                revisionReason: $this->request->getPost('revision_reason') ?: null,
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );
        } catch (BusinessRuleException $e) {
            // §107: sampaikan kegagalan bisnisnya apa adanya — mis. good
            // melebihi input, tahap dilompati, atau koreksi tanpa alasan.
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', '[QC] confirmStage: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan proses checkup');
        }

        $this->replaceNgRows((int) $id);

        addLogHistory(session()->get('user_id'), 'UPDATE', 'checkups');

        return redirect()->to('/dashboard/checkups')->with(
            'success',
            $result['is_final']
                ? 'Tahap akhir tercatat; hasil produksi masuk persediaan FG.'
                : 'Tahap QC berhasil dicatat.',
        );
    }

    /**
     * Keadaan tahap satu checkup, untuk mengisi layar prosesnya.
     *
     * Dikirim dari server, bukan disusun di peramban, supaya layar mengikuti
     * alur milik subcon itu — berapa pun jumlah tahapnya.
     */
    public function stageInfo($id)
    {
        // §5: id datang dari permintaan; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyJsonUnlessOwns('checkup', $id)) {
            return $denied;
        }

        try {
            $stages = ServiceFactory::checkupStageService();
            $next   = $stages->nextStageFor((int) $id);

            return $this->response->setJSON([
                'success' => true,
                'next'    => $next === null ? null : [
                    'sequence'   => $next['sequence'],
                    'stage_name' => $next['stage_name'],
                    'is_final'   => $next['is_final'],
                    'input'      => $stages->inputForStage((int) $id, (int) $next['sequence']),
                ],
                'summary' => $stages->summaryFor((int) $id),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Tulis ulang daftar NG milik satu checkup.
     *
     * Dipisah karena ketiga jalur lama menyalin blok yang sama persis.
     */
    private function replaceNgRows(int $checkupId): void
    {
        $this->ngCheckupModel->where('checkup_id', $checkupId)->delete();

        foreach (($this->request->getPost('master_checkup_id') ?? []) as $i => $masterCheckupId) {
            if ($masterCheckupId) {
                $this->ngCheckupModel->insert([
                    'checkup_id'        => $checkupId,
                    'master_checkup_id' => $masterCheckupId,
                    'note'              => $this->request->getPost('note_ng')[$i] ?? null,
                ]);
            }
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
     * Sunting kepala checkup — tanggal, mesin, operator, jumlah produksi.
     *
     * Konfirmasi tahap TIDAK lagi ditangani di sini. Sebelumnya ia berupa dua
     * cabang `status == 1` dan `status == 2`, masing-masing dengan nama kolom
     * sendiri — dan itulah yang mengunci alur QC pada tiga tahap serta membuat
     * FG diposting pada tahap 3 tanpa memeriksa apakah tahap itu memang yang
     * terakhir. Lihat `confirmStage()`.
     */
    public function update($id)
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('checkup', $id, 'dashboard.checkups')) {
            return $denied;
        }

        $data = [
            'date_use'         => $this->request->getPost('date_use'),
            'employee_id'      => $this->request->getPost('employee_id'),
            'machine_id'       => $this->request->getPost('machine_id'),
            'transaction_id'   => $this->request->getPost('transaction_id'),
            'product_id'       => $this->request->getPost('product_id'),
            'total_production' => $this->request->getPost('total_production'),
        ];

        if (! $this->checkupModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('error', 'Failed to update product!');
        }

        $this->replaceNgRows((int) $id);
        addLogHistory(session()->get('user_id'), 'UPDATE', 'checkups');

        return redirect()->to('/dashboard/checkups')->with('success', 'Product updated successfully!');
    }
    
    /**
     * Kuantitas BOM dibawa ke satuan stok (§7, §137).
     *
     * Ini salinan rumus rasio yang paling berbahaya dari enam yang ada, karena
     * hasilnya masuk ke MUTASI STOK: bila aturan konversinya tidak ada, versi
     * lama mengembalikan kuantitas apa adanya dan ledger bergerak sejauh angka
     * yang salah — tanpa satu pun tanda.
     *
     * Sekarang kegagalannya eksplisit (§149). Satuan yang tidak diketahui tetap
     * dianggap "tidak perlu dikonversi": itu keadaan yang berbeda dari "aturan
     * konversinya hilang", dan hanya yang kedua yang keliru.
     */
    private function bomQtyToStockUnit(float $qty, ?int $bomUnitId, ?int $stockUnitId): float
    {
        if (!$bomUnitId || !$stockUnitId || $bomUnitId === $stockUnitId) {
            return $qty;
        }

        return ServiceFactory::unitConversionService()
            ->convertByUnitIds($qty, $bomUnitId, $stockUnitId);
    }

    public function delete($id)
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('checkup', $id, 'dashboard.checkups')) {
            return $denied;
        }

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