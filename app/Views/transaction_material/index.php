<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Transaction Material Material Management</h2>
                <h5 class="text-white op-7 mb-2">Manage purchase order transactions</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <div class="btn-group ml-2" role="group">
                    <?php if (user_permission('transaction_material.create')) { ?>
                    <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addTransactionModal">
                        <i class="fa fa-plus"></i> Add Material Transaction
                    </button>
                    <?php } ?>
                    <form action="" >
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
            <strong>Success!</strong> <?= session()->getFlashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Validation Errors:</strong>
            <ul class="mb-0">
                <?php foreach (session()->getFlashdata('errors') as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (isset($stats)): ?>
    <div class="row mt--2">
        <div class="col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body ">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                <i class="flaticon-analytics"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Total POs</p>
                                <h4 class="card-title"><?= $stats['total_pos'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                <i class="flaticon-time"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Pending</p>
                                <h4 class="card-title"><?= $stats['pending'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                <i class="flaticon-time"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">SJ</p>
                                <h4 class="card-title"><?= $stats['status_sj'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                <i class="flaticon-success"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Finish</p>
                                <h4 class="card-title"><?= $stats['status_bill'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Transaction Material List</h4>
                        <?php if (user_permission('transaction_material.delete')): ?>
                        <!-- <a href="?show_deleted=<?= $showDeleted ? '0' : '1' ?>&date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>"
                           class="btn btn-sm <?= $showDeleted ? 'btn-warning' : 'btn-outline-secondary' ?>">
                            <i class="fa fa-trash"></i> <?= $showDeleted ? 'Sembunyikan Terhapus' : 'Tampilkan Terhapus' ?>
                        </a> -->
                        <?php endif ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="transactionsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Date</th>
                                    <th>Vendor</th>
                                    <th>Status</th>
                                    <th style="width: 15%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $no => $transaction): ?>
                                <?php $isDeleted = !empty($transaction['deleted_at']); ?>
                                <tr class="<?= $isDeleted ? 'table-danger' : '' ?>">
                                    <td><?= $no+1 ?></td>
                                    <td><strong><?= esc($transaction['code']) ?></strong><?= $isDeleted ? ' <span class="badge badge-danger">Dihapus</span>' : '' ?></td>
                                    <td><?= esc($transaction['date']) ?></td>
                                    <td><?= esc($transaction['vendor']) ?></td>
                                    <td>
                                        <?php if ($isDeleted): ?>
                                            <span class="badge badge-danger">Dihapus</span>
                                        <?php elseif ($transaction['status_cancel'] == 1): ?>
                                            <span class="badge badge-danger">Cancel</span>
                                        <?php elseif ($transaction['status_sj'] == 0): ?>
                                            <span class="badge badge-info">Check PO Material by Subcon</span>
                                        <?php elseif ($transaction['status_sj'] == 1): ?>
                                            <span class="badge badge-info">Check PO Material by IRC</span>
                                        <?php elseif ($transaction['status_sj'] == 2): ?>
                                            <span class="badge badge-info">PO Material process Deliver</span>
                                        <?php elseif ($transaction['status_sj'] == 3): ?>
                                            <span class="badge badge-info">Finished</span>
                                        <?php endif ?>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (!$isDeleted): ?>
                                                <a href="<?= route('transaction_material.material', $transaction['id']) ?>"
                                                   class="btn m-1 btn-info btn-sm" title="Material Order">
                                                    <i class="fa fa-box"></i> Material Order
                                                </a>
                                            <?php endif ?>
                                            <?php if ($isDeleted && user_permission('transaction_material.delete')): ?>
                                                <!-- <a href="<?= route_to('transaction_material.restore', $transaction['id']) ?>"
                                                   class="btn m-1 btn-success btn-sm"
                                                   onclick="return confirm('Pulihkan transaction <?= esc($transaction['code']) ?>?')">
                                                    <i class="fa fa-undo"></i> Pulihkan
                                                </a> -->
                                            <?php endif ?>
                                            <?php if (!$isDeleted && user_permission('transaction_material.delete')): ?>
                                                <button type="button" class="btn btn-warning m-1 btn-sm"
                                                        onclick="softDeleteTransaction(<?= $transaction['id'] ?>, '<?= esc($transaction['code']) ?>')"
                                                        title="Nonaktifkan">
                                                    <i class="fa fa-trash"></i> Hapus
                                                </button>
                                            <?php endif ?>
                                            <?php if (user_permission('transaction_material.force_delete')): ?>
                                                <!-- <button type="button" class="btn btn-danger m-1 btn-sm"
                                                        onclick="hardDeleteTransaction(<?= $transaction['id'] ?>, '<?= esc($transaction['code']) ?>')"
                                                        title="Hapus Permanen">
                                                    <i class="fa fa-times"></i> Hapus Permanen
                                                </button> -->
                                            <?php endif ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (user_permission('transaction_material.view')) { ?>
    <div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importModalLabel">Import Purchase Order</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('transaction_material.import') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="excel_file">Excel File</label>
                            <input type="file" class="form-control-file" id="excel_file" name="excel_file" accept=".xlsx,.xls" required>
                            <small class="form-text text-muted">
                                Upload Excel file containing purchase order data. 
                                <a href="<?= base_url('files/Template-import.xlsx') ?>" target="_blank">Download template</a>
                            </small>
                        </div>
                        <div class="alert alert-info">
                            <strong>Note:</strong> The uploaded data will be saved as draft initially. You can review and modify before finalizing.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('transaction_material.delete')): ?>
    <div class="modal fade" id="softDeleteModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nonaktifkan Transaction</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p>Nonaktifkan transaction <strong id="softDeleteCode"></strong>?</p>
                    <p class="text-warning">Transaction akan disembunyikan tapi bisa dipulihkan kembali.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmSoftDeleteBtn" class="btn btn-warning">Nonaktifkan</a>
                </div>
            </div>
        </div>
    </div>
<?php endif ?>

<?php if (user_permission('transaction_material.force_delete')): ?>
    <div class="modal fade" id="hardDeleteModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Permanen Transaction</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p>Hapus permanen transaction <strong id="hardDeleteCode"></strong>?</p>
                    <p class="text-danger"><strong>Tindakan ini tidak bisa dibatalkan.</strong> Semua data detail akan ikut terhapus.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmHardDeleteBtn" class="btn btn-danger">Hapus Permanen</a>
                </div>
            </div>
        </div>
    </div>
<?php endif ?>
<?php if (user_permission('transaction_material.create')): ?>
    <div class="modal fade" id="addTransactionModal" tabindex="-1" role="dialog" aria-labelledby="addTransactionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addTransactionModalLabel">Add Material Transaction</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= base_url('transaction_material/preview') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="transaction_id">Schedule / Vendor</label>
                            <select class="form-control selectpicker" data-live-search="true" id="transaction_id" name="transaction_id" required>
                                <option value="">-- Pilih Schedule --</option>
                                <?php foreach ($transaction_raw as $unit): ?>
                                    <option value="<?= $unit['id'] ?>">
                                        <?= esc($unit['code']) ?> &mdash; <?= esc($unit['vendor']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Preview Material Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<form id="updateStatusForm" method="post" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" id="statusInput" name="status">
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#transactionsTable').DataTable({
        order: [],
        columnDefs: [
            {
                targets: 0,
                orderable: false
            }
        ]
    });

    table.on('order.dt search.dt draw.dt', function() {
        let i = 1;
        table.column(0, {search:'applied', order:'applied', page:'current'})
             .nodes()
             .each(function(cell) {
                 cell.innerHTML = i++;
             });
    }).draw();
});

function softDeleteTransaction(id, code) {
    $('#softDeleteCode').text(code);
    $('#confirmSoftDeleteBtn').attr('href', '<?= route_to('transaction_material.delete', 0) ?>'.replace('0', id));
    $('#softDeleteModal').modal('show');
}

function hardDeleteTransaction(id, code) {
    $('#hardDeleteCode').text(code);
    $('#confirmHardDeleteBtn').attr('href', '<?= route_to('transaction_material.destroy', 0) ?>'.replace('0', id));
    $('#hardDeleteModal').modal('show');
}

function cancelTransaction(id, poNumber) {
    $('#cancelTransactionNumber').text(poNumber);
    $('#confirmCancelTransactionBtn').attr('href', '<?= route_to('transaction_material.cancel', 0) ?>'.replace('0', id));
    $('#cancelTransactionModal').modal('show');
}

function updateStatus(id, status) {
    if (confirm('Are you sure you want to update the status to ' + status + '?')) {
        $('#updateStatusForm').attr('action', '<?= route_to('transaction_material.updateStatus', 0) ?>'.replace('0', id));
        $('#statusInput').val(status);
        $('#updateStatusForm').submit();
    }
}


</script>
<?= $this->endSection() ?>