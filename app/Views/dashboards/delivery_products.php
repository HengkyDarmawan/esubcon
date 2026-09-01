<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex justify-content-between">
            <div>
                <h2 class="text-white pb-2 fw-bold">Delivery Product Management</h2>
                <h5 class="text-white op-7 mb-2">Manage delivery products to customers</h5>
            </div>
            <?php if (user_permission('deliveryproducts.create')) { ?>
                <div class="d-flex align-items-end">
                    <div class="ml-md-auto py-2 py-md-0">
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addDeliveryModal">
                            <i class="fa fa-plus"></i> Create Delivery Product
                        </button>
                    </div>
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

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Delivery Products</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <form method="get" action="<?= route('dashboard.deliveryproducts') ?>">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Status</label>
                                            <select name="status" class="form-control">
                                                <option value="">All Status</option>
                                                <option value="pending" <?= ($filters['status'] ?? '') == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="confirm" <?= ($filters['status'] ?? '') == 'confirm' ? 'selected' : '' ?>>Confirmed</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Transaksi</label>
                                            <select name="transaction_id" class="form-control">
                                                <option value="">Semua Transaksi</option>
                                                <?php foreach ($allTransactions as $tx): ?>
                                                    <option value="<?= $tx['id'] ?>" <?= ($filters['transaction_id'] ?? '') == $tx['id'] ? 'selected' : '' ?>>
                                                        <?= esc($tx['code']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Date From</label>
                                            <input type="date" name="date_from" class="form-control" value="<?= $filters['date_from'] ?? '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Date To</label>
                                            <input type="date" name="date_to" class="form-control" value="<?= $filters['date_to'] ?? '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Search</label>
                                            <input type="text" name="search" class="form-control" placeholder="Code or Transaction" value="<?= $filters['search'] ?? '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <div>
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fa fa-search"></i> Filter
                                                </button>
                                                <a href="<?= route('dashboard.deliveryproducts') ?>" class="btn btn-default btn-sm">
                                                    <i class="fa fa-refresh"></i> Reset
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="deliveryTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Transaction</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th style="width: 15%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($deliveryProducts as $no => $delivery): ?>
                                <tr>
                                    <td><?= $no+1 ?></td>
                                    <td><strong><?= $delivery['code'] ?></strong></td>
                                    <td><?= esc($delivery['all_transaction_codes'] ?? '-') ?></td>
                                    <td><?= date('d/m/Y', strtotime($delivery['date'])) ?></td>
                                    <td>
                                        <?php if ($delivery['status'] === 'pending'): ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Confirmed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($delivery['created_at'])) ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <button type="button" class="btn btn-link btn-info btn-lg"
                                                    onclick="viewDelivery(<?= $delivery['id'] ?>)"
                                                    data-toggle="tooltip" title="View Details">
                                                <i class="fa fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-link btn-primary btn-lg"
                                                    onclick="window.open('<?= route_to('dashboard.transactions.delivery-sj', $delivery['id']) ?>')"
                                                    data-toggle="tooltip" title="SJ Delivery">
                                                <i class="fa fa-file-invoice"></i>
                                            </button>

                                            <?php if ($delivery['status'] === 'confirm' && user_permission('deliveryproducts.process')): ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg"
                                                        onclick="window.open('<?= route_to('dashboard.transactions.delivery-po-gr', $delivery['id']) ?>')"
                                                        data-toggle="tooltip" title="PO GR Delivery">
                                                    <i class="fas fa-file-download"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($delivery['status'] === 'pending' && user_permission('deliveryproducts.edit')): ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg"
                                                        onclick="editDelivery(<?= $delivery['id'] ?>)"
                                                        data-toggle="tooltip" title="Edit">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($delivery['status'] === 'pending' && user_permission('deliveryproducts.process')): ?>
                                                <button type="button" class="btn btn-link btn-success btn-lg"
                                                        onclick="confirmDelivery(<?= $delivery['id'] ?>)"
                                                        data-toggle="tooltip" title="Confirm Delivery">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($delivery['status'] === 'pending' && user_permission('deliveryproducts.delete')): ?>
                                                <button type="button" class="btn btn-link btn-danger"
                                                        onclick="deleteDelivery(<?= $delivery['id'] ?>)"
                                                        data-toggle="tooltip" title="Delete">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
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

<?php if (user_permission('deliveryproducts.create')) { ?>
    <div class="modal fade" id="addDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="addDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addDeliveryModalLabel">Create Delivery Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="addDeliveryForm" action="<?= route('deliveryproducts.create') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Transaksi <span class="text-danger">*</span> <small class="text-muted">(pilih satu atau lebih)</small></label>
                                    <select id="transaction_ids" name="transaction_ids[]" multiple placeholder="Pilih Transaksi...">
                                        <?php foreach ($transactions as $transaction): ?>
                                            <option value="<?= $transaction['id'] ?>"><?= esc($transaction['code']) ?> — <?= date('d/m/Y', strtotime($transaction['created_at'])) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="date">Delivery Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date" name="date" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>

                        <div id="transactionInfo" style="display: none;">
                            <hr>
                            <h5 class="mb-3">Transaction Details</h5>
                            <div class="alert alert-info">
                                <strong>Info:</strong> Click <i class="fa fa-clone"></i> to clone product with unit conversion. Enter delivery qty for each product.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="3%">#</th>
                                            <th width="12%">Transaksi</th>
                                            <th width="12%">Product Code</th>
                                            <th width="17%">Product Name</th>
                                            <th width="8%">Unit</th>
                                            <th width="8%" class="text-center">Ordered</th>
                                            <th width="8%" class="text-center">Delivered</th>
                                            <th width="8%" class="text-center">Remaining</th>
                                            <th width="8%" class="text-center">Stok</th>
                                            <th width="12%" class="text-center">Delivery Qty</th>
                                            <th width="12%" class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="transactionDetailsBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <input type="hidden" name="details" id="detailsData">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="submitDeliveryBtn" disabled>
                            <i class="fa fa-save"></i> Create Delivery
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<div class="modal fade" id="cloneProductModal" tabindex="-1" role="dialog" aria-labelledby="cloneProductModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cloneProductModalLabel">Clone Product with Unit Conversion</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Product: <strong id="clone_product_name"></strong></label>
                </div>
                <div class="form-group">
                    <label>Current Unit: <strong id="clone_current_unit"></strong></label>
                </div>
                <div class="form-group">
                    <label>Max Available: <strong id="clone_max_qty"></strong></label>
                </div>
                <hr>
                <div class="form-group">
                    <label for="clone_target_unit">Convert To <span class="text-danger">*</span></label>
                    <select class="form-control" id="clone_target_unit" required>
                        <option value="">Select Target Unit</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Conversion Info</label>
                    <div id="clone_conversion_info" class="alert alert-info" style="display: none;"></div>
                </div>
                <div class="form-group">
                    <label for="clone_qty">Quantity to Convert (<span id="clone_unit_label"></span>) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="clone_qty" min="1" step="1" placeholder="Enter quantity">
                    <small class="text-muted">This will be converted to the target unit</small>
                </div>
                <div class="form-group">
                    <label>Conversion Result</label>
                    <div id="clone_result_info" class="alert alert-success" style="display: none;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmCloneBtn" disabled>
                    <i class="fa fa-clone"></i> Clone Product
                </button>
            </div>
        </div>
    </div>
</div>

<?php if (user_permission('deliveryproducts.edit')) { ?>
    <div class="modal fade" id="editDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="editDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editDeliveryModalLabel">Edit Delivery Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editDeliveryForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Code</label>
                                    <input type="text" class="form-control" id="edit_code" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_date">Delivery Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="edit_date" name="date" required>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h5 class="mb-3">Delivery Details</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="bg-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="15%">Transaksi</th>
                                        <th width="15%">Product Code</th>
                                        <th width="25%">Product Name</th>
                                        <th width="10%">Unit</th>
                                        <th width="13%" class="text-center">Current Qty</th>
                                        <th width="17%" class="text-center">New Qty</th>
                                    </tr>
                                </thead>
                                <tbody id="editDetailsBody">
                                </tbody>
                            </table>
                        </div>

                        <input type="hidden" name="details" id="editDetailsData">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Update Delivery
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<div class="modal fade" id="viewDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="viewDeliveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewDeliveryModalLabel">Delivery Product Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label>Delivery Code</label>
                            <input type="text" class="form-control" id="view_code" readonly>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Date</label>
                            <input type="text" class="form-control" id="view_date" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Status</label>
                            <input type="text" class="form-control" id="view_status" readonly>
                        </div>
                    </div>
                </div>

                <hr>
                <h5 class="mb-3">Delivery Details</h5>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="bg-light">
                            <tr>
                                <th width="5%">#</th>
                                <th width="15%">Transaksi</th>
                                <th width="15%">Product Code</th>
                                <th width="20%">Product Name</th>
                                <th width="10%">Unit</th>
                                <th width="12%" class="text-right">Qty Delivered</th>
                                <th width="12%" class="text-right" id="qtyReceivedHeader" style="display: none;">Qty Received</th>
                                <th width="11%" class="text-center" id="statusHeader" style="display: none;">Status</th>
                            </tr>
                        </thead>
                        <tbody id="viewDetailsBody">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php if (user_permission('deliveryproducts.process')) { ?>
    <div class="modal fade" id="confirmDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="confirmDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeliveryModalLabel">Confirm Delivery Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="confirmDeliveryForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <strong>Warning:</strong> Please verify the quantity received for each product. This action will update stock and cannot be undone!
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Delivery Code</label>
                                    <input type="text" class="form-control" id="confirm_code" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Delivery Date</label>
                                    <input type="text" class="form-control" id="confirm_date" readonly>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h5 class="mb-3">Enter Received Quantities</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="bg-light">
                                    <tr>
                                        <th width="4%">#</th>
                                        <th width="13%">Transaksi</th>
                                        <th width="12%">Product Code</th>
                                        <th width="18%">Product Name</th>
                                        <th width="10%">Unit</th>
                                        <th width="12%" class="text-center">Qty Delivered</th>
                                        <th width="13%" class="text-center">Diterima Fisik <span class="text-danger">*</span></th>
                                        <th width="13%" class="text-center">Diterima Baik <span class="text-danger">*</span></th>
                                        <th width="9%" class="text-center">Ditolak</th>
                                        <th width="10%" class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="confirmDetailsBody">
                                </tbody>
                            </table>
                        </div>

                        <input type="hidden" name="details" id="confirmDetailsData">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-check"></i> Confirm Delivery
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('deliveryproducts.delete')) { ?>
    <div class="modal fade" id="deleteDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="deleteDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteDeliveryModalLabel">Delete Delivery Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this delivery product?</p>
                    <p class="text-danger"><strong>Warning:</strong> This action cannot be undone!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                        <i class="fa fa-trash"></i> Delete
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.15.2/css/selectize.default.min.css"
        integrity="sha512-pTaEn+6gF1IeWv3W1+7X7eM60TFu/agjgoHmYhAfLEU8Phuf6JKiiE8YmsNC0aCgQv4192s4Vai8YZ6VNM6vyQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
    .selectize-control.multi .selectize-input {
        min-height: 38px;
    }

    .table-bordered td, .table-bordered th {
        vertical-align: middle;
    }

    .qty-input {
        text-align: center;
        font-weight: bold;
    }

    .badge-match {
        background-color: #28a745;
        color: white;
    }

    .badge-mismatch {
        background-color: #dc3545;
        color: white;
    }

    .badge-cloned {
        background-color: #17a2b8;
        color: white;
    }

    .cloned-row {
        background-color: #e7f3ff;
    }

    .tx-header-row td {
        background-color: #f0f4ff;
        font-weight: bold;
        padding: 6px 10px;
    }

    @media (min-width: 1200px) {
        .modal-dialog.modal-xl {
            max-width: 1140px;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.15.2/js/selectize.min.js"
        integrity="sha512-IOebNkvA/HZjMM7MxL0NYeLYEalloZ8ckak+NDtOViP7oiYzG5vn6WVXyrJDiJPhl4yRdmNAG49iuLmhkUdVsQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
let currentCloneData  = null;
let productRowCounter = 0;
let transactionProducts  = {};  // key: `{txId}_{productId}` → product data
let originalRemainingQty = {};  // key: `{txId}_{productId}` → original remaining qty

$(document).ready(function() {
    var table = $('#deliveryTable').DataTable({
        columnDefs: [{ targets: 0, orderable: false }]
    });

    table.on('order.dt search.dt draw.dt', function() {
        let i = 1;
        table.column(0, {search:'applied', order:'applied', page:'current'})
             .nodes().each(function(cell) { cell.innerHTML = i++; });
    }).draw();

    // Multi-select Selectize for transaction picker in Create modal
    $('#transaction_ids').selectize({
        plugins: ['remove_button'],
        placeholder: 'Pilih satu atau lebih transaksi...',
        onChange: function(values) {
            if (values && values.length > 0) {
                resetDeliveryForm(false);
                loadMultiTransactionDetails(values);
            } else {
                resetDeliveryForm(false);
            }
        }
    });

    $('[data-toggle="tooltip"]').tooltip();

    $('#clone_target_unit').on('change', function() { calculateConversionPreview(); });
    $('#clone_qty').on('input', function() { calculateConversionPreview(); });
    $('#confirmCloneBtn').on('click', function() { confirmClone(); });
    $('#cloneProductModal').on('hidden.bs.modal', function() { resetCloneModal(); });
    $('#addDeliveryModal').on('hidden.bs.modal', function() { resetDeliveryForm(true); });
});

function resetDeliveryForm(clearSelect) {
    productRowCounter    = 0;
    transactionProducts  = {};
    originalRemainingQty = {};
    $('#transactionDetailsBody').empty();
    $('#transactionInfo').hide();
    $('#submitDeliveryBtn').prop('disabled', true);
    if (clearSelect) {
        let selectize = $('#transaction_ids')[0].selectize;
        if (selectize) selectize.clear(true);
    }
}

function resetCloneModal() {
    currentCloneData = null;
    $('#clone_target_unit').val('').empty().append('<option value="">Select Target Unit</option>');
    $('#clone_qty').val('');
    $('#clone_conversion_info').hide();
    $('#clone_result_info').hide();
    $('#confirmCloneBtn').prop('disabled', true);
}

function loadMultiTransactionDetails(txIds) {
    let params = txIds.map(id => 'transaction_ids[]=' + encodeURIComponent(id)).join('&');

    $.ajax({
        url: '<?= base_url('delivery-product/get-multi-transaction-details') ?>?' + params,
        type: 'GET',
        dataType: 'json',
        beforeSend: function() {
            $('#transactionDetailsBody').html('<tr><td colspan="11" class="text-center">Loading...</td></tr>');
            $('#transactionInfo').show();
        },
        success: function(response) {
            if (!response.success) {
                $('#transactionDetailsBody').html('<tr><td colspan="11" class="text-center text-danger">' + response.message + '</td></tr>');
                return;
            }

            let html = '';
            let hasRemaining = false;

            $.each(response.data, function(txId, transaction) {
                let txHeaderAdded = false;

                $.each(transaction.details, function(index, detail) {
                    if (detail.remaining_qty <= 0) return;
                    hasRemaining = true;

                    let key = txId + '_' + detail.product_id;
                    productRowCounter++;
                    let rowId = 'row-' + productRowCounter;

                    originalRemainingQty[key] = detail.remaining_qty;
                    transactionProducts[key] = {
                        txId:      txId,
                        txCode:    transaction.code,
                        productId: detail.product_id,
                        code:      detail.product ? (detail.product.code || '-') : '-',
                        name:      detail.product ? (detail.product.name || '-') : '-',
                        unit_name: detail.product ? (detail.product.unit_name || '-') : '-',
                        unit_id:   detail.product ? detail.product.unit_id : null,
                        max_qty:   detail.remaining_qty,
                        stock:     detail.product ? parseFloat(detail.product.products_quantity || 0) : 0,
                    };

                    if (!txHeaderAdded) {
                        html += '<tr class="tx-header-row"><td colspan="11">Transaksi: ' + transaction.code + '</td></tr>';
                        txHeaderAdded = true;
                    }

                    html += '<tr id="' + rowId + '" data-key="' + key + '" data-tx-id="' + txId + '" data-product-id="' + detail.product_id + '" data-is-original="true">';
                    html += '<td>' + productRowCounter + '</td>';
                    html += '<td>' + transaction.code + '</td>';
                    html += '<td>' + transactionProducts[key].code + '</td>';
                    html += '<td>' + transactionProducts[key].name + '</td>';
                    html += '<td>' + transactionProducts[key].unit_name + '</td>';
                    html += '<td class="text-center">' + parseFloat(detail.qty || 0).toFixed(2) + '</td>';
                    html += '<td class="text-center">' + parseFloat(detail.delivered_qty).toFixed(2) + '</td>';
                    html += '<td class="text-center remaining-qty" data-key="' + key + '"><strong>' + parseFloat(detail.remaining_qty).toFixed(2) + '</strong></td>';
                    let stock = transactionProducts[key].stock;
                    let maxDeliver = Math.min(parseFloat(detail.remaining_qty), stock);
                    html += '<td class="text-center stock-cell" data-product-id="' + detail.product_id + '" data-stock="' + stock + '"><strong>' + stock.toFixed(2) + '</strong></td>';
                    html += '<td style="padding:0 !important;">';
                    html += '<input type="number" class="form-control qty-input delivery-qty" ';
                    html += 'data-key="' + key + '" data-tx-id="' + txId + '" data-product-id="' + detail.product_id + '" ';
                    html += 'data-row-id="' + rowId + '" step="1" min="0" max="' + maxDeliver + '" value="0" placeholder="0">';
                    html += '</td>';
                    html += '<td class="text-center">';
                    html += '<button type="button" class="btn btn-sm btn-info" onclick="openCloneModal(\'' + rowId + '\', \'' + key + '\')">';
                    html += '<i class="fa fa-clone"></i></button>';
                    html += '</td>';
                    html += '</tr>';
                });
            });

            if (!hasRemaining) {
                html = '<tr><td colspan="11" class="text-center text-warning">Semua produk pada transaksi terpilih sudah terkirim penuh.</td></tr>';
            }

            $('#transactionDetailsBody').html(html);
            $('.delivery-qty').on('input', function() {
                if ((parseFloat($(this).val()) || 0) < 0) { $(this).val(0); }
                updateRemainingQty();
                updateStockDisplay();
                validateDeliveryQty();
            });
            updateStockDisplay();
        },
        error: function() {
            $('#transactionDetailsBody').html('<tr><td colspan="11" class="text-center text-danger">Failed to load transaction details</td></tr>');
        }
    });
}

function openCloneModal(rowId, key) {
    let prod = transactionProducts[key];
    if (!prod) { alert('Product data not found!'); return; }

    currentCloneData = {
        rowId:       rowId,
        key:         key,
        txId:        prod.txId,
        productId:   prod.productId,
        productName: prod.name,
        unitName:    prod.unit_name,
        unitId:      prod.unit_id,
        maxQty:      prod.max_qty,
    };

    $('#clone_product_name').text(prod.name);
    $('#clone_current_unit').text(prod.unit_name);
    $('#clone_max_qty').text(prod.max_qty);
    $('#clone_unit_label').text(prod.unit_name);
    $('#clone_qty').attr('max', prod.max_qty).val('');
    $('#clone_conversion_info').hide();
    $('#clone_result_info').hide();
    $('#confirmCloneBtn').prop('disabled', true);

    $.ajax({
        url: '<?= base_url('delivery-product/get-unit-conversions') ?>',
        type: 'GET',
        data: { unit_id: prod.unit_id },
        dataType: 'json',
        success: function(response) {
            if (response.success && response.data.length > 0) {
                let options = '<option value="">Select Target Unit</option>';
                $.each(response.data, function(i, c) {
                    options += '<option value="' + c.target_unit_id + '" data-ratio-from="' + c.ratio_from + '" data-ratio-to="' + c.ratio_to + '" data-unit-name="' + c.target_unit_name + '">';
                    options += c.target_unit_name + ' (' + parseFloat(c.ratio_from).toFixed(2) + ':' + parseFloat(c.ratio_to).toFixed(2) + ')';
                    options += '</option>';
                });
                $('#clone_target_unit').html(options);
                $('#cloneProductModal').modal('show');
            } else {
                alert('No unit conversions available for this product');
            }
        },
        error: function() { alert('Failed to load unit conversions'); }
    });
}

function calculateConversionPreview() {
    let targetUnitId = $('#clone_target_unit').val();
    let cloneQty = parseFloat($('#clone_qty').val()) || 0;

    if (!targetUnitId || !currentCloneData || cloneQty <= 0) {
        $('#clone_conversion_info').hide();
        $('#clone_result_info').hide();
        $('#confirmCloneBtn').prop('disabled', true);
        return;
    }

    if (cloneQty > currentCloneData.maxQty) {
        $('#clone_qty').val(currentCloneData.maxQty);
        cloneQty = currentCloneData.maxQty;
    }

    let opt = $('#clone_target_unit option:selected');
    let ratioFrom = parseFloat(opt.data('ratio-from'));
    let ratioTo   = parseFloat(opt.data('ratio-to'));
    let targetUnitName  = opt.data('unit-name');
    let convertedQty    = Math.floor(cloneQty / ratioFrom) * ratioTo;

    currentCloneData.targetUnitId   = targetUnitId;
    currentCloneData.targetUnitName = targetUnitName;
    currentCloneData.cloneQty       = cloneQty;
    currentCloneData.convertedQty   = convertedQty;
    currentCloneData.ratioFrom      = ratioFrom;
    currentCloneData.ratioTo        = ratioTo;

    $('#clone_conversion_info').html('<strong>Conversion:</strong> ' + ratioFrom + ' ' + currentCloneData.unitName + ' = ' + ratioTo + ' ' + targetUnitName).show();
    $('#clone_result_info').html('<strong>Result:</strong><br>' + cloneQty + ' ' + currentCloneData.unitName + ' → ' + convertedQty + ' ' + targetUnitName).show();
    $('#confirmCloneBtn').prop('disabled', false);
}

function confirmClone() {
    if (!currentCloneData || !currentCloneData.targetUnitId || !currentCloneData.cloneQty) return;

    productRowCounter++;
    let newRowId = 'row-' + productRowCounter;
    let key      = currentCloneData.key;
    let prod     = transactionProducts[key];

    let row  = '<tr id="' + newRowId + '" class="cloned-row" data-original-key="' + key + '" data-tx-id="' + currentCloneData.txId + '" data-is-clone="true">';
    row += '<td>' + productRowCounter + '</td>';
    row += '<td>' + prod.txCode + '</td>';
    row += '<td>' + prod.code + ' <span class="badge badge-cloned">CLONED</span></td>';
    row += '<td>' + currentCloneData.productName + '</td>';
    row += '<td>' + currentCloneData.targetUnitName + '</td>';
    row += '<td class="text-center">-</td>';
    row += '<td class="text-center">-</td>';
    row += '<td class="text-center">-</td>';
    row += '<td class="text-center stock-cell" data-product-id="' + currentCloneData.productId + '" data-stock="' + prod.stock + '"><strong>' + parseFloat(prod.stock).toFixed(2) + '</strong></td>';
    row += '<td style="padding:0 !important;">';
    row += '<input type="number" class="form-control qty-input delivery-qty cloned-qty" ';
    row += 'data-original-key="' + key + '" data-tx-id="' + currentCloneData.txId + '" ';
    row += 'data-original-product-id="' + currentCloneData.productId + '" ';
    row += 'data-target-unit-id="' + currentCloneData.targetUnitId + '" ';
    row += 'data-ratio-from="' + currentCloneData.ratioFrom + '" ';
    row += 'data-ratio-to="' + currentCloneData.ratioTo + '" ';
    row += 'data-row-id="' + newRowId + '" ';
    row += 'step="1" min="0" max="' + currentCloneData.convertedQty + '" value="' + currentCloneData.convertedQty + '" placeholder="0">';
    row += '</td>';
    row += '<td class="text-center"><button type="button" class="btn btn-sm btn-danger" onclick="removeClonedRow(\'' + newRowId + '\')"><i class="fa fa-trash"></i></button></td>';
    row += '</tr>';

    // Insert after the last row with the same key (original or previous clone)
    let insertAfter = null;
    $('#transactionDetailsBody tr').each(function() {
        let k = $(this).data('key') || $(this).data('original-key');
        if (k == key) insertAfter = $(this);
    });
    (insertAfter || $('#' + currentCloneData.rowId)).after(row);

    $('#' + newRowId + ' .delivery-qty').on('input', function() {
        let max = parseFloat($(this).attr('max'));
        let val = parseFloat($(this).val()) || 0;
        if (val < 0) { $(this).val(0); val = 0; }
        if (val > max) $(this).val(max);
        updateRemainingQty();
        updateStockDisplay();
        validateDeliveryQty();
    });

    updateRemainingQty();
    updateStockDisplay();
    validateDeliveryQty();
    $('#cloneProductModal').modal('hide');
}

function removeClonedRow(clonedRowId) {
    if (!confirm('Remove this cloned product?')) return;
    $('#' + clonedRowId).remove();
    updateRemainingQty();
    updateStockDisplay();
    validateDeliveryQty();
}

function validateDeliveryQty() {
    let hasQty = false;
    $('.delivery-qty').each(function() {
        if ((parseFloat($(this).val()) || 0) > 0) { hasQty = true; return false; }
    });
    $('#submitDeliveryBtn').prop('disabled', !hasQty);
}

function updateRemainingQty() {
    let productUsage = {}; // key → qty in original unit

    $('#transactionDetailsBody tr[data-is-original="true"]').each(function() {
        let inp = $(this).find('.delivery-qty');
        let key = inp.data('key');
        productUsage[key] = (productUsage[key] || 0) + (parseFloat(inp.val()) || 0);
    });

    $('#transactionDetailsBody tr[data-is-clone="true"]').each(function() {
        let inp       = $(this).find('.delivery-qty');
        let key       = inp.data('original-key');
        let qtyTarget = parseFloat(inp.val()) || 0;
        let rf        = parseFloat(inp.data('ratio-from'));
        let rt        = parseFloat(inp.data('ratio-to'));
        productUsage[key] = (productUsage[key] || 0) + (qtyTarget * rf / rt);
    });

    $.each(originalRemainingQty, function(key, remaining) {
        let left = remaining - (productUsage[key] || 0);
        let cell = $('.remaining-qty[data-key="' + key + '"]');
        cell.html('<strong>' + left.toFixed(2) + '</strong>');
        left < 0 ? cell.addClass('text-danger') : cell.removeClass('text-danger');
    });
}

// Stok fisik penjahit yang berkurang realtime. Agregasi per productId (mpd id)
// karena satu produk bisa muncul di >1 transaksi tapi berbagi 1 baris stok.
function updateStockDisplay() {
    let usageByProduct = {}; // productId → qty dalam unit gudang

    $('#transactionDetailsBody tr[data-is-original="true"]').each(function() {
        let inp = $(this).find('.delivery-qty');
        let pid = inp.data('product-id');
        usageByProduct[pid] = (usageByProduct[pid] || 0) + (parseFloat(inp.val()) || 0);
    });

    $('#transactionDetailsBody tr[data-is-clone="true"]').each(function() {
        let inp = $(this).find('.delivery-qty');
        let pid = inp.data('original-product-id');
        let qtyTarget = parseFloat(inp.val()) || 0;
        let rf = parseFloat(inp.data('ratio-from'));
        let rt = parseFloat(inp.data('ratio-to'));
        usageByProduct[pid] = (usageByProduct[pid] || 0) + (qtyTarget * rf / rt);
    });

    $('.stock-cell').each(function() {
        let pid = $(this).data('product-id');
        let left = parseFloat($(this).data('stock')) - (usageByProduct[pid] || 0);
        $(this).html('<strong>' + left.toFixed(2) + '</strong>');
        left < 0 ? $(this).addClass('text-danger') : $(this).removeClass('text-danger');
    });
}

$('#addDeliveryForm').on('submit', function(e) {
    e.preventDefault();

    let details = [];
    let hasQty  = false;
    let hasNegative = false;

    $('#transactionDetailsBody tr[data-is-original="true"]').each(function() {
        let inp = $(this).find('.delivery-qty');
        let qty = parseFloat(inp.val()) || 0;
        if (qty < 0) { hasNegative = true; }
        if (qty > 0) {
            hasQty = true;
            details.push({
                transaction_id:      parseInt(inp.data('tx-id')),
                original_product_id: parseInt(inp.data('product-id')),
                qty:                 qty,
                is_clone:            false
            });
        }
    });

    $('#transactionDetailsBody tr[data-is-clone="true"]').each(function() {
        let inp = $(this).find('.delivery-qty');
        let qty = parseFloat(inp.val()) || 0;
        if (qty < 0) { hasNegative = true; }
        if (qty > 0) {
            hasQty = true;
            details.push({
                transaction_id:      parseInt(inp.data('tx-id')),
                original_product_id: parseInt(inp.data('original-product-id')),
                target_unit_id:      parseInt(inp.data('target-unit-id')),
                qty:                 qty,
                is_clone:            true,
                original_qty_used:   (qty / parseFloat(inp.data('ratio-to'))) * parseFloat(inp.data('ratio-from'))
            });
        }
    });

    if (hasNegative) { alert('Qty tidak boleh minus!'); return false; }
    if (!hasQty) { alert('Please enter at least one delivery quantity!'); return false; }

    $('#detailsData').val(JSON.stringify(details));
    this.submit();
});

function viewDelivery(id) {
    $.ajax({
        url: '<?= base_url('delivery-product/get-delivery-details') ?>',
        type: 'GET',
        data: { delivery_id: id },
        dataType: 'json',
        success: function(response) {
            if (!response.success) { alert(response.message); return; }
            let delivery = response.data;

            $('#view_code').val(delivery.code);
            $('#view_date').val(formatDate(delivery.date));
            $('#view_status').val(delivery.status === 'pending' ? 'Pending' : 'Confirmed');

            if (delivery.status === 'confirm') {
                $('#qtyReceivedHeader').show();
                $('#statusHeader').show();
            } else {
                $('#qtyReceivedHeader').hide();
                $('#statusHeader').hide();
            }

            let html = '';
            $.each(delivery.details, function(index, detail) {
                html += '<tr>';
                html += '<td>' + (index + 1) + '</td>';
                html += '<td>' + (detail.transaction_code || '-') + '</td>';
                html += '<td>' + (detail.product_code || '-') + '</td>';
                html += '<td>' + (detail.product_name || '-') + '</td>';
                html += '<td>' + (detail.unit_name || '-') + '</td>';
                html += '<td class="text-right"><strong>' + parseFloat(detail.qty).toFixed(2) + '</strong></td>';
                if (delivery.status === 'confirm') {
                    let qtyR = parseFloat(detail.qty_received || 0);
                    let qtyD = parseFloat(detail.qty);
                    html += '<td class="text-right"><strong>' + qtyR.toFixed(2) + '</strong></td>';
                    html += '<td class="text-center"><span class="badge badge-' + (qtyR === qtyD ? 'match' : 'mismatch') + '">' + (qtyR === qtyD ? 'Match' : 'Diff') + '</span></td>';
                }
                html += '</tr>';
            });

            $('#viewDetailsBody').html(html);
            $('#viewDeliveryModal').modal('show');
        },
        error: function() { alert('Failed to load delivery details'); }
    });
}

function editDelivery(id) {
    $.ajax({
        url: '<?= base_url('delivery-product/get-delivery-details') ?>',
        type: 'GET',
        data: { delivery_id: id },
        dataType: 'json',
        success: function(response) {
            if (!response.success) { alert(response.message); return; }
            let delivery = response.data;

            $('#edit_code').val(delivery.code);
            $('#edit_date').val(delivery.date);
            $('#editDeliveryForm').attr('action', '<?= route('deliveryproducts.update', 0) ?>/' + id);

            let html = '';
            $.each(delivery.details, function(index, detail) {
                html += '<tr>';
                html += '<td>' + (index + 1) + '</td>';
                html += '<td>' + (detail.transaction_code || '-') + '</td>';
                html += '<td>' + (detail.product_code || '-') + '</td>';
                html += '<td>' + (detail.product_name || '-') + '</td>';
                html += '<td>' + (detail.unit_name || '-') + '</td>';
                html += '<td class="text-center">' + parseFloat(detail.qty).toFixed(2) + '</td>';
                html += '<td style="padding:0 !important;">';
                html += '<input type="number" class="form-control qty-input edit-delivery-qty" ';
                html += 'data-product-id="' + detail.product_id + '" ';
                html += 'data-tx-id="' + (detail.detail_transaction_id || 0) + '" ';
                html += 'step="1" min="0" value="' + detail.qty + '" required>';
                html += '</td>';
                html += '</tr>';
            });

            $('#editDetailsBody').html(html);

            $('.edit-delivery-qty').on('input', function() {
                if ((parseFloat($(this).val()) || 0) < 0) { $(this).val(0); }
            });

            $('#editDeliveryModal').modal('show');
        },
        error: function() { alert('Failed to load delivery details'); }
    });
}

$('#editDeliveryForm').on('submit', function(e) {
    e.preventDefault();

    let details = [];
    let hasQty  = false;
    let hasNegative = false;

    $('.edit-delivery-qty').each(function() {
        let qty = parseFloat($(this).val()) || 0;
        if (qty < 0) { hasNegative = true; }
        if (qty > 0) {
            hasQty = true;
            details.push({
                transaction_id:      parseInt($(this).data('tx-id')) || null,
                original_product_id: parseInt($(this).data('product-id')),
                qty:                 qty
            });
        }
    });

    if (hasNegative) { alert('Qty tidak boleh minus!'); return false; }
    if (!hasQty) { alert('Please enter at least one delivery quantity!'); return false; }

    $('#editDetailsData').val(JSON.stringify(details));
    this.submit();
});

function confirmDelivery(id) {
    $.ajax({
        url: '<?= base_url('delivery-product/get-delivery-details') ?>',
        type: 'GET',
        data: { delivery_id: id },
        dataType: 'json',
        success: function(response) {
            if (!response.success) { alert(response.message); return; }
            let delivery = response.data;

            $('#confirm_code').val(delivery.code);
            $('#confirm_date').val(formatDate(delivery.date));
            $('#confirmDeliveryForm').attr('action', '<?= route('deliveryproducts.status', 0) ?>/' + id);

            let html = '';
            $.each(delivery.details, function(index, detail) {
                html += '<tr>';
                html += '<td>' + (index + 1) + '</td>';
                html += '<td>' + (detail.transaction_code || '-') + '</td>';
                html += '<td>' + (detail.product_code || '-') + '</td>';
                html += '<td>' + (detail.product_name || '-') + '</td>';
                html += '<td>' + (detail.unit_name || '-') + '</td>';
                html += '<td class="text-center"><strong>' + parseFloat(detail.qty).toFixed(2) + '</strong></td>';
                html += '<td style="padding:0 !important;">';
                html += '<input type="number" class="form-control qty-input confirm-qty-received" ';
                html += 'data-detail-id="' + detail.id + '" ';
                html += 'data-product-id="' + detail.product_id + '" ';
                html += 'data-row-index="' + index + '" ';
                html += 'data-qty-delivered="' + detail.qty + '" ';
                html += 'step="1" min="0" value="' + detail.qty + '" required>';
                html += '</td>';

                // §57: yang DITERIMA BAIK dapat lebih kecil daripada yang
                // diterima fisik. Tanpa kolom ini, barang tolak diam-diam
                // menjadi stok FG normal (§58) dan terhitung memenuhi
                // schedule (§56).
                html += '<td style="padding:0 !important;">';
                html += '<input type="number" class="form-control qty-input confirm-qty-accepted" ';
                html += 'data-detail-id="' + detail.id + '" ';
                html += 'data-row-index="' + index + '" ';
                html += 'step="1" min="0" value="' + detail.qty + '" required>';
                html += '</td>';

                html += '<td class="text-center rejected-row-' + index + '">0</td>';

                html += '<td class="text-center status-indicator-row-' + index + '">';
                html += '<span class="badge badge-match">Match</span>';
                html += '</td>';
                html += '</tr>';
            });

            $('#confirmDetailsBody').html(html);

            // §57, §102: barang tidak dapat bertambah di dalam pemeriksaan —
            // diterima baik tidak boleh melebihi diterima fisik. Dijaga di
            // layar agar operator melihatnya seketika; server tetap
            // memeriksanya lagi (§108).
            function refreshRow(idx) {
                let $received = $('.confirm-qty-received[data-row-index="' + idx + '"]');
                let $accepted = $('.confirm-qty-accepted[data-row-index="' + idx + '"]');

                let qtyD = parseFloat($received.data('qty-delivered')) || 0;
                let qtyR = parseFloat($received.val()) || 0;
                let qtyA = parseFloat($accepted.val()) || 0;

                if (qtyA > qtyR) {
                    qtyA = qtyR;
                    $accepted.val(qtyA);
                }

                $('.rejected-row-' + idx).text((qtyR - qtyA).toFixed(2));

                // Status membandingkan yang DITERIMA BAIK dengan yang dikirim —
                // itulah yang menentukan pemenuhan schedule (§56).
                let match = (qtyA === qtyD);
                $('.status-indicator-row-' + idx).html(
                    '<span class="badge badge-' + (match ? 'match' : 'mismatch') + '">'
                    + (match ? 'Match' : 'Diff') + '</span>'
                );
            }

            $('.confirm-qty-received, .confirm-qty-accepted').on('input', function() {
                if ((parseFloat($(this).val()) || 0) < 0) { $(this).val(0); }
                refreshRow($(this).data('row-index'));
            });

            $('#confirmDeliveryModal').modal('show');
        },
        error: function() { alert('Failed to load delivery details'); }
    });
}

$('#confirmDeliveryForm').on('submit', function(e) {
    e.preventDefault();
    let details = [];
    let hasNegative = false;
    let hasOverAccept = false;
    $('.confirm-qty-received').each(function() {
        let idx         = $(this).data('row-index');
        let qtyReceived = parseFloat($(this).val()) || 0;
        let qtyAccepted = parseFloat($('.confirm-qty-accepted[data-row-index="' + idx + '"]').val()) || 0;

        if (qtyReceived < 0 || qtyAccepted < 0) { hasNegative = true; }
        if (qtyAccepted > qtyReceived) { hasOverAccept = true; }

        details.push({
            detail_id:    parseInt($(this).data('detail-id')),
            product_id:   parseInt($(this).data('product-id')),
            qty_received: qtyReceived,
            qty_accepted: qtyAccepted
        });
    });
    if (hasNegative) { alert('Qty diterima tidak boleh minus!'); return false; }
    if (hasOverAccept) {
        alert('Qty diterima baik tidak boleh lebih besar dari qty diterima fisik.');
        return false;
    }
    $('#confirmDetailsData').val(JSON.stringify(details));
    this.submit();
});

function deleteDelivery(id) {
    $('#confirmDeleteBtn').attr('href', '<?= route('deliveryproducts.delete', 0) ?>/' + id);
    $('#deleteDeliveryModal').modal('show');
}

function formatDate(dateString) {
    let date  = new Date(dateString);
    let day   = String(date.getDate()).padStart(2, '0');
    let month = String(date.getMonth() + 1).padStart(2, '0');
    let year  = date.getFullYear();
    return day + '/' + month + '/' + year;
}
</script>
<?= $this->endSection() ?>
