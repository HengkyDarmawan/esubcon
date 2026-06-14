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
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Transaction Material Material List</h4>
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
                                <tr>
                                    <td><?= $no+1 ?></td>
                                    <td><strong><?= esc($transaction['code']) ?></strong></td>
                                    <!-- <td><?= date('d/m/Y', strtotime($transaction['date'])) ?></td> -->
                                    <td><?= esc($transaction['date']) ?></td>
                                    <td><?= esc($transaction['vendor']) ?></td>
                                    <td>
                                        <?php if ($transaction['status_cancel'] == 1): ?>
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
                                            <?php if (user_permission('transaction_material.view')) { ?>
                                                <!-- <a href="<?= route('transaction_material.view', $transaction['id']) ?>" 
                                                   class="btn m-1 btn-info btn-sm" 
                                                   data-original-title="View Transaction">
                                                    <i class="fa fa-eye"></i> Detail
                                                </a> -->
                                            <?php } ?>

                                            <?php if ($transaction['status_sj'] == 0 && $transaction['status_cancel'] == 0): ?>
                                                <!-- <button type="button" class="btn m-1 btn-primary btn-sm" onclick="return confirm('Create material order for this purchase order?')">
                                                        <i class="fa fa-download"></i> View PDF PO
                                                    </button> -->
                                                <a href="<?= route("dashboard.transactions.download_po_fg", $transaction['id']) ?>" target="_blank" class="btn m-1 btn-primary btn-sm"><i class="fa fa-download"></i> PDF PO</a>

                                            <?php endif ?>

                                            <a href="<?= route('transaction_material.material', $transaction['id']) ?>" 
                                               class="btn m-1 btn-info btn-sm" 
                                               data-original-title="View Transaction">
                                                <i class="fa fa-box"></i> Material Order
                                            </a>
                                        </div>
                                        <!-- <div class="form-button-action"> -->
                                            <?php if (user_permission('transaction_material.create')) {
                                                // && $transaction['status_sj'] == 0
                                            ?>
                                                <!-- <button type="button" class="btn btn-danger m-1 btn-sm" 
                                                        onclick="deleteTransaction(<?= $transaction['id'] ?>, '<?= esc($transaction['code']) ?>')" 
                                                        data-original-title="Remove">
                                                    <i class="fa fa-trash"></i> Delete
                                                </button> -->
                                                <?php if ($transaction['status_sj'] == 0 && $transaction['status_cancel'] == 0): ?>
                                                    <!-- <button type="button" class="btn btn-warning m-1 btn-sm" 
                                                            onclick="cancelTransaction(<?= $transaction['id'] ?>, '<?= esc($transaction['code']) ?>')" 
                                                            data-original-title="Remove">
                                                        <i class="fa fa-undo"></i> Cancel
                                                    </button> -->
                                                <?php endif ?>
                                            <?php } ?>
                                            <?php if (user_permission('transaction_material.view')) { ?>
                                                <!-- <button type="button" class="btn btn-primary m-1 btn-sm" 
                                                        onclick="flowTransaction(<?= $transaction['id'] ?>, '<?= esc($transaction['code']) ?>')" 
                                                        data-original-title="Remove">
                                                    <i class="fa fa-eye"></i> Flow
                                                </button> -->
                                            <?php } ?>

                                            
                                        <!-- </div> -->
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

<?php if (user_permission('transaction_material.view')) { ?>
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

    <div class="modal fade" id="cancelTransactionModal" tabindex="-1" role="dialog" aria-labelledby="cancelTransactionModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteTransactionModalLabel">Cancel Transaction</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to cancel transaction <strong id="cancelTransactionNumber"></strong>?</p>
                    <p class="text-danger">This action cannot be undone and will also cancel all related transaction details!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <a href="#" id="confirmCancelTransactionBtn" class="btn btn-danger">Do Cancel Transaction</a>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="flowTransactionModal" tabindex="-1" role="dialog" aria-labelledby="flowTransactionModalLabel" aria-hidden="true">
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
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="transaction_id">Product</label>
                            <select class="form-control selectpicker" data-live-search="true" id="transaction_id" name="transaction_id" required>
                                <option value="">Select Transaction</option>
                                <?php foreach ($transaction_raw as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['code']) ?></option>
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
<?php } ?>

<form id="updateStatusForm" method="post" style="display: none;">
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

function deleteTransaction(id, poNumber) {
    $('#deleteTransactionNumber').text(poNumber);
    $('#confirmDeleteTransactionBtn').attr('href', '<?= route_to('transaction_material.delete', 0) ?>'.replace('0', id));
    $('#deleteTransactionModal').modal('show');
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

function flowTransaction(id, poNumber) {
    $('#flowTransactionNumber').text(poNumber);
    $('#flowTransactionModal').modal('show');
}


</script>
<?= $this->endSection() ?>