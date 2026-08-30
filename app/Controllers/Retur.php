<?php

namespace App\Controllers;

use App\Enums\ReturDirection;
use App\Enums\StockCondition;
use App\Exceptions\BusinessRuleException;
use App\Models\ReturModel;
use App\Models\Transactions;
use App\Models\MainProductModel;
use App\Models\MainProductDetailModel;
use App\Models\ReturDetailModel;
use App\Controllers\BaseController;
use App\Support\ServiceFactory;

/**
 * Retur dua arah dan lintas transaksi
 * (AUDIT_AND_REFACTOR.md §34, §35, §37, §58, §64, §66).
 *
 * Seluruh akibat pada stok ada di `ReturService`; controller ini hanya
 * menerjemahkan permintaan HTTP. Alur lamanya mengubah stok langsung dari model,
 * dengan `update()` bertabel salah dan `insert()` berkolom yang tidak ada.
 *
 * @see \App\Services\ReturService
 */
class Retur extends BaseController
{
    protected $returModel;
    protected $returDetailModel;
    protected $transactionModel;
    protected $mainProductModel;
    protected $mainProductDetailModel;

    public function __construct()
    {
        $this->returModel = new ReturModel();
        $this->returDetailModel = new ReturDetailModel();
        $this->transactionModel = new Transactions();
        $this->mainProductModel = new MainProductModel();
        $this->mainProductDetailModel = new MainProductDetailModel();
    }

    /**
     * Terbitkan retur beserta surat jalannya.
     *
     * Barisnya dikirim sebagai JSON, masing-masing menyebut transaksi asalnya
     * sendiri — itulah yang membuat satu retur dapat memuat barang dari
     * beberapa transaksi (§64).
     */
    public function create()
    {
        $validation = \Config\Services::validation();

        $rules = [
            'date'           => 'required|valid_date',
            'direction'      => 'required|in_list[MATERIAL_TO_IRC,FG_TO_SUBCON]',
            'from_subcon_id' => 'required|integer',
            'to_subcon_id'   => 'required|integer',
            'notes'          => 'permit_empty|max_length[500]',
            'details'        => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors())
                ->with('error', 'Validation failed');
        }

        $details = json_decode((string) $this->request->getPost('details'), true);

        if (empty($details) || !is_array($details)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Detail retur tidak boleh kosong');
        }

        try {
            $returId = ServiceFactory::returService()->create(
                direction: ReturDirection::from((string) $this->request->getPost('direction')),
                fromSubconId: (int) $this->request->getPost('from_subcon_id'),
                toSubconId: (int) $this->request->getPost('to_subcon_id'),
                lines: $this->parseLines($details),
                date: (string) $this->request->getPost('date'),
                notes: $this->request->getPost('notes'),
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );

            $this->writeSuratJalan($returId);

            return redirect()->to(route_to('dashboard.retur'))
                ->with('success', 'Retur berhasil dibuat');
        } catch (BusinessRuleException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', '[Retur::create] ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', $this->friendlyError($e, 'Retur::create', 'Retur gagal dibuat. Periksa kembali barisnya.'));
        }
    }

    /**
     * Terbitkan retur FG dari keputusan atas barang karantina (§58).
     *
     * Barangnya sudah berada di karantina IRC sejak penerimaan; retur inilah
     * yang benar-benar memindahkannya kembali ke subcon.
     */
    public function createFromRejections()
    {
        $ids = $this->request->getPost('rejection_ids');
        $ids = is_array($ids) ? array_map('intval', $ids) : [];

        try {
            $returId = ServiceFactory::returService()->createFromRejections(
                rejectionIds: $ids,
                notes: $this->request->getPost('notes'),
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );

            $this->writeSuratJalan($returId);

            return redirect()->to(route_to('dashboard.retur'))
                ->with('success', 'Retur barang jadi berhasil dibuat dari barang karantina');
        } catch (BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', '[Retur::createFromRejections] ' . $e->getMessage());

            return redirect()->back()->with('error', $this->friendlyError($e, 'Retur::createFromRejections', 'Retur barang karantina gagal dibuat.'));
        }
    }

    public function update($id)
    {
        // §5: dokumen ini punya dua pihak; keduanya berhak, selain itu tidak.
        if ($denied = $this->denyUnlessOwns('retur', $id, 'dashboard.retur')) {
            return $denied;
        }

        $retur = $this->returModel->find($id);

        if (!$retur) {
            return redirect()->back()->with('error', 'Retur tidak ditemukan');
        }

        try {
            // §66: dokumen yang sudah dikonfirmasi tidak disunting; koreksinya
            // lewat retur baru, agar kejadian aslinya tetap terbaca.
            ServiceFactory::documentFinalityService()->assertEditable(
                \App\Enums\DocumentType::RETUR,
                (int) $id,
            );
        } catch (BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $validation = \Config\Services::validation();

        $rules = [
            'date'  => 'required|valid_date',
            'notes' => 'permit_empty|max_length[500]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors())
                ->with('error', 'Validation failed');
        }

        // Hanya keterangan dokumennya yang dapat berubah. Barisnya sudah
        // menggerakkan stok saat retur terbit, jadi menyuntingnya di sini akan
        // membuat ledger dan dokumen berbeda cerita.
        $this->returModel->update($id, [
            'date'  => $this->request->getPost('date'),
            'notes' => $this->request->getPost('notes'),
        ]);

        return redirect()->to(route_to('dashboard.retur'))
            ->with('success', 'Retur berhasil diperbarui');
    }

    public function delete($id)
    {
        // §5: dokumen ini punya dua pihak; keduanya berhak, selain itu tidak.
        if ($denied = $this->denyUnlessOwns('retur', $id, 'dashboard.retur')) {
            return $denied;
        }

        $retur = $this->returModel->find($id);

        if (!$retur) {
            return redirect()->back()->with('error', 'Retur tidak ditemukan');
        }

        try {
            ServiceFactory::documentFinalityService()->assertDeletable(
                \App\Enums\DocumentType::RETUR,
                (int) $id,
            );
        } catch (BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Retur draft sudah mengurangi stok pengirim, jadi menghapusnya
            // harus mengembalikannya — kalau tidak, barangnya hilang justru
            // karena dokumennya dibatalkan.
            ServiceFactory::returService()->cancel(
                (int) $id,
                (int) (session()->get('user_id') ?? 0) ?: null,
            );

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Gagal menghapus retur');
            }

            return redirect()->to(route_to('dashboard.retur'))
                ->with('success', 'Retur dibatalkan dan stoknya dikembalikan');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[Retur::delete] ' . $e->getMessage());

            return redirect()->back()->with('error', $this->friendlyError($e, 'Retur::delete', 'Retur gagal dibatalkan.'));
        }
    }

    /**
     * Bukti terima (GR): stok penerima bertambah sebesar yang DITERIMA (§37).
     */
    public function confirm($id)
    {
        // §5: dokumen ini punya dua pihak; keduanya berhak, selain itu tidak.
        if ($denied = $this->denyUnlessOwns('retur', $id, 'dashboard.retur')) {
            return $denied;
        }

        $receivedInput = $this->request->getPost('qty_received');
        $received      = [];

        if (is_array($receivedInput)) {
            foreach ($receivedInput as $detailId => $qty) {
                if ($qty !== '' && $qty !== null) {
                    $received[(int) $detailId] = $qty;
                }
            }
        }

        try {
            ServiceFactory::returService()->confirm(
                returId: (int) $id,
                received: $received,
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );

            $this->writeGoodsReceipt((int) $id);

            return redirect()->to(route_to('dashboard.retur'))
                ->with('success', 'Retur berhasil dikonfirmasi');
        } catch (BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', '[Retur::confirm] ' . $e->getMessage());

            return redirect()->back()->with('error', $this->friendlyError($e, 'Retur::confirm', 'Retur gagal dikonfirmasi. Periksa kembali qty diterimanya.'));
        }
    }

    /**
     * Barang jadi yang menunggu keputusan karantina, sebagai calon baris retur.
     */
    public function getQuarantined()
    {
        $transactionId = $this->request->getGet('transaction_id');

        return $this->response->setJSON([
            'success' => true,
            'data'    => ServiceFactory::fgReceiptService()->quarantined(
                $transactionId === null ? null : (int) $transactionId,
            ),
        ]);
    }

    /**
     * Stok satu subcon yang dapat diretur, per kondisi.
     *
     * Yang ditawarkan adalah SALDO NYATA per kondisi, bukan angka pesanan:
     * meretur lebih banyak daripada yang benar-benar ada akan ditolak
     * `InventoryService`, dan lebih baik hal itu terlihat sebelum disimpan.
     */
    public function getSubconStock()
    {
        $subconId  = (int) $this->request->getGet('subcon_id');
        $condition = StockCondition::tryFrom((string) $this->request->getGet('condition'))
            ?? StockCondition::GOOD;

        if ($subconId <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Subcon harus dipilih']);
        }

        // §5: `subcon_id` datang dari GET, sehingga tanpa pemeriksaan ini
        // pengguna subcon mana pun dapat mencacah stok subcon lain hanya
        // dengan mengganti satu angka di URL.
        if (! $this->scope()->allowsSubcon($subconId)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data tidak ditemukan atau Anda tidak memiliki akses.',
            ]);
        }

        $column = $condition->column();

        $rows = db_connect()->table('main_product_details mpd')
            ->select("mpd.main_product_id, mp.code, mp.name, mp.unit_id, u.name AS unit_name,
                      mpd.{$column} AS qty")
            ->join('main_products mp', 'mp.id = mpd.main_product_id')
            ->join('units u', 'u.id = mp.unit_id', 'left')
            ->where('mpd.subcon_id', $subconId)
            ->where("mpd.{$column} >", 0)
            ->orderBy('mp.code', 'ASC')
            ->get()->getResultArray();

        return $this->response->setJSON([
            'success'   => true,
            'condition' => $condition->value,
            'data'      => $rows,
        ]);
    }

    public function getReturDetails()
    {
        $returId = $this->request->getGet('retur_id');

        if (!$returId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Retur ID is required',
            ]);
        }

        // §5: id datang dari GET. Retur punya dua pihak dan keduanya berhak
        // membacanya — penelusurannya ada di CompanyScopeService.
        if ($denied = $this->denyJsonUnlessOwns('retur', $returId)) {
            return $denied;
        }

        $retur = $this->returModel->getWithDetails($returId);

        if (!$retur) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Retur not found',
            ]);
        }

        return $this->response->setJSON(['success' => true, 'data' => $retur]);
    }

    // ---------------------------------------------------------------- privat

    /**
     * @param list<array<string, mixed>> $details
     *
     * @return list<array<string, mixed>>
     */
    private function parseLines(array $details): array
    {
        $lines = [];

        foreach ($details as $detail) {
            if (!isset($detail['qty']) || (float) $detail['qty'] <= 0) {
                continue;
            }

            $lines[] = [
                'main_product_id' => (int) ($detail['main_product_id'] ?? 0),
                'qty'             => $detail['qty'],
                'transaction_id'  => isset($detail['transaction_id']) ? (int) $detail['transaction_id'] : null,
                'unit_id'         => isset($detail['unit_id']) ? (int) $detail['unit_id'] : null,
                'condition_out'   => StockCondition::tryFrom((string) ($detail['condition_out'] ?? '')) ?? StockCondition::GOOD,
                'condition_in'    => StockCondition::tryFrom((string) ($detail['condition_in'] ?? '')) ?? StockCondition::GOOD,
                'reason'          => $detail['reason'] ?? null,
            ];
        }

        return $lines;
    }

    /**
     * PDF disimpan dan disidik-jari, bukan sekadar ditampilkan (§67).
     *
     * Kegagalannya tidak boleh membatalkan returnya: barangnya sudah berpindah,
     * dan menggagalkan seluruh transaksi karena berkas akan membuat stok dan
     * dokumen berbeda cerita.
     */
    private function writeSuratJalan(int $returId): void
    {
        try {
            ServiceFactory::returSjPdfService()->saveToFile($returId);
        } catch (\Throwable $e) {
            log_message('warning', '[Retur] surat jalan PDF: ' . $e->getMessage());
        }
    }

    private function writeGoodsReceipt(int $returId): void
    {
        try {
            ServiceFactory::returGrPdfService()->saveToFile($returId);
        } catch (\Throwable $e) {
            log_message('warning', '[Retur] GR PDF: ' . $e->getMessage());
        }
    }
}
