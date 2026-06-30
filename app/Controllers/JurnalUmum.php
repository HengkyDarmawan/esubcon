<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\CoaModel;
use App\Models\JurnalUmumModel;
use App\Models\JurnalUmumDetailModel;
use Config\Database;
use CodeIgniter\HTTP\RedirectResponse;

class JurnalUmum extends BaseController
{
    private JurnalUmumModel       $jurnalModel;
    private JurnalUmumDetailModel $detailModel;
    private CoaModel              $coaModel;

    public function __construct()
    {
        $this->jurnalModel = new JurnalUmumModel();
        $this->detailModel = new JurnalUmumDetailModel();
        $this->coaModel    = new CoaModel();
    }

    /** GET /jurnal-umum */
    public function index(): string
    {
        $dateFrom = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo   = $this->request->getGet('date_to')   ?: date('Y-m-t');
        $tipe     = $this->request->getGet('tipe')       ?: '';

        $builder = $this->jurnalModel
            ->where('tanggal >=', $dateFrom)
            ->where('tanggal <=', $dateTo)
            ->orderBy('tanggal', 'asc')
            ->orderBy('no_jurnal', 'asc');

        if ($tipe !== '') {
            $builder->where('tipe', $tipe);
        }

        $entries = $builder->findAll();

        $isClosed_bb = $this->jurnalModel->isBukuBesarClosed();
        $isClosed_jp = $this->jurnalModel->isJurnalPenutupClosed();

        return view('jurnal_umum/index', [
            'entries'     => $entries,
            'dateFrom'    => $dateFrom,
            'dateTo'      => $dateTo,
            'tipeFilter'  => $tipe,
            'isClosed_bb' => $isClosed_bb,
            'isClosed_jp' => $isClosed_jp,
        ]);
    }

    /** GET /jurnal-umum/create */
    public function create(): string
    {
        $coa = $this->coaModel->getActive();

        return view('jurnal_umum/create', [
            'coa' => $coa,
        ]);
    }

    /** POST /jurnal-umum/store */
    public function store(): RedirectResponse
    {
        $tipe = $this->request->getPost('tipe');

        // Validasi lock
        if (!$this->canCreate($tipe)) {
            return redirect()->back()->withInput()->with('error', 'Jurnal sudah ditutup, tidak dapat membuat entri baru.');
        }

        if (!$this->validate([
            'tanggal'    => 'required|valid_date',
            'keterangan' => 'permit_empty|max_length[255]',
            'tipe'       => 'required|in_list[umum,AJP]',
            'no_akun'    => 'required',
            'debet'      => 'required',
            'kredit'     => 'required',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $noAkuns     = $this->request->getPost('no_akun');
        $namaAkuns   = $this->request->getPost('nama_akun');
        $keterangans = $this->request->getPost('ket_detail');
        $debets      = $this->request->getPost('debet');
        $kredits     = $this->request->getPost('kredit');

        // Validasi balance debet == kredit
        $totalDebet  = array_sum(array_map(fn($v) => (float) str_replace(',', '', $v), $debets));
        $totalKredit = array_sum(array_map(fn($v) => (float) str_replace(',', '', $v), $kredits));

        if (abs($totalDebet - $totalKredit) > 0.01) {
            return redirect()->back()->withInput()->with('error', 'Total Debet dan Kredit harus sama.');
        }

        $db = Database::connect();
        $db->transStart();

        $noJurnal = $this->jurnalModel->generateNoJurnal($tipe);

        $jurnalId = $this->jurnalModel->insert([
            'no_jurnal'  => $noJurnal,
            'tanggal'    => $this->request->getPost('tanggal'),
            'keterangan' => $this->request->getPost('keterangan'),
            'tipe'       => $tipe,
            'created_by' => session()->get('user_id'),
        ]);

        foreach ($noAkuns as $i => $noAkun) {
            if (empty($noAkun)) {
                continue;
            }
            $this->detailModel->insert([
                'jurnal_umum_id' => $jurnalId,
                'no_akun'        => $noAkun,
                'nama_akun'      => $namaAkuns[$i] ?? '',
                'keterangan'     => $keterangans[$i] ?? '',
                'debet'          => (float) str_replace(',', '', $debets[$i] ?? '0'),
                'kredit'         => (float) str_replace(',', '', $kredits[$i] ?? '0'),
            ]);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan jurnal.');
        }

        return redirect()->route('dashboard.jurnal_umum')->with('success', 'Jurnal berhasil disimpan.');
    }

    /** GET /jurnal-umum/view/:id */
    public function view(int $id): string|RedirectResponse
    {
        $entry   = $this->jurnalModel->find($id);
        if (!$entry) {
            return redirect()->route('dashboard.jurnal_umum')->with('error', 'Jurnal tidak ditemukan.');
        }

        $details = $this->detailModel->getByJurnalId($id);

        return view('jurnal_umum/view', [
            'entry'   => $entry,
            'details' => $details,
        ]);
    }

    /** GET /jurnal-umum/edit/:id */
    public function edit(int $id): string|RedirectResponse
    {
        $entry = $this->jurnalModel->find($id);
        if (!$entry) {
            return redirect()->route('dashboard.jurnal_umum')->with('error', 'Jurnal tidak ditemukan.');
        }

        $closing = $this->getClosingStatus();
        if (!$this->canEditEntry($entry, $closing)) {
            return redirect()->route('jurnal_umum.view', [$id])->with('error', 'Jurnal sudah dikunci, tidak dapat diedit.');
        }

        $details = $this->detailModel->getByJurnalId($id);
        $coa     = $this->coaModel->getActive();

        return view('jurnal_umum/edit', [
            'entry'   => $entry,
            'details' => $details,
            'coa'     => $coa,
        ]);
    }

    /** POST /jurnal-umum/update/:id */
    public function update(int $id): RedirectResponse
    {
        $entry = $this->jurnalModel->find($id);
        if (!$entry) {
            return redirect()->route('dashboard.jurnal_umum')->with('error', 'Jurnal tidak ditemukan.');
        }

        $closing = $this->getClosingStatus();
        if (!$this->canEditEntry($entry, $closing)) {
            return redirect()->route('jurnal_umum.view', [$id])->with('error', 'Jurnal sudah dikunci, tidak dapat diedit.');
        }

        if (!$this->validate([
            'tanggal'    => 'required|valid_date',
            'keterangan' => 'permit_empty|max_length[255]',
            'no_akun'    => 'required',
            'debet'      => 'required',
            'kredit'     => 'required',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $noAkuns     = $this->request->getPost('no_akun');
        $namaAkuns   = $this->request->getPost('nama_akun');
        $keterangans = $this->request->getPost('ket_detail');
        $debets      = $this->request->getPost('debet');
        $kredits     = $this->request->getPost('kredit');

        $totalDebet  = array_sum(array_map(fn($v) => (float) str_replace(',', '', $v), $debets));
        $totalKredit = array_sum(array_map(fn($v) => (float) str_replace(',', '', $v), $kredits));

        if (abs($totalDebet - $totalKredit) > 0.01) {
            return redirect()->back()->withInput()->with('error', 'Total Debet dan Kredit harus sama.');
        }

        $db = Database::connect();
        $db->transStart();

        $this->jurnalModel->update($id, [
            'tanggal'    => $this->request->getPost('tanggal'),
            'keterangan' => $this->request->getPost('keterangan'),
        ]);

        $this->detailModel->where('jurnal_umum_id', $id)->delete();

        foreach ($noAkuns as $i => $noAkun) {
            if (empty($noAkun)) {
                continue;
            }
            $this->detailModel->insert([
                'jurnal_umum_id' => $id,
                'no_akun'        => $noAkun,
                'nama_akun'      => $namaAkuns[$i] ?? '',
                'keterangan'     => $keterangans[$i] ?? '',
                'debet'          => (float) str_replace(',', '', $debets[$i] ?? '0'),
                'kredit'         => (float) str_replace(',', '', $kredits[$i] ?? '0'),
            ]);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Gagal mengupdate jurnal.');
        }

        return redirect()->route('jurnal_umum.view', [$id])->with('success', 'Jurnal berhasil diupdate.');
    }

    /** GET /jurnal-umum/delete/:id */
    public function delete(int $id): RedirectResponse
    {
        $entry = $this->jurnalModel->find($id);
        if (!$entry) {
            return redirect()->route('dashboard.jurnal_umum')->with('error', 'Jurnal tidak ditemukan.');
        }

        $closing = $this->getClosingStatus();
        if (!$this->canEditEntry($entry, $closing)) {
            return redirect()->route('dashboard.jurnal_umum')->with('error', 'Jurnal sudah dikunci, tidak dapat dihapus.');
        }

        $this->jurnalModel->delete($id);

        return redirect()->route('dashboard.jurnal_umum')->with('success', 'Jurnal berhasil dihapus.');
    }

    // ── Private Helpers ────────────────────────────────────────────────────

    private function getClosingStatus(): array
    {
        return [
            'bb' => $this->jurnalModel->isBukuBesarClosed(),
            'jp' => $this->jurnalModel->isJurnalPenutupClosed(),
        ];
    }

    private function canCreate(string $tipe): bool
    {
        $closing = $this->getClosingStatus();
        if ($tipe === 'umum' && ($closing['bb'] || $closing['jp'])) {
            return false;
        }
        if ($tipe === 'AJP' && $closing['jp']) {
            return false;
        }
        return true;
    }

    private function canEditEntry(array $entry, array $closing): bool
    {
        $tipe = $entry['tipe'];
        if (in_array($tipe, ['penutup_bb', 'penutup_jp'])) {
            return false;
        }
        if ($tipe === 'umum' && ($closing['bb'] || $closing['jp'])) {
            return false;
        }
        if ($tipe === 'AJP' && $closing['jp']) {
            return false;
        }
        return true;
    }
}
