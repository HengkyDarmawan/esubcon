<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Transactions Management</h2>
                <h5 class="text-white op-7 mb-2">Manage purchase order transactions</h5>
            </div>
            <?php if (user_permission('transactions.view')) { ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#importModal">
                        <i class="fa fa-upload"></i> Import Excel
                    </button>
                    <a href="<?= route('transactions.downloadTemplate') ?>" class="btn btn-white btn-border btn-round">
                        <i class="fa fa-download"></i> Download Template
                    </a>
                </div>
            <?php } ?>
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
                                <h4 class="card-title"><?= $stats['total'] ?? 0 ?></h4>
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
                                <i class="flaticon-file"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Draft</p>
                                <h4 class="card-title"><?= $stats['draft'] ?? 0 ?></h4>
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
                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                <i class="flaticon-success"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Approved</p>
                                <h4 class="card-title"><?= $stats['approved'] ?? 0 ?></h4>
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
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Transactions List</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="transactionsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>PO Number</th>
                                    <th>PR Number</th>
                                    <th>Vendor</th>
                                    <th>PO Date</th>
                                    <th>Status</th>
                                    <th>Total Amount</th>
                                    <th style="width: 15%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td></td>
                                    <td><strong><?= esc($transaction['po_number']) ?></strong></td>
                                    <td><?= esc($transaction['pr_number']) ?></td>
                                    <td><?= esc($transaction['buyer_name']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($transaction['po_date'])) ?></td>
                                    <td>
                                        <?php if ($transaction['status'] === 'draft'): ?>
                                            <span class="badge badge-warning">Draft</span>
                                        <?php elseif ($transaction['status'] === 'pending'): ?>
                                            <span class="badge badge-info">Pending</span>
                                        <?php elseif ($transaction['status'] === 'approved'): ?>
                                            <span class="badge badge-success">Approved</span>
                                        <?php elseif ($transaction['status'] === 'rejected'): ?>
                                            <span class="badge badge-danger">Rejected</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><?= ucfirst($transaction['status']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right">
                                        <strong><?= number_format($transaction['total_amount'] ?? 0, 0) ?></strong>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('transactions.view')) { ?>
                                                <a href="<?= route('transactions.view', $transaction['id']) ?>" 
                                                   class="btn btn-link btn-info btn-lg" 
                                                   data-original-title="View Transaction">
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                            <?php } ?>

                                            <?php if (user_permission('transactions.view')) { ?>
                                                <a href="<?= route('transactions.edit', $transaction['id']) ?>" 
                                                   class="btn btn-link btn-primary btn-lg" 
                                                   data-original-title="Edit Transaction">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                            <?php } ?>

                                            <?php if (user_permission('transactions.view')) { ?>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deleteTransaction(<?= $transaction['id'] ?>, '<?= esc($transaction['po_number']) ?>')" 
                                                        data-original-title="Remove">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('transactions.view') && $transaction['status'] !== 'cancelled' && $transaction['status'] !== 'completed') { ?>
                                                <div class="dropdown">
                                                    <button class="btn btn-link btn-secondary btn-lg" type="button" data-toggle="dropdown">
                                                        <i class="fa fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="dropdown-menu">
                                                        <?php if ($transaction['status'] == 'draft'): ?>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'check_stock')">
                                                                <i class="fa fa-clock text-info"></i> check_stock
                                                            </a>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'pending')">
                                                                <i class="fa fa-clock text-info"></i> pending
                                                            </a>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'rejected')">
                                                                <i class="fa fa-clock text-info"></i> rejected
                                                            </a>
                                                        <?php endif; ?>

                                                        <?php if ($transaction['status'] == 'pending'): ?>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'check_stock')">
                                                                <i class="fa fa-check text-success"></i> check_stock
                                                            </a>
                                                        <?php endif; ?>

                                                        <?php if ($transaction['status'] == 'check_stock'): ?>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'delivery_item_to_subcon')">
                                                                <i class="fa fa-times text-danger"></i> delivery_item_to_subcon
                                                            </a>
                                                        <?php endif; ?>

                                                        <?php if ($transaction['status'] == 'delivery_item_to_subcon'): ?>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'item_accepted_subcon')">
                                                                <i class="fa fa-times text-danger"></i> item_accepted_subcon
                                                            </a>
                                                        <?php endif; ?>

                                                        <?php if ($transaction['status'] == 'item_accepted_subcon'): ?>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'process_production')">
                                                                <i class="fa fa-times text-danger"></i> process_production
                                                            </a>
                                                        <?php endif; ?>

                                                        <?php if ($transaction['status'] == 'process_production'): ?>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'delivery')">
                                                                <i class="fa fa-times text-danger"></i> delivery
                                                            </a>
                                                        <?php endif; ?>

                                                        <?php if ($transaction['status'] == 'delivery'): ?>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'accept_delivery')">
                                                                <i class="fa fa-times text-danger"></i> accept_delivery
                                                            </a>
                                                        <?php endif; ?>

                                                        <?php if ($transaction['status'] == 'accept_delivery'): ?>
                                                            <a class="dropdown-item" href="#" onclick="updateStatus(<?= $transaction['id'] ?>, 'completed')">
                                                                <i class="fa fa-times text-danger"></i> completed
                                                            </a>
                                                        <?php endif; ?>

                                                    </div>
                                                </div>
                                            <?php } ?>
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

<?php if (user_permission('transactions.view')) { ?>
    <div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importModalLabel">Import Purchase Order</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('transactions.import') ?>" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="excel_file">Excel File</label>
                            <input type="file" class="form-control-file" id="excel_file" name="excel_file" accept=".xlsx,.xls" required>
                            <small class="form-text text-muted">
                                Upload Excel file containing purchase order data. 
                                <a href="<?= route('transactions.downloadTemplate') ?>" target="_blank">Download template</a>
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

<?php if (user_permission('transactions.view')) { ?>
    <div class="modal fade" id="deleteTransactionModal" tabindex="-1" role="dialog" aria-labelledby="deleteTransactionModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteTransactionModalLabel">Delete Transaction</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete transaction <strong id="deleteTransactionNumber"></strong>?</p>
                    <p class="text-danger">This action cannot be undone and will also delete all related transaction details!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteTransactionBtn" class="btn btn-danger">Delete</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<form id="updateStatusForm" method="post" style="display: none;">
    <input type="hidden" id="statusInput" name="status">
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#transactionsTable').DataTable({
        order: [[4, 'desc']],
        columnDefs: [
            {
                targets: 0,
                orderable: false
            },
            {
                targets: 6, 
                type: 'num-fmt'
            }
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]]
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

function deleteTransaction(id, poNumber) {
    $('#deleteTransactionNumber').text(poNumber);
    $('#confirmDeleteTransactionBtn').attr('href', '<?= route_to('transactions.delete', 0) ?>'.replace('0', id));
    $('#deleteTransactionModal').modal('show');
}

function updateStatus(id, status) {
    if (confirm('Are you sure you want to update the status to ' + status + '?')) {
        $('#updateStatusForm').attr('action', '<?= route_to('transactions.updateStatus', 0) ?>'.replace('0', id));
        $('#statusInput').val(status);
        $('#updateStatusForm').submit();
    }
}

function checkAction() {
    setInterval(() => {
        const button = $('.form-button-action').find('button, a');
        if (button.length <= 0) {
            $('.form-button-action').html('~');
        }
    }, 1000);
}
checkAction();
</script>
<?= $this->endSection() ?>