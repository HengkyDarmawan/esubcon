<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\CoaModel;
use App\Models\JurnalUmumModel;
use App\Models\JurnalUmumDetailModel;
use App\Models\JurnalPenutupModel;
use App\Models\JurnalPenutupDetailModel;
use Config\Database;
use CodeIgniter\HTTP\RedirectResponse;

class JurnalPenutup extends BaseController
{
    private JurnalPenutupModel       $jpModel;
    private JurnalPenutupDetailModel $jpDetailModel;
    private JurnalUmumModel          $juModel;
    private JurnalUmumDetailModel    $juDetailModel;
    private CoaModel                 $coaModel;

    public function __construct()
    {
        $this->jpModel       = new JurnalPenutupModel();
        $this->jpDetailModel = new JurnalPenutupDetailModel();
        $this->juModel       = new JurnalUmumModel();
        $this->juDetailModel = new JurnalUmumDetailModel();
        $this->coaModel      = new CoaModel();
    }

    /** GET /jurnal-penutup */
    public function index(): string
    {
        $list = $this->jpModel->orderBy('created_at', 'desc')->findAll();

        $isClosed_bb = $this->juModel->isBukuBesarClosed();
        $isClosed_jp = $this->juModel->isJurnalPenutupClosed();

        return view('jurnal_penutup/index', [
            'list'        => $list,
            'isClosed_bb' => $isClosed_bb,
            'isClosed_jp' => $isClosed_jp,
        ]);
    }

    /** GET /jurnal-penutup/view/:id */
    public function view(int $id): string|RedirectResponse
    {
        $jp = $this->jpModel->find($id);
        if (!$jp) {
            return redirect()->route('dashboard.jurnal_penutup')->with('error', 'Jurnal Penutup tidak ditemukan.');
        }

        $details     = $this->jpDetailModel->getByJurnalId($id);
        $totalDebet  = array_sum(array_column($details, 'debet'));
        $totalKredit = array_sum(array_column($details, 'kredit'));

        $isClosed_bb = $this->juModel->isBukuBesarClosed();
        $isClosed_jp = $this->juModel->isJurnalPenutupClosed();

        return view('jurnal_penutup/view', [
            'jp'          => $jp,
            'details'     => $details,
            'totalDebet'  => $totalDebet,
            'totalKredit' => $totalKredit,
            'isClosed_bb' => $isClosed_bb,
            'isClosed_jp' => $isClosed_jp,
        ]);
    }

    /**
     * POST /jurnal-penutup/generate
     * Generate jurnal penutup dari saldo akun nominal.
     */
    public function generate(): RedirectResponse
    {
        if (!$this->validate([
            'periode'    => 'required|regex_match[/^\d{4}-\d{2}$/]',
            'tanggal'    => 'required|valid_date',
            'keterangan' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $periode    = $this->request->getPost('periode');
        $tanggal    = $this->request->getPost('tanggal');
        $keterangan = $this->request->getPost('keterangan') ?: 'Jurnal Penutup Periode ' . $periode;

        // Cek apakah periode ini sudah ada draft
        $existingDraft = $this->jpModel->where('periode', $periode)->where('status', 'draft')->first();
        if ($existingDraft) {
            return redirect()->back()->with('error', 'Sudah ada Jurnal Penutup draft untuk periode ' . $periode . '. Konfirmasi atau hapus draft tersebut terlebih dahulu.');
        }

        // Tentukan rentang tanggal dari periode
        [$year, $month] = explode('-', $periode);
        $dateFrom = $periode . '-01';
        $dateTo   = date('Y-m-t', strtotime($dateFrom));

        $db = Database::connect();

        // Ambil saldo per akun nominal dari jurnal_umum
        $rows = $db->table('jurnal_umum_detail jud')
            ->select('jud.no_akun, jud.nama_akun, c.tipe_akun, c.saldo_normal, SUM(jud.debet) as total_debet, SUM(jud.kredit) as total_kredit')
            ->join('jurnal_umum ju', 'ju.id = jud.jurnal_umum_id')
            ->join('coa c', 'c.kode_akun = jud.no_akun', 'left')
            ->where('ju.deleted_at IS NULL')
            ->whereIn('ju.tipe', ['umum', 'AJP'])
            ->where('ju.tanggal >=', $dateFrom)
            ->where('ju.tanggal <=', $dateTo)
            ->whereIn('c.tipe_akun', ['pendapatan', 'beban'])
            ->groupBy('jud.no_akun, jud.nama_akun, c.tipe_akun, c.saldo_normal')
            ->orderBy('jud.no_akun', 'asc')
            ->get()->getResultArray();

        // Cari akun Ikhtisar L/R
        $ikhtisarAkun = $db->table('coa')->where('tipe_akun', 'ikhtisar_lr')->get()->getRowArray();

        // Bangun detail jurnal penutup
        $details    = [];
        $netIkhtisar = 0; // positif = kredit Ikhtisar (profit), negatif = debet Ikhtisar (loss)

        foreach ($rows as $row) {
            $balance = (float)$row['total_debet'] - (float)$row['total_kredit'];
            // balance dari sisi debet

            if ($row['tipe_akun'] === 'pendapatan') {
                // Pendapatan saldo normal K → balance negatif berarti ada kredit bersih
                $netBalance = (float)$row['total_kredit'] - (float)$row['total_debet'];
                if ($netBalance > 0) {
                    // Menutup pendapatan: Debet pendapatan, Kredit Ikhtisar L/R
                    $details[] = [
                        'no_akun'    => $row['no_akun'],
                        'nama_akun'  => $row['nama_akun'],
                        'keterangan' => 'Penutupan Pendapatan',
                        'debet'      => $netBalance,
                        'kredit'     => 0,
                    ];
                    $netIkhtisar += $netBalance; // akan masuk sisi kredit Ikhtisar L/R
                }
            } elseif ($row['tipe_akun'] === 'beban') {
                // Beban saldo normal D → balance positif berarti ada debet bersih
                $netBalance = (float)$row['total_debet'] - (float)$row['total_kredit'];
                if ($netBalance > 0) {
                    // Menutup beban: Kredit beban, Debet Ikhtisar L/R
                    $details[] = [
                        'no_akun'    => $row['no_akun'],
                        'nama_akun'  => $row['nama_akun'],
                        'keterangan' => 'Penutupan Beban',
                        'debet'      => 0,
                        'kredit'     => $netBalance,
                    ];
                    $netIkhtisar -= $netBalance; // akan masuk sisi debet Ikhtisar L/R
                }
            }
        }

        // Tambahkan baris Ikhtisar L/R jika ada akun dan ada net
        if ($ikhtisarAkun && $netIkhtisar != 0) {
            if ($netIkhtisar > 0) {
                // Profit: Kredit Ikhtisar L/R
                $details[] = [
                    'no_akun'    => $ikhtisarAkun['kode_akun'],
                    'nama_akun'  => $ikhtisarAkun['nama_akun'],
                    'keterangan' => 'Ikhtisar Laba Rugi - Laba',
                    'debet'      => 0,
                    'kredit'     => $netIkhtisar,
                ];
            } else {
                // Loss: Debet Ikhtisar L/R
                $details[] = [
                    'no_akun'    => $ikhtisarAkun['kode_akun'],
                    'nama_akun'  => $ikhtisarAkun['nama_akun'],
                    'keterangan' => 'Ikhtisar Laba Rugi - Rugi',
                    'debet'      => abs($netIkhtisar),
                    'kredit'     => 0,
                ];
            }
        }

        $db->transStart();

        $noJurnal = $this->jpModel->generateNoJurnal();

        $jpId = $this->jpModel->insert([
            'no_jurnal'    => $noJurnal,
            'periode'      => $periode,
            'tanggal'      => $tanggal,
            'keterangan'   => $keterangan,
            'status'       => 'draft',
            'generated_by' => session()->get('user_id'),
        ]);

        foreach ($details as $detail) {
            $this->jpDetailModel->insert(array_merge(['jurnal_penutup_id' => $jpId], $detail));
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->with('error', 'Gagal generate jurnal penutup.');
        }

        return redirect()->route('jurnal_penutup.view', [$jpId])->with('success', 'Jurnal Penutup berhasil digenerate. Periksa dan konfirmasi.');
    }

    /**
     * POST /jurnal-penutup/confirm/:id
     * Konfirmasi jurnal penutup — membuat 2 entri penutup di jurnal_umum.
     */
    public function confirm(int $id): RedirectResponse
    {
        $jp = $this->jpModel->find($id);
        if (!$jp || $jp['status'] !== 'draft') {
            return redirect()->route('dashboard.jurnal_penutup')->with('error', 'Jurnal Penutup tidak ditemukan atau sudah dikonfirmasi.');
        }

        if ($this->juModel->isBukuBesarClosed()) {
            return redirect()->route('dashboard.jurnal_penutup')->with('error', 'Buku Besar sudah ditutup sebelumnya.');
        }

        $db = Database::connect();
        $db->transStart();

        // Update status jurnal penutup
        $this->jpModel->update($id, [
            'status'       => 'confirmed',
            'confirmed_by' => session()->get('user_id'),
            'confirmed_at' => date('Y-m-d H:i:s'),
        ]);

        $tanggal = $jp['tanggal'];
        $periode = $jp['periode'];

        // Buat entri Penutup Buku Besar di jurnal_umum
        $noBB = $this->juModel->generateNoJurnal('penutup_bb');
        $this->juModel->insert([
            'no_jurnal'  => $noBB,
            'tanggal'    => $tanggal,
            'keterangan' => 'Penutup Buku Besar - Periode ' . $periode,
            'tipe'       => 'penutup_bb',
            'created_by' => session()->get('user_id'),
        ]);

        // Buat entri Penutup Jurnal Penutup di jurnal_umum
        $noJP = $this->juModel->generateNoJurnal('penutup_jp');
        $this->juModel->insert([
            'no_jurnal'  => $noJP,
            'tanggal'    => $tanggal,
            'keterangan' => 'Penutup Jurnal Penutup - Periode ' . $periode,
            'tipe'       => 'penutup_jp',
            'created_by' => session()->get('user_id'),
        ]);

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->with('error', 'Gagal mengkonfirmasi jurnal penutup.');
        }

        return redirect()->route('dashboard.jurnal_penutup')->with('success', 'Jurnal Penutup dikonfirmasi. Buku Besar dan Jurnal Penutup telah ditutup.');
    }

    /**
     * GET /jurnal-penutup/delete/:id
     * Hapus draft jurnal penutup.
     */
    public function delete(int $id): RedirectResponse
    {
        $jp = $this->jpModel->find($id);
        if (!$jp) {
            return redirect()->route('dashboard.jurnal_penutup')->with('error', 'Jurnal Penutup tidak ditemukan.');
        }
        if ($jp['status'] === 'confirmed') {
            return redirect()->route('dashboard.jurnal_penutup')->with('error', 'Jurnal Penutup yang sudah dikonfirmasi tidak dapat dihapus.');
        }

        $this->jpDetailModel->where('jurnal_penutup_id', $id)->delete();
        $this->jpModel->delete($id);

        return redirect()->route('dashboard.jurnal_penutup')->with('success', 'Draft Jurnal Penutup dihapus.');
    }
}
