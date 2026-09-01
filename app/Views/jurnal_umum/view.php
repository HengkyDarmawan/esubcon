<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Detail Jurnal</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($entry['no_jurnal']) ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.jurnal_umum') ?>" class="btn btn-white btn-border btn-round">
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
                            <strong>No. Jurnal:</strong> <?= esc($entry['no_jurnal']) ?> &nbsp;|&nbsp;
                            <strong>Tanggal:</strong> <?= date('d/m/Y', strtotime($entry['tanggal'])) ?> &nbsp;|&nbsp;
                            <strong>Tipe:</strong>
                            <?php
                                $badgeMap = ['umum' => 'primary', 'AJP' => 'info', 'penutup_bb' => 'warning', 'penutup_jp' => 'danger'];
                                $labelMap = ['umum' => 'Umum', 'AJP' => 'AJP', 'penutup_bb' => 'Penutup Buku Besar', 'penutup_jp' => 'Penutup Jurnal Penutup'];
                                $badge    = $badgeMap[$entry['tipe']] ?? 'secondary';
                                $label    = $labelMap[$entry['tipe']] ?? $entry['tipe'];
                            ?>
                            <span class="badge badge-<?= $badge ?>"><?= $label ?></span>
                        </div>
                    </div>
                    <?php if (!empty($entry['keterangan'])): ?>
                        <div class="mt-1 text-muted"><?= esc($entry['keterangan']) ?></div>
                    <?php endif ?>
                </div>
                <div class="card-body">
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
                                    <td class="text-right"><?= number_format(array_sum(array_column($details, 'debet')), 2, ',', '.') ?></td>
                                    <td class="text-right"><?= number_format(array_sum(array_column($details, 'kredit')), 2, ',', '.') ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
