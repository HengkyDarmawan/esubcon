<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Jurnal Penutup</h2>
                <h5 class="text-white op-7 mb-2">Generate dan konfirmasi jurnal penutup</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <?php if (!$isClosed_bb && user_permission('jurnal_penutup.generate')): ?>
                    <button class="btn btn-white btn-border btn-round" data-toggle="modal" data-target="#generateModal">
                        <i class="fa fa-magic"></i> Generate Jurnal Penutup
                    </button>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if ($isClosed_jp): ?>
        <div class="alert alert-danger">
            <i class="fa fa-lock"></i> <strong>Jurnal Penutup telah dikonfirmasi.</strong>
            Semua jurnal umum (Umum &amp; AJP) telah dikunci secara permanen.
        </div>
    <?php elseif ($isClosed_bb): ?>
        <div class="alert alert-warning">
            <i class="fa fa-lock"></i> <strong>Buku Besar telah ditutup.</strong>
            Entri Jurnal Umum tipe Umum sudah terkunci. Tipe AJP masih bisa diedit.
        </div>
    <?php endif ?>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <strong>Berhasil!</strong> <?= session()->getFlashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>Error!</strong> <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif ?>

    <!-- Info Closing Status -->
    <div class="row mb-3">
        <div class="col-md-6">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center <?= $isClosed_bb ? 'text-warning' : 'text-success' ?> bubble-shadow-small">
                                <i class="fas <?= $isClosed_bb ? 'fa-lock' : 'fa-unlock' ?>"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Status Buku Besar</p>
                                <h4 class="card-title"><?= $isClosed_bb ? 'Ditutup' : 'Aktif' ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center <?= $isClosed_jp ? 'text-danger' : 'text-success' ?> bubble-shadow-small">
                                <i class="fas <?= $isClosed_jp ? 'fa-lock' : 'fa-unlock' ?>"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Status Jurnal Penutup</p>
                                <h4 class="card-title"><?= $isClosed_jp ? 'Ditutup' : 'Aktif' ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Daftar Jurnal Penutup</h4></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="jpTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>No. Jurnal</th>
                                    <th>Periode</th>
                                    <th>Tanggal</th>
                                    <th>Keterangan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($list as $i => $jp): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td><?= esc($jp['no_jurnal']) ?></td>
                                        <td><?= esc($jp['periode']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($jp['tanggal'])) ?></td>
                                        <td><?= esc($jp['keterangan']) ?></td>
                                        <td>
                                            <?php if ($jp['status'] === 'confirmed'): ?>
                                                <span class="badge badge-success"><i class="fa fa-check"></i> Dikonfirmasi</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning"><i class="fa fa-clock"></i> Draft</span>
                                            <?php endif ?>
                                        </td>
                                        <td>
                                            <a href="<?= route('jurnal_penutup.view', [$jp['id']]) ?>" class="btn btn-sm btn-info">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            <?php if ($jp['status'] === 'draft' && !$isClosed_bb): ?>
                                                <?php if (user_permission('jurnal_penutup.confirm')): ?>
                                                    <form method="POST" action="<?= route('jurnal_penutup.confirm', [$jp['id']]) ?>" class="d-inline"
                                                          onsubmit="return confirm('Konfirmasi Jurnal Penutup ini? Tindakan ini akan mengunci semua Jurnal Umum dan tidak dapat dibatalkan!')">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            <i class="fa fa-check"></i> Konfirmasi
                                                        </button>
                                                    </form>
                                                <?php endif ?>
                                                <?php if (user_permission('jurnal_penutup.generate')): ?>
                                                    <a href="<?= route('jurnal_penutup.delete', [$jp['id']]) ?>"
                                                       class="btn btn-sm btn-danger"
                                                       onclick="return confirm('Hapus draft ini?')">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
                                                <?php endif ?>
                                            <?php endif ?>
                                        </td>
                                    </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Generate -->
<div class="modal fade" id="generateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= route('jurnal_penutup.generate') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-magic"></i> Generate Jurnal Penutup</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        Sistem akan generate entri penutup dari saldo akun Pendapatan dan Beban dalam periode yang dipilih.
                        Setelah generate, Anda bisa review sebelum konfirmasi.
                    </div>
                    <div class="form-group">
                        <label>Periode <span class="text-danger">*</span></label>
                        <input type="month" name="periode" class="form-control" value="<?= date('Y-m') ?>" required>
                        <small class="form-text text-muted">Format: YYYY-MM (contoh: 2026-06)</small>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Jurnal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-t') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Opsional">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-magic"></i> Generate
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$('#jpTable').DataTable({ pageLength: 25, order: [[2, 'desc']], columnDefs: [{ orderable: false, targets: 6 }] });
</script>
<?= $this->endSection() ?>
