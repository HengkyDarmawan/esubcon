<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex justify-content-between">
            <div>
                <h2 class="text-white pb-2 fw-bold">Delivery Material Management</h2>
                <h5 class="text-white op-7 mb-2">Manage delivery Materials to customers</h5>
            </div>
            <?php if (user_permission('deliverymaterials.create')) { ?>
                <div class="d-flex align-items-end">
                    <div class="ml-md-auto py-2 py-md-0">
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addDeliveryModal">
                            <i class="fa fa-plus"></i> Create Delivery Material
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
                        <h4 class="card-title">Delivery Material</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <form method="get" action="<?= route('dashboard.deliverymaterials') ?>">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Status</label>
                                            <select name="status" class="form-control">
                                                <option value="">Semua Status</option>
                                                <option value="pending" <?= ($filters['status'] ?? '') == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="confirm" <?= ($filters['status'] ?? '') == 'confirm' ? 'selected' : '' ?>>Confirmed</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Transaksi</label>
                                            <select name="transaction_id" class="form-control">
                                                <option value="">Semua Transaksi</option>
                                                <?php foreach ($allMaterialTransactions as $tx): ?>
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
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Search</label>
                                            <input type="text" name="search" class="form-control" placeholder="Kode atau Transaksi" value="<?= $filters['search'] ?? '' ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="fa fa-search"></i> Filter
                                            </button>
                                            <a href="<?= route('dashboard.deliverymaterials') ?>" class="btn btn-default btn-sm">
                                                <i class="fa fa-refresh"></i> Reset
                                            </a>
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
                                <?php foreach ($deliveryMaterials as $no => $delivery): ?>
                                <tr>
                                    <td><?= $no+1 ?></td>
                                    <td><strong><?= $delivery['code'] ?></strong></td>
                                    <td><?= esc($delivery['all_transaction_codes'] ?? $delivery['transaction_code'] ?? '-') ?></td>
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

                                            <?php if ($delivery['status'] === 'confirm' && user_permission('deliverymaterials.process')): ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg"
                                                        onclick="window.open('<?= route_to('dashboard.transactions.delivery-po-gr', $delivery['id']) ?>')"
                                                        data-toggle="tooltip" title="PO GR Delivery">
                                                    <i class="fas fa-file-download"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($delivery['status'] === 'pending' && user_permission('deliverymaterials.process')): ?>
                                                <button type="button" class="btn btn-link btn-success btn-lg" 
                                                        onclick="confirmDelivery(<?= $delivery['id'] ?>)" 
                                                        data-toggle="tooltip" title="Confirm Delivery">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($delivery['status'] === 'pending' && user_permission('deliverymaterials.delete')): ?>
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

<?php if (user_permission('deliverymaterials.create')) { ?>
    <div class="modal fade" id="addDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="addDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addDeliveryModalLabel">Create Delivery Material</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="addDeliveryForm" action="<?= route('deliverymaterials.create') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="transaction_ids">Transaksi Material <span class="text-danger">*</span></label>
                                    <select class="form-control" id="transaction_ids" multiple placeholder="Pilih satu atau lebih transaksi...">
                                        <?php foreach ($transactions as $transaction): ?>
                                            <option value="<?= $transaction['id'] ?>"><?= esc($transaction['code']) ?> - <?= date('d/m/Y', strtotime($transaction['created_at'])) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Bisa pilih lebih dari 1 transaksi untuk 1 delivery</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="date">Delivery Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date" name="date" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>

                        <div id="transactionInfo" style="display: none;">
                            <hr>
                            <h5 class="mb-3">Detail Material per Transaksi</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="3%">#</th>
                                            <th width="12%">Kode Transaksi</th>
                                            <th width="13%">Kode Material</th>
                                            <th width="20%">Nama Material</th>
                                            <th width="9%">Satuan</th>
                                            <th width="9%" class="text-center">Ordered</th>
                                            <th width="9%" class="text-center">Terkirim/Pending</th>
                                            <th width="9%" class="text-center">Sisa</th>
                                            <th width="9%" class="text-center">Qty Kirim</th>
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
                <h5 class="modal-title" id="cloneProductModalLabel">Clone Material with Unit Conversion</h5>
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
                    <label for="clone_qty">Quantity to Convert (in <?= '' ?><span id="clone_unit_label"></span>) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="clone_qty" min="1" step="1" placeholder="Enter quantity">
                    <small class="text-muted">This will be converted to the target unit</small>
                </div>
                <div class="form-group">
                    <label>Conversion Result</label>
                    <div id="clone_result_info" class="alert alert-success" style="display: none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (user_permission('deliverymaterials.edit')) { ?>
    <div class="modal fade" id="editDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="editDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editDeliveryModalLabel">Edit Delivery Material</h5>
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
                                        <th width="20%">Product Code</th>
                                        <th width="30%">Product Name</th>
                                        <th width="15%">Unit</th>
                                        <th width="15%" class="text-center">Current Qty</th>
                                        <th width="15%" class="text-center">New Qty</th>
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
                <h5 class="modal-title" id="viewDeliveryModalLabel">Delivery Material Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Kode Delivery</label>
                            <input type="text" class="form-control" id="view_delivery_code" readonly>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Kode Transaksi</label>
                            <input type="text" class="form-control" id="view_code" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Date</label>
                            <input type="text" class="form-control" id="view_date" readonly>
                        </div>
                    </div>
                    <div class="col-md-2">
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
                                <th width="4%">#</th>
                                <th width="13%">Transaksi</th>
                                <th width="16%">Product Code</th>
                                <th width="22%">Product Name</th>
                                <th width="12%">Unit</th>
                                <th width="13%" class="text-right">Delivery Qty</th>
                                <th width="13%" class="text-right" id="qtyReceivedHeader" style="display: none;">Received</th>
                                <th width="5%" class="text-center" id="statusHeader" style="display: none;">Status</th>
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

<?php if (user_permission('deliverymaterials.process')) { ?>
    <div class="modal fade" id="confirmDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="confirmDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeliveryModalLabel">Confirm Delivery Material</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="confirmDeliveryForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <strong>Warning:</strong> Please verify the quantity received for each Material. This action will reduce Material stock and cannot be undone!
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
                                        <th width="14%">Transaksi</th>
                                        <th width="14%">Product Code</th>
                                        <th width="20%">Product Name</th>
                                        <th width="9%">Unit</th>
                                        <th width="10%" class="text-center">Qty Delivered</th>
                                        <th width="12%" class="text-center">Qty Received <span class="text-danger">*</span></th>
                                        <?php
                                            /*
                                             * §57, §58: yang diterima fisik boleh terbagi menjadi
                                             * yang BAIK dan yang cacat.
                                             *
                                             * Tanpa kolom ini material cacat tidak punya cara
                                             * dinyatakan sama sekali: mencatatnya sebagai diterima
                                             * membuatnya masuk stok siap pakai lalu dikeluarkan ke
                                             * produksi, sedangkan mencatatnya sebagai tidak
                                             * diterima membuat IRC tampak masih berutang padahal
                                             * barangnya sudah ada di gudang subcon (§37).
                                             */
                                        ?>
                                        <th width="12%" class="text-center">
                                            Diterima Baik <span class="text-danger">*</span>
                                        </th>
                                        <th width="14%" class="text-center">Alasan bila cacat</th>
                                        <th width="5%" class="text-center">Status</th>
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

<?php if (user_permission('deliverymaterials.delete')) { ?>
    <div class="modal fade" id="deleteDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="deleteDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteDeliveryModalLabel">Delete Delivery Material</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this delivery Material?</p>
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
    .selectize-dropdown .selectize-dropdown-content .option {
        font-size: 14px;
        padding: 8px 12px;
    }

    .selectize-control {
        padding: 0;
    }

    .selectize-input {
        min-height: 38px;
        font-size: 14px;
    }

    .table-bordered td, .table-bordered th {
        vertical-align: middle;
    }

    .qty-input {
        text-align: center;
        font-weight: bold;
    }

    .text-muted {
        font-size: 0.9em;
    }

    .badge-match {
        background-color: #28a745;
        color: white;
    }

    .badge-mismatch {
        background-color: #dc3545;
        color: white;
    }

    /* dummy — kept to avoid removing closing brace below */
    .tx-header-row {
        background-color: #e7f3ff;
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
let productRowCounter = 0;
let selectedTxIds = [];
let txRemainingQty = {}; // { txId_materialId: remainingDisplay }

$(document).ready(function() {
    var table = $('#deliveryTable').DataTable({
        columnDefs: [{ targets: 0, orderable: false }]
    });

    table.on('order.dt search.dt draw.dt', function() {
        let i = 1;
        table.column(0, {search:'applied', order:'applied', page:'current'})
             .nodes().each(function(cell) { cell.innerHTML = i++; });
    }).draw();

    $('#transaction_ids').selectize({
        plugins: ['remove_button'],
        placeholder: 'Pilih satu atau lebih transaksi...',
        onChange: function(values) {
            selectedTxIds = values ? (Array.isArray(values) ? values : [values]) : [];
            if (selectedTxIds.length > 0) {
                loadMultiTransactionDetails(selectedTxIds);
            } else {
                resetDeliveryForm();
            }
        }
    });

    $('[data-toggle="tooltip"]').tooltip();

    $('#addDeliveryModal').on('hidden.bs.modal', function() {
        resetDeliveryForm();
    });
});

function resetDeliveryForm() {
    productRowCounter = 0;
    txRemainingQty = {};
    $('#transactionDetailsBody').empty();
    $('#transactionInfo').hide();
    $('#submitDeliveryBtn').prop('disabled', true);
}

function loadMultiTransactionDetails(txIds) {
    if (!txIds || txIds.length === 0) {
        resetDeliveryForm();
        return;
    }

    let params = txIds.map(id => 'transaction_ids[]=' + encodeURIComponent(id)).join('&');

    $('#transactionDetailsBody').html('<tr><td colspan="9" class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</td></tr>');
    $('#transactionInfo').show();
    $('#submitDeliveryBtn').prop('disabled', true);

    $.ajax({
        url: '<?= base_url('delivery-material/get-multi-transaction-details') ?>?' + params,
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (!response.success) {
                $('#transactionDetailsBody').html('<tr><td colspan="9" class="text-center text-danger">' + response.message + '</td></tr>');
                return;
            }

            let html = '';
            let rowNo = 0;
            txRemainingQty = {};

            $.each(response.data, function(idx, txData) {
                let txCode = txData.code || ('TX-' + txData.id);
                let txId = txData.id;

                // Header row per transaksi
                html += '<tr class="bg-primary text-white">';
                html += '<td colspan="9"><strong><i class="fa fa-tag"></i> Transaksi: ' + txCode + '</strong></td>';
                html += '</tr>';

                let hasMaterials = false;

                $.each(txData.details, function(i_main, val_main) {
                    $.each(val_main.boms, function(index, detail) {
                        hasMaterials = true;
                        rowNo++;
                        let key = txId + '_' + detail.material_id;

                        const hasUnit2 = !!(detail.order_unit2 && parseFloat(detail.quantity_ordered2) > 0);
                        const unitDisplay = hasUnit2
                            ? detail.order_unit2
                            : (detail.order_unit1 || detail.unit_name || '-');
                        const orderedDisplay = hasUnit2
                            ? parseFloat(detail.quantity_ordered2)
                            : parseFloat(detail.quantity_ordered || 0);
                        const ratio = hasUnit2
                            ? (parseFloat(detail.quantity_ordered) / parseFloat(detail.quantity_ordered2))
                            : 1;
                        const deliveredDisplay  = parseFloat(detail.delivered_qty || 0) / ratio;
                        const orderRemainDisplay = parseFloat(detail.materials_quantity || 0) / ratio;
                        const remainingDisplay   = orderRemainDisplay; // Sisa pesanan (tanpa cek stok IRC)

                        txRemainingQty[key] = remainingDisplay;

                        html += '<tr data-tx-id="' + txId + '" data-product-id="' + detail.material_id + '">';
                        html += '<td>' + rowNo + '</td>';
                        html += '<td><small class="text-muted">' + txCode + '</small></td>';
                        html += '<td>' + detail.material_code + '</td>';
                        html += '<td>' + detail.material_name + '</td>';
                        html += '<td>' + unitDisplay + '</td>';
                        html += '<td class="text-center">' + orderedDisplay.toFixed(3) + '</td>';
                        html += '<td class="text-center">' + deliveredDisplay.toFixed(3) + '</td>';
                        html += '<td class="text-center remaining-qty" data-key="' + key + '">'
                              + '<strong>' + remainingDisplay.toFixed(3) + '</strong></td>';
                        html += '<td style="padding:0 !important;">';
                        html += '<input type="number" class="form-control qty-input delivery-qty" ';
                        html += 'data-tx-id="' + txId + '" ';
                        html += 'data-product-id="' + detail.material_id + '" ';
                        html += 'data-key="' + key + '" ';
                        html += 'step="any" min="0" max="' + remainingDisplay + '" value="0" placeholder="0">';
                        html += '</td>';
                        html += '</tr>';
                    });
                });

                // Baris Others Material — ber-material_id nyata, di-render seperti material biasa.
                $.each(txData.others || [], function(index, detail) {
                    hasMaterials = true;
                    rowNo++;
                    let key = txId + '_' + detail.material_id;

                    const unitDisplay = detail.order_unit1 || detail.unit_name || '-';
                    const orderedDisplay = parseFloat(detail.quantity_ordered || 0);
                    const deliveredDisplay = parseFloat(detail.delivered_qty || 0);
                    const remainingDisplay = parseFloat(detail.materials_quantity || 0);

                    txRemainingQty[key] = remainingDisplay;

                    html += '<tr data-tx-id="' + txId + '" data-product-id="' + detail.material_id + '">';
                    html += '<td>' + rowNo + '</td>';
                    html += '<td><small class="text-muted">' + txCode + '</small></td>';
                    html += '<td>' + (detail.material_code || '-') + '</td>';
                    html += '<td>' + detail.material_name + ' <span class="badge badge-warning">Others</span></td>';
                    html += '<td>' + unitDisplay + '</td>';
                    html += '<td class="text-center">' + orderedDisplay.toFixed(3) + '</td>';
                    html += '<td class="text-center">' + deliveredDisplay.toFixed(3) + '</td>';
                    html += '<td class="text-center remaining-qty" data-key="' + key + '">'
                          + '<strong>' + remainingDisplay.toFixed(3) + '</strong></td>';
                    html += '<td style="padding:0 !important;">';
                    html += '<input type="number" class="form-control qty-input delivery-qty" ';
                    html += 'data-tx-id="' + txId + '" ';
                    html += 'data-product-id="' + detail.material_id + '" ';
                    html += 'data-key="' + key + '" ';
                    html += 'step="any" min="0" max="' + remainingDisplay + '" value="0" placeholder="0">';
                    html += '</td>';
                    html += '</tr>';
                });

                if (!hasMaterials) {
                    html += '<tr><td colspan="9" class="text-center text-success"><em>' + txCode + ': Semua material sudah terkirim</em></td></tr>';
                }
            });

            if (rowNo === 0) {
                html = '<tr><td colspan="9" class="text-center text-warning">Semua material dari transaksi yang dipilih sudah terkirim</td></tr>';
            }

            $('#transactionDetailsBody').html(html);

            $('.delivery-qty').on('input', function() {
                let key = $(this).data('key');
                let max = parseFloat($(this).attr('max')) || 0;
                let val = parseFloat($(this).val()) || 0;
                if (val < 0) { $(this).val(0); val = 0; }

                let remaining = (txRemainingQty[key] || 0) - val;
                let cell = $('.remaining-qty[data-key="' + key + '"]');
                cell.html('<strong>' + remaining.toFixed(3) + '</strong>');
                if (remaining < -0.001) {
                    cell.addClass('text-danger');
                    $(this).addClass('is-invalid');
                } else {
                    cell.removeClass('text-danger');
                    $(this).removeClass('is-invalid');
                }
                validateDeliveryQty();
            });

            validateDeliveryQty();
        },
        error: function() {
            $('#transactionDetailsBody').html('<tr><td colspan="9" class="text-center text-danger">Gagal memuat detail transaksi</td></tr>');
        }
    });
}

function validateDeliveryQty() {
    let hasQty = false;
    let hasInvalid = false;
    $('.delivery-qty').each(function() {
        let val = parseFloat($(this).val()) || 0;
        let max = parseFloat($(this).attr('max')) || 0;
        if (val > 0) { hasQty = true; }
        if (val > max + 0.000001) { hasInvalid = true; }
    });
    $('#submitDeliveryBtn').prop('disabled', !hasQty || hasInvalid);
}

$('#addDeliveryForm').on('submit', function(e) {
    e.preventDefault();

    let details = [];
    let hasQty = false;
    let hasInvalid = false;

    $('.delivery-qty').each(function() {
        let qty = parseFloat($(this).val()) || 0;
        let max = parseFloat($(this).attr('max')) || 0;
        if (qty > max + 0.000001) { hasInvalid = true; }
        if (qty > 0) {
            hasQty = true;
            details.push({
                transaction_id:     $(this).data('tx-id'),
                original_product_id: $(this).data('product-id'),
                qty:                qty,
            });
        }
    });

    if (hasInvalid) {
        alert('Qty kirim melebihi sisa order! Periksa baris yang ditandai merah.');
        return false;
    }

    if (!hasQty) {
        alert('Masukkan minimal satu qty kirim!');
        return false;
    }

    $('#detailsData').val(JSON.stringify(details));
    this.submit();
});

function viewDelivery(id) {
    $.ajax({
        url: '<?= base_url('delivery-material/get-delivery-details') ?>',
        type: 'GET',
        data: { delivery_id: id },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                let delivery = response.data;

                // Kumpulkan semua kode transaksi unik dari detail rows
                let txCodes = [];
                $.each(delivery.details, function(i, d) {
                    if (d.transaction_code && txCodes.indexOf(d.transaction_code) === -1) {
                        txCodes.push(d.transaction_code);
                    }
                });
                $('#view_delivery_code').val(delivery.code || '-');
                $('#view_code').val(txCodes.length > 0 ? txCodes.join(', ') : '-');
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
                let no = 1;
                $.each(delivery.details, function(index, detail) {
                    const displayQty = parseFloat(detail.display_qty !== undefined ? detail.display_qty : detail.qty);
                    const displayQtyRecv = parseFloat(detail.display_qty_received !== undefined ? detail.display_qty_received : (detail.qty_received || 0));
                    const unitName = detail.display_unit_name || detail.unit_name || '-';

                    const isOthers = !!parseInt(detail.is_others_material || 0);
                    html += '<tr>';
                    html += '<td>' + no + '</td>';
                    html += '<td>' + (detail.transaction_code || '-') + '</td>';
                    html += '<td>' + (detail.material_code || '-') + '</td>';
                    html += '<td>' + (detail.material_name || '-')
                          + (isOthers ? ' <span class="badge badge-warning">Others</span>' : '') + '</td>';
                    html += '<td>' + unitName + '</td>';
                    html += '<td class="text-right"><strong>' + displayQty.toFixed(3) + '</strong></td>';

                    if (delivery.status === 'confirm') {
                        html += '<td class="text-right"><strong>' + displayQtyRecv.toFixed(3) + '</strong></td>';

                        if (Math.abs(displayQtyRecv - displayQty) < 0.0001) {
                            html += '<td class="text-center"><span class="badge badge-match">Match</span></td>';
                        } else {
                            html += '<td class="text-center"><span class="badge badge-mismatch">Diff</span></td>';
                        }
                    }

                    html += '</tr>';
                    no += 1;
                });

                $('#viewDetailsBody').html(html);
                $('#viewDeliveryModal').modal('show');
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Failed to load delivery details');
        }
    });
}

function editDelivery(id) {
    $.ajax({
        url: '<?= base_url('delivery-material/get-delivery-details') ?>',
        type: 'GET',
        data: { delivery_id: id },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                let delivery = response.data;

                $('#edit_code').val(delivery.code);
                $('#edit_date').val(delivery.date);
                $('#editDeliveryForm').attr('action', '<?= route('deliverymaterials.update', 0) ?>/' + id);

                let html = '';
                let no = 1;
                $.each(delivery.details, function(index, detail) {
                    const displayQty = parseFloat(detail.display_qty !== undefined ? detail.display_qty : detail.qty);
                    const unitName = detail.display_unit_name || detail.unit_name || '-';
                    const isOthers = !!parseInt(detail.is_others_material || 0);
                    const nameCell = (detail.material_name || '-')
                        + (isOthers ? ' <span class="badge badge-warning">Others</span>' : '');
                    html += '<tr>';
                    html += '<td>' + no + '</td>';
                    html += '<td>' + (detail.material_code || '-') + '</td>';
                    html += '<td>' + nameCell + '</td>';
                    html += '<td>' + unitName + '</td>';
                    html += '<td class="text-center">' + displayQty.toFixed(3) + '</td>';
                    html += '<td style="padding:0 !important;">';
                    html += '<input type="number" class="form-control qty-input edit-delivery-qty" ';
                    html += 'data-product-id="' + detail.material_id + '" ';
                    html += 'data-tx-id="' + (detail.detail_transaction_id || '') + '" ';
                    html += 'step="any" min="0" value="' + displayQty.toFixed(3) + '" required>';
                    html += '</td>';
                    html += '</tr>';
                    no += 1;
                });

                $('#editDetailsBody').html(html);

                $('.edit-delivery-qty').on('input', function() {
                    if ((parseFloat($(this).val()) || 0) < 0) { $(this).val(0); }
                });

                $('#editDeliveryModal').modal('show');
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Failed to load delivery details');
        }
    });
}

$('#editDeliveryForm').on('submit', function(e) {
    e.preventDefault();
    
    let details = [];
    let hasQty = false;
    let hasNegative = false;

    $('.edit-delivery-qty').each(function() {
        let qty = parseFloat($(this).val()) || 0;
        if (qty < 0) { hasNegative = true; }
        if (qty > 0) {
            hasQty = true;
            details.push({
                transaction_id:      $(this).data('tx-id'),
                original_product_id: $(this).data('product-id'),
                qty: qty
            });
        }
    });
    
    if (hasNegative) {
        alert('Qty tidak boleh minus!');
        return false;
    }

    if (!hasQty) {
        alert('Please enter at least one delivery quantity!');
        return false;
    }

    $('#editDetailsData').val(JSON.stringify(details));
    this.submit();
});

function confirmDelivery(id) {
    $.ajax({
        url: '<?= base_url('delivery-material/get-delivery-details') ?>',
        type: 'GET',
        data: { delivery_id: id },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                let delivery = response.data;
                
                $('#confirm_code').val(delivery.code);
                $('#confirm_date').val(formatDate(delivery.date));
                $('#confirmDeliveryForm').attr('action', '<?= route('deliverymaterials.status', 0) ?>/' + id);
                
                let html = '';
                $.each(delivery.details, function(index, detail) {
                    const displayQty = parseFloat(detail.display_qty !== undefined ? detail.display_qty : detail.qty);
                    const unitName = detail.display_unit_name || detail.unit_name || '-';

                    html += '<tr>';
                    html += '<td>' + (index + 1) + '</td>';
                    const isOthers = !!parseInt(detail.is_others_material || 0);
                    html += '<td>' + (detail.transaction_code || '-') + '</td>';
                    html += '<td>' + (detail.material_code || '-') + '</td>';
                    html += '<td>' + (detail.material_name || '-')
                          + (isOthers ? ' <span class="badge badge-warning">Others</span>' : '') + '</td>';
                    html += '<td>' + unitName + '</td>';
                    html += '<td class="text-center"><strong>' + displayQty.toFixed(3) + '</strong></td>';
                    html += '<td style="padding:0 !important;">';
                    html += '<input type="number" class="form-control qty-input confirm-qty-received" ';
                    html += 'data-detail-id="' + detail.id + '" ';
                    html += 'data-product-id="' + detail.material_id + '" ';
                    html += 'data-qty-delivered="' + displayQty + '" ';
                    html += 'step="any" min="0" max="' + displayQty + '" value="' + displayQty.toFixed(3) + '" required>';
                    html += '</td>';

                    // §57, §58: yang diterima fisik boleh terbagi menjadi yang
                    // BAIK dan yang cacat. Tanpa kolom ini, material cacat tidak
                    // punya cara dinyatakan: mencatatnya sebagai diterima
                    // membuatnya masuk stok siap pakai, sedangkan mencatatnya
                    // sebagai tidak diterima membuat IRC tampak masih berutang.
                    html += '<td style="padding:0 !important;">';
                    html += '<input type="number" class="form-control qty-input confirm-qty-accepted" ';
                    html += 'data-detail-id="' + detail.id + '" ';
                    html += 'step="any" min="0" max="' + displayQty + '" value="' + displayQty.toFixed(3) + '" required>';
                    html += '</td>';
                    html += '<td style="padding:0 !important;">';
                    html += '<input type="text" class="form-control confirm-reject-note" ';
                    html += 'data-detail-id="' + detail.id + '" placeholder="alasan bila ada yang cacat">';
                    html += '</td>';

                    html += '<td class="text-center status-indicator-detail-' + detail.id + '">';
                    html += '<span class="badge badge-match">Match</span>';
                    html += '</td>';
                    html += '</tr>';
                });

                $('#confirmDetailsBody').html(html);

                $('.confirm-qty-received').on('input', function() {
                    let detailId = $(this).data('detail-id');
                    let qtyDelivered = parseFloat($(this).data('qty-delivered'));
                    let qtyReceived = parseFloat($(this).val()) || 0;

                    if (qtyReceived < 0) {
                        $(this).val(0);
                        qtyReceived = 0;
                    }

                    if (qtyReceived > qtyDelivered) {
                        $(this).val(qtyDelivered);
                        qtyReceived = qtyDelivered;
                    }

                    // Diterima-baik tidak dapat melebihi yang diterima fisik —
                    // §102: barang tidak bertambah di dalam pemeriksaan.
                    let acceptedInput = $('.confirm-qty-accepted[data-detail-id="' + detailId + '"]');
                    acceptedInput.attr('max', qtyReceived);

                    if ((parseFloat(acceptedInput.val()) || 0) > qtyReceived) {
                        acceptedInput.val(qtyReceived);
                    }

                    let statusCell = $('.status-indicator-detail-' + detailId);

                    if (Math.abs(qtyReceived - qtyDelivered) < 0.0001) {
                        statusCell.html('<span class="badge badge-match">Match</span>');
                    } else {
                        statusCell.html('<span class="badge badge-mismatch">Diff</span>');
                    }
                });

                $('.confirm-qty-accepted').on('input', function () {
                    let detailId = $(this).data('detail-id');
                    let received = parseFloat(
                        $('.confirm-qty-received[data-detail-id="' + detailId + '"]').val()
                    ) || 0;
                    let accepted = parseFloat($(this).val()) || 0;

                    if (accepted < 0) {
                        $(this).val(0);
                        accepted = 0;
                    }

                    if (accepted > received) {
                        $(this).val(received);
                    }
                });
                
                $('#confirmDeliveryModal').modal('show');
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Failed to load delivery details');
        }
    });
}

$('#confirmDeliveryForm').on('submit', function(e) {
    e.preventDefault();
    
    let details = [];
    let hasNegative = false;

    $('.confirm-qty-received').each(function() {
        let detailId    = $(this).data('detail-id');
        let qtyReceived = parseFloat($(this).val()) || 0;
        if (qtyReceived < 0) { hasNegative = true; }

        let acceptedInput = $('.confirm-qty-accepted[data-detail-id="' + detailId + '"]');
        let qtyAccepted   = acceptedInput.length ? (parseFloat(acceptedInput.val()) || 0) : qtyReceived;

        details.push({
            id: detailId,
            material_id: $(this).data('product-id'),
            qty_received: qtyReceived,
            qty_accepted: qtyAccepted,
            reject_note: $('.confirm-reject-note[data-detail-id="' + detailId + '"]').val() || null
        });
    });

    if (hasNegative) {
        alert('Qty diterima tidak boleh minus!');
        return false;
    }

    $('#confirmDetailsData').val(JSON.stringify(details));
    this.submit();
});

function deleteDelivery(id) {
    $('#confirmDeleteBtn').attr('href', '<?= route('deliverymaterials.delete', 0) ?>/' + id);
    $('#deleteDeliveryModal').modal('show');
}

function formatDate(dateString) {
    let date = new Date(dateString);
    let day = String(date.getDate()).padStart(2, '0');
    let month = String(date.getMonth() + 1).padStart(2, '0');
    let year = date.getFullYear();
    return day + '/' + month + '/' + year;
}
</script>
<?= $this->endSection() ?>