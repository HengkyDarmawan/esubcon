<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Transaction Service</h2>
                <h5 class="text-white op-7 mb-2">Kelola transaction service</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <?php if (user_permission('transactionservice.create')): ?>
                    <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#importModal">
                        <i class="fa fa-upload"></i> Import Excel
                    </button>
                    <a href="<?= route('transaction_service.downloadTemplate') ?>" class="btn btn-white btn-border btn-round">
                        <i class="fa fa-download"></i> Download Template
                    </a>
                <?php endif ?>
                <div class="btn-group ml-2" role="group">
                    <form action="">
                        <input type="date" name="date_from" class="form-control" value="<?= $dateFrom ?>" style="width: auto; display: inline-block; margin-right: 5px;">
                        <input type="date" name="date_to" class="form-control" value="<?= $dateTo ?>" style="width: auto; display: inline-block; margin-right: 10px;">
                        <button class="btn btn-secondary" type="submit">
                            <i class="fa fa-refresh"></i> Filter
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Berhasil!</strong> <?= session()->getFlashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Transaction Service List</h4>
                        <?php if (user_permission('transactionservice.delete')): ?>
                            <!-- <a href="?show_deleted=<?= $showDeleted ? '0' : '1' ?>&date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>"
                               class="btn btn-sm <?= $showDeleted ? 'btn-warning' : 'btn-outline-secondary' ?>">
                                <i class="fa fa-trash"></i> <?= $showDeleted ? 'Sembunyikan Terhapus' : 'Tampilkan Terhapus' ?>
                            </a> -->
                        <?php endif ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="tsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Kode</th>
                                    <th>Tanggal</th>
                                    <th>Vendor</th>
                                    <th>Status</th>
                                    <th style="width: 20%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $no => $trx): ?>
                                <?php $isDeleted = ! empty($trx['deleted_at']); ?>
                                <tr class="<?= $isDeleted ? 'table-danger' : '' ?>">
                                    <td><?= $no + 1 ?></td>
                                    <td>
                                        <strong><?= esc($trx['code']) ?></strong>
                                        <?= $isDeleted ? ' <span class="badge badge-danger">Dihapus</span>' : '' ?>
                                    </td>
                                    <td><?= esc($trx['date']) ?></td>
                                    <td><?= esc($trx['vendor']) ?></td>
                                    <td>
                                        <?php if ($isDeleted): ?>
                                            <span class="badge badge-danger">Dihapus</span>
                                        <?php elseif ((int) $trx['status'] === 1): ?>
                                            <span class="badge badge-success">Selesai</span>
                                        <?php else: ?>
                                            <span class="badge badge-info">Draft</span>
                                        <?php endif ?>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('transactionservice.view') && ! $isDeleted): ?>
                                                <a href="<?= route('transaction_service.view', $trx['id']) ?>"
                                                   class="btn m-1 btn-info btn-sm" title="Detail">
                                                    <i class="fa fa-eye"></i> Detail
                                                </a>
                                            <?php endif ?>
                                            <?php if (! $isDeleted): ?>
                                                <a href="<?= route_to('dashboard.transactions.download_po_service', $trx['id']) ?>"
                                                   target="_blank" class="btn m-1 btn-primary btn-sm">
                                                    <i class="fa fa-download"></i> PDF
                                                </a>
                                            <?php endif ?>
                                            <?php if ($isDeleted && user_permission('transactionservice.delete')): ?>
                                                <!-- <a href="<?= route_to('transaction_service.restore', $trx['id']) ?>"
                                                   class="btn m-1 btn-success btn-sm"
                                                   onclick="return confirm('Pulihkan transaksi <?= esc($trx['code']) ?>?')">
                                                    <i class="fa fa-undo"></i> Pulihkan
                                                </a> -->
                                            <?php endif ?>
                                            <?php if (! $isDeleted && user_permission('transactionservice.delete')): ?>
                                                <button type="button" class="btn btn-warning m-1 btn-sm"
                                                        onclick="softDelete(<?= $trx['id'] ?>, '<?= esc($trx['code']) ?>')"
                                                        title="Hapus">
                                                    <i class="fa fa-trash"></i> Hapus
                                                </button>
                                            <?php endif ?>
                                            <?php if (user_permission('transactionservice.force_delete')): ?>
                                                <!-- <button type="button" class="btn btn-danger m-1 btn-sm"
                                                        onclick="hardDelete(<?= $trx['id'] ?>, '<?= esc($trx['code']) ?>')"
                                                        title="Hapus Permanen">
                                                    <i class="fa fa-times"></i> Hapus Permanen
                                                </button> -->
                                            <?php endif ?>
                                        </div>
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

<?php if (user_permission('transactionservice.create')): ?>
    <div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importModalLabel">Import Transaksi Service</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('transaction_service.import') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="excel_file">File Excel</label>
                            <input type="file" class="form-control-file" id="excel_file" name="excel_file" accept=".xlsx,.xls" required>
                            <small class="form-text text-muted">
                                Upload file Excel berisi data transaksi service.
                                <a href="<?= route('transaction_service.downloadTemplate') ?>">Download template</a>
                            </small>
                        </div>
                        <div class="alert alert-info">
                            <strong>Catatan:</strong> Data akan dipreview terlebih dahulu sebelum disimpan.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif ?>

<!-- Modal Soft Delete -->
<div class="modal fade" id="softDeleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p>Yakin ingin menghapus transaksi <strong id="softDeleteCode"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <a id="softDeleteBtn" href="#" class="btn btn-warning">Hapus</a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Hard Delete -->
<div class="modal fade" id="hardDeleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger">Hapus Permanen</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <strong>Peringatan!</strong> Tindakan ini tidak dapat dibatalkan.
                </div>
                <p>Yakin ingin menghapus permanen transaksi <strong id="hardDeleteCode"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <a id="hardDeleteBtn" href="#" class="btn btn-danger">Hapus Permanen</a>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(document).ready(function() {
        var table = $('#tsTable').DataTable({
            order: [],
            columnDefs: [
                { targets: 0, orderable: false }
            ]
        });

        table.on('order.dt search.dt draw.dt', function() {
            let i = 1;
            table.column(0, { search: 'applied', order: 'applied', page: 'current' })
                 .nodes()
                 .each(function(cell) { cell.innerHTML = i++; });
        }).draw();
    });

    function softDelete(id, code) {
        $('#softDeleteCode').text(code);
        $('#softDeleteBtn').attr('href', '<?= route_to('transaction_service.delete', 0) ?>'.replace('0', id));
        $('#softDeleteModal').modal('show');
    }

    function hardDelete(id, code) {
        $('#hardDeleteCode').text(code);
        $('#hardDeleteBtn').attr('href', '<?= route_to('transaction_service.destroy', 0) ?>'.replace('0', id));
        $('#hardDeleteModal').modal('show');
    }
</script>
<?= $this->endSection() ?>
