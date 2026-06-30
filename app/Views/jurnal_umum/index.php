<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Jurnal Umum</h2>
                <h5 class="text-white op-7 mb-2">Kelola entri jurnal umum dan AJP</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <?php if (user_permission('jurnal_umum.create') && !$isClosed_jp): ?>
                    <a href="<?= route('jurnal_umum.create') ?>" class="btn btn-white btn-border btn-round">
                        <i class="fa fa-plus"></i> Tambah Jurnal
                    </a>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if ($isClosed_jp): ?>
        <div class="alert alert-danger">
            <i class="fa fa-lock"></i> <strong>Jurnal Penutup telah dikonfirmasi.</strong>
            Semua entri Jurnal Umum (Umum &amp; AJP) telah dikunci dan tidak dapat diedit.
        </div>
    <?php elseif ($isClosed_bb): ?>
        <div class="alert alert-warning">
            <i class="fa fa-lock"></i> <strong>Buku Besar telah ditutup.</strong>
            Entri tipe <strong>Umum</strong> sudah dikunci. Entri tipe <strong>AJP</strong> masih bisa diedit.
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

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
                        <div class="mr-2">
                            <label class="small mb-0">Dari</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" value="<?= $dateFrom ?>">
                        </div>
                        <div class="mr-2">
                            <label class="small mb-0">Sampai</label>
                            <input type="date" name="date_to" class="form-control form-control-sm" value="<?= $dateTo ?>">
                        </div>
                        <div class="mr-2">
                            <label class="small mb-0">Tipe</label>
                            <select name="tipe" class="form-control form-control-sm">
                                <option value="">Semua</option>
                                <option value="umum" <?= $tipeFilter === 'umum' ? 'selected' : '' ?>>Umum</option>
                                <option value="AJP" <?= $tipeFilter === 'AJP' ? 'selected' : '' ?>>AJP</option>
                                <option value="penutup_bb" <?= $tipeFilter === 'penutup_bb' ? 'selected' : '' ?>>Penutup Buku Besar</option>
                                <option value="penutup_jp" <?= $tipeFilter === 'penutup_jp' ? 'selected' : '' ?>>Penutup Jurnal Penutup</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-sm btn-secondary"><i class="fa fa-filter"></i> Filter</button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="juTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>No. Jurnal</th>
                                    <th>Tanggal</th>
                                    <th>Keterangan</th>
                                    <th>Tipe</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entries as $i => $entry): ?>
                                    <?php
                                        $tipe     = $entry['tipe'];
                                        $isSystem = in_array($tipe, ['penutup_bb', 'penutup_jp']);
                                        $locked   = false;
                                        if ($tipe === 'umum' && ($isClosed_bb || $isClosed_jp)) {
                                            $locked = true;
                                        }
                                        if ($tipe === 'AJP' && $isClosed_jp) {
                                            $locked = true;
                                        }
                                        if ($isSystem) {
                                            $locked = true;
                                        }
                                    ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td><?= esc($entry['no_jurnal']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($entry['tanggal'])) ?></td>
                                        <td><?= esc($entry['keterangan']) ?></td>
                                        <td>
                                            <?php if ($tipe === 'umum'): ?>
                                                <span class="badge badge-primary">Umum</span>
                                            <?php elseif ($tipe === 'AJP'): ?>
                                                <span class="badge badge-info">AJP</span>
                                            <?php elseif ($tipe === 'penutup_bb'): ?>
                                                <span class="badge badge-warning">Penutup Buku Besar</span>
                                            <?php elseif ($tipe === 'penutup_jp'): ?>
                                                <span class="badge badge-danger">Penutup Jurnal Penutup</span>
                                            <?php endif ?>
                                        </td>
                                        <td>
                                            <?php if ($locked): ?>
                                                <span class="badge badge-secondary"><i class="fa fa-lock"></i> Terkunci</span>
                                            <?php else: ?>
                                                <span class="badge badge-success"><i class="fa fa-unlock"></i> Aktif</span>
                                            <?php endif ?>
                                        </td>
                                        <td>
                                            <a href="<?= route('jurnal_umum.view', [$entry['id']]) ?>" class="btn btn-sm btn-info">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            <?php if (!$locked && !$isSystem && user_permission('jurnal_umum.edit')): ?>
                                                <a href="<?= route('jurnal_umum.edit', [$entry['id']]) ?>" class="btn btn-sm btn-warning">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                            <?php endif ?>
                                            <?php if (!$locked && !$isSystem && user_permission('jurnal_umum.delete')): ?>
                                                <a href="<?= route('jurnal_umum.delete', [$entry['id']]) ?>"
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Hapus jurnal <?= esc($entry['no_jurnal']) ?>?')">
                                                    <i class="fa fa-trash"></i>
                                                </a>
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
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$('#juTable').DataTable({
    pageLength: 25,
    order: [[2, 'asc'], [1, 'asc']],
    columnDefs: [{ orderable: false, targets: 6 }]
});
</script>
<?= $this->endSection() ?>
