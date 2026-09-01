<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\CoaModel;
use App\Models\JurnalUmumModel;
use App\Models\JurnalUmumDetailModel;

class BukuBesar extends BaseController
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

    /** GET /buku-besar */
    public function index(): string
    {
        $dateFrom = $this->request->getGet('date_from') ?: date('Y-01-01');
        $dateTo   = $this->request->getGet('date_to')   ?: date('Y-12-31');
        $noAkun   = $this->request->getGet('no_akun')   ?: '';

        $db = \Config\Database::connect();

        // Dapatkan semua akun yang punya transaksi dalam periode
        $builder = $db->table('jurnal_umum_detail jud')
            ->select('jud.no_akun, jud.nama_akun, SUM(jud.debet) as total_debet, SUM(jud.kredit) as total_kredit')
            ->join('jurnal_umum ju', 'ju.id = jud.jurnal_umum_id')
            ->where('ju.deleted_at IS NULL')
            ->where('ju.tanggal >=', $dateFrom)
            ->where('ju.tanggal <=', $dateTo)
            ->groupBy('jud.no_akun, jud.nama_akun')
            ->orderBy('jud.no_akun', 'asc');

        $akunList = $builder->get()->getResultArray();

        // Jika ada filter no_akun, ambil detail transaksinya
        $ledgerEntries = [];
        $selectedAkun  = null;
        if ($noAkun !== '') {
            $selectedAkun = $db->table('coa')->where('kode_akun', $noAkun)->get()->getRowArray();

            $rows = $db->table('jurnal_umum_detail jud')
                ->select('ju.tanggal, ju.no_jurnal, ju.keterangan as jurnal_ket, jud.keterangan as detail_ket, ju.tipe, jud.debet, jud.kredit')
                ->join('jurnal_umum ju', 'ju.id = jud.jurnal_umum_id')
                ->where('ju.deleted_at IS NULL')
                ->where('jud.no_akun', $noAkun)
                ->where('ju.tanggal >=', $dateFrom)
                ->where('ju.tanggal <=', $dateTo)
                ->orderBy('ju.tanggal', 'asc')
                ->orderBy('ju.no_jurnal', 'asc')
                ->get()->getResultArray();

            $saldo = 0;
            $saldoNormal = $selectedAkun ? $selectedAkun['saldo_normal'] : 'D';

            foreach ($rows as &$row) {
                if ($saldoNormal === 'D') {
                    $saldo += $row['debet'] - $row['kredit'];
                } else {
                    $saldo += $row['kredit'] - $row['debet'];
                }
                $row['saldo'] = $saldo;
            }
            $ledgerEntries = $rows;
        }

        $coa          = $this->coaModel->getActive();
        $isClosed_bb  = $this->jurnalModel->isBukuBesarClosed();
        $isClosed_jp  = $this->jurnalModel->isJurnalPenutupClosed();

        return view('buku_besar/index', [
            'akunList'      => $akunList,
            'ledgerEntries' => $ledgerEntries,
            'selectedAkun'  => $selectedAkun,
            'noAkun'        => $noAkun,
            'dateFrom'      => $dateFrom,
            'dateTo'        => $dateTo,
            'coa'           => $coa,
            'isClosed_bb'   => $isClosed_bb,
            'isClosed_jp'   => $isClosed_jp,
        ]);
    }
}
