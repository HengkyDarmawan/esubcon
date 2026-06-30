<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Detail Jurnal Penutup</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($jp['no_jurnal']) ?> — Periode <?= esc($jp['periode']) ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.jurnal_penutup') ?>" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= session()->getFlashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong>No. Jurnal:</strong> <?= esc($jp['no_jurnal']) ?> &nbsp;|&nbsp;
                            <strong>Periode:</strong> <?= esc($jp['periode']) ?> &nbsp;|&nbsp;
                            <strong>Tanggal:</strong> <?= date('d/m/Y', strtotime($jp['tanggal'])) ?> &nbsp;|&nbsp;
                            <strong>Status:</strong>
                            <?php if ($jp['status'] === 'confirmed'): ?>
                                <span class="badge badge-success"><i class="fa fa-check"></i> Dikonfirmasi</span>
                            <?php else: ?>
                                <span class="badge badge-warning"><i class="fa fa-clock"></i> Draft</span>
                            <?php endif ?>
                        </div>
                        <?php if ($jp['status'] === 'draft' && !$isClosed_bb && user_permission('jurnal_penutup.confirm')): ?>
                            <form method="POST" action="<?= route('jurnal_penutup.confirm', [$jp['id']]) ?>"
                                  onsubmit="return confirm('Konfirmasi Jurnal Penutup ini?\n\nPeringatan: Tindakan ini TIDAK DAPAT DIBATALKAN!\n\nSetelah konfirmasi:\n• Semua Jurnal Umum tipe Umum akan dikunci\n• Semua Jurnal Umum tipe AJP akan dikunci')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-check-circle"></i> Konfirmasi Jurnal Penutup
                                </button>
                            </form>
                        <?php endif ?>
                    </div>
                    <?php if ($jp['keterangan']): ?>
                        <div class="mt-1 text-muted"><?= esc($jp['keterangan']) ?></div>
                    <?php endif ?>
                </div>

                <?php if ($jp['status'] === 'draft'): ?>
                    <div class="card-header bg-light">
                        <div class="alert alert-warning mb-0">
                            <i class="fa fa-exclamation-triangle"></i>
                            <strong>Draft</strong> — Periksa entri di bawah sebelum dikonfirmasi.
                            Setelah konfirmasi, dua entri penutup akan dibuat di Jurnal Umum:
                            <ul class="mb-0 mt-1">
                                <li><strong>Penutup Buku Besar</strong> → mengunci semua entri Jurnal Umum tipe Umum</li>
                                <li><strong>Penutup Jurnal Penutup</strong> → mengunci semua entri Jurnal Umum tipe AJP juga</li>
                            </ul>
                        </div>
                    </div>
                <?php endif ?>

                <div class="card-body">
                    <?php if (empty($details)): ?>
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i>
                            Tidak ada akun nominal (Pendapatan/Beban) yang memiliki saldo dalam periode ini.
                            Pastikan sudah ada entri jurnal umum dengan akun pendapatan atau beban.
                        </div>
                    <?php endif ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th>No. Akun</th>
                                    <th>Nama Akun</th>
                                    <th>Keterangan</th>
                                    <th class="text-right">Debet</th>
                                    <th class="text-right">Kredit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($details as $d): ?>
                                    <tr>
                                        <td><?= esc($d['no_akun']) ?></td>
                                        <td><?= esc($d['nama_akun']) ?></td>
                                        <td><?= esc($d['keterangan']) ?></td>
                                        <td class="text-right"><?= $d['debet'] > 0 ? number_format($d['debet'], 2, ',', '.') : '-' ?></td>
                                        <td class="text-right"><?= $d['kredit'] > 0 ? number_format($d['kredit'], 2, ',', '.') : '-' ?></td>
                                    </tr>
                                <?php endforeach ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-secondary font-weight-bold">
                                    <td colspan="3" class="text-right">Total</td>
                                    <td class="text-right"><?= number_format($totalDebet, 2, ',', '.') ?></td>
                                    <td class="text-right"><?= number_format($totalKredit, 2, ',', '.') ?></td>
                                </tr>
                                <?php if (abs($totalDebet - $totalKredit) > 0.01): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-warning">
                                            <i class="fa fa-exclamation-triangle"></i>
                                            Selisih: <?= number_format(abs($totalDebet - $totalKredit), 2, ',', '.') ?>
                                            (perlu pengecekan manual)
                                        </td>
                                    </tr>
                                <?php endif ?>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <?php if ($jp['status'] === 'confirmed' && $jp['confirmed_at']): ?>
                    <div class="card-footer text-muted small">
                        Dikonfirmasi pada: <?= date('d/m/Y H:i', strtotime($jp['confirmed_at'])) ?>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
