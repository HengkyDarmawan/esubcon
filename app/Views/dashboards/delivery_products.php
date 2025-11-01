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
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Status</label>
                                            <select name="status" class="form-control">
                                                <option value="">All Status</option>
                                                <option value="pending" <?= ($filters['status'] ?? '') == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="confirm" <?= ($filters['status'] ?? '') == 'confirm' ? 'selected' : '' ?>>Confirmed</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Date From</label>
                                            <input type="date" name="date_from" class="form-control" value="<?= $filters['date_from'] ?? '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Date To</label>
                                            <input type="date" name="date_to" class="form-control" value="<?= $filters['date_to'] ?? '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Search</label>
                                            <input type="text" name="search" class="form-control" placeholder="Code or Transaction" value="<?= $filters['search'] ?? '' ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="fa fa-search"></i> Filter
                                            </button>
                                            <a href="<?= route('dashboard.deliveryproducts') ?>" class="btn btn-default btn-sm">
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
                                <?php foreach ($deliveryProducts as $no => $delivery): ?>
                                <tr>
                                    <td><?= $no+1 ?></td>
                                    <td><strong><?= $delivery['code'] ?></strong></td>
                                    <td><?= $delivery['transaction_code'] ?? '-' ?></td>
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
                                            <?php if ($delivery['status'] != 'confirm'): ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="window.open('<?= route_to('dashboard.transactions.delivery-sj', $delivery['id']) ?>')" 
                                                        data-toggle="tooltip" title="SJ Delivery">
                                                    <i class="fa fa-file-invoice"></i>
                                                </button>
                                            <?php endif; ?>
                                            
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
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="transaction_id">Transaction <span class="text-danger">*</span></label>
                                    <select class="form-control" id="transaction_id" name="transaction_id" required>
                                        <option value="">Select Transaction</option>
                                        <?php foreach ($transactions as $transaction): ?>
                                            <option value="<?= $transaction['id'] ?>"><?= $transaction['code'] ?> - <?= date('d/m/Y', strtotime($transaction['date'])) ?></option>
                                        <?php endforeach; ?>
                                    </select>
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
                            <h5 class="mb-3">Transaction Details</h5>
                            <div class="alert alert-info">
                                <strong>Info:</strong> Click <i class="fa fa-clone"></i> button to clone product with unit conversion. You can clone multiple times with different units. Enter delivery qty after cloning.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="3%">#</th>
                                            <th width="15%">Product Code</th>
                                            <th width="20%">Product Name</th>
                                            <th width="10%">Unit</th>
                                            <th width="10%" class="text-center">Ordered</th>
                                            <th width="10%" class="text-center">Delivered</th>
                                            <th width="10%" class="text-center">Remaining</th>
                                            <th width="10%" class="text-center">Delivery Qty</th>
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
                    <label for="clone_qty">Quantity to Convert (in <?= '' ?><span id="clone_unit_label"></span>) <span class="text-danger">*</span></label>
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
                <h5 class="modal-title" id="viewDeliveryModalLabel">Delivery Product Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label>Transaction Code</label>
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
                                <th width="20%">Product Code</th>
                                <th width="25%">Product Name</th>
                                <th width="15%">Unit</th>
                                <th width="15%" class="text-right">Qty Delivered</th>
                                <th width="15%" class="text-right" id="qtyReceivedHeader" style="display: none;">Qty Received</th>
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

<?php if (user_permission('deliveryproducts.process')) { ?>
    <div class="modal fade" id="confirmDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="confirmDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeliveryModalLabel">Confirm Delivery Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="confirmDeliveryForm" method="post">
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <strong>Warning:</strong> Please verify the quantity received for each product. This action will reduce product stock and cannot be undone!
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
                                        <th width="5%">#</th>
                                        <th width="20%">Product Code</th>
                                        <th width="25%">Product Name</th>
                                        <th width="12%">Unit</th>
                                        <th width="15%" class="text-center">Qty Delivered</th>
                                        <th width="18%" class="text-center">Qty Received <span class="text-danger">*</span></th>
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
    .selectize-control.single .selectize-input,
    .selectize-dropdown.single {
        border: none;
    }

    .selectize-control.single .selectize-input {
        box-shadow: none;
        background-color: white;
        background-image: none;
        background-repeat: repeat-x;
        font-family: "ubuntu-regular", sans-serif;
        font-size: 14px;
    }

    .selectize-dropdown .selectize-dropdown-content .option {
        font-size: 14px;
        padding: 8px 12px;
    }
    
    .selectize-control {
        position: relative;
        padding: 9px;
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

    .badge-cloned {
        background-color: #17a2b8;
        color: white;
    }

    .cloned-row {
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
let clonedProducts = [];
let currentCloneData = null;
let productRowCounter = 0;
let transactionProducts = {};
let originalRemainingQty = {}; 

$(document).ready(function() {
    var table = $('#deliveryTable').DataTable({
        order: [[0, 'desc']],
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

    $('#transaction_id').selectize({
        placeholder: 'Select Transaction',
        onChange: function(value) {
            if (value) {
                resetDeliveryForm();
                loadTransactionDetails(value);
            } else {
                $('#transactionInfo').hide();
                $('#submitDeliveryBtn').prop('disabled', true);
            }
        }
    });

    $('[data-toggle="tooltip"]').tooltip();

    $('#clone_target_unit').on('change', function() {
        calculateConversionPreview();
    });

    $('#clone_qty').on('input', function() {
        calculateConversionPreview();
    });

    $('#confirmCloneBtn').on('click', function() {
        confirmClone();
    });

    $('#cloneProductModal').on('hidden.bs.modal', function() {
        resetCloneModal();
    });

    $('#addDeliveryModal').on('hidden.bs.modal', function() {
        resetDeliveryForm();
    });
});

function resetDeliveryForm() {
    clonedProducts = [];
    productRowCounter = 0;
    transactionProducts = {};
    originalRemainingQty = {};
    $('#transactionDetailsBody').empty();
    $('#transactionInfo').hide();
    $('#submitDeliveryBtn').prop('disabled', true);
}

function resetCloneModal() {
    currentCloneData = null;
    $('#clone_target_unit').val('').empty().append('<option value="">Select Target Unit</option>');
    $('#clone_qty').val('');
    $('#clone_conversion_info').hide();
    $('#clone_result_info').hide();
    $('#confirmCloneBtn').prop('disabled', true);
}

function loadTransactionDetails(transactionId) {
    $.ajax({
        url: '<?= base_url('delivery-product/get-transaction-details') ?>',
        type: 'GET',
        data: { transaction_id: transactionId },
        dataType: 'json',
        beforeSend: function() {
            $('#transactionDetailsBody').html('<tr><td colspan="9" class="text-center">Loading...</td></tr>');
            $('#transactionInfo').show();
        },
        success: function(response) {
            if (response.success) {
                let html = '';
                let hasRemaining = false;
                
                $.each(response.data.details, function(index, detail) {
                    if (detail.remaining_qty > 0) {
                        hasRemaining = true;
                        productRowCounter++;
                        let rowId = 'row-' + productRowCounter;
                        
                        originalRemainingQty[detail.product_id] = detail.remaining_qty;
                        
                        transactionProducts[detail.product_id] = {
                            code: detail.product?.code || '-',
                            name: detail.product?.name || '-',
                            unit_name: detail.product?.unit_name || '-',
                            unit_id: detail.product.unit_id,
                            max_qty: detail.remaining_qty,
                            ordered_qty: detail.qty,
                            delivered_qty: detail.delivered_qty,
                            remaining_qty: detail.remaining_qty
                        };
                        
                        html += '<tr id="' + rowId + '" data-product-id="' + detail.product_id + '" data-is-original="true">';
                        html += '<td>' + productRowCounter + '</td>';
                        html += '<td>' + (detail.product?.code || '-') + '</td>';
                        html += '<td>' + (detail.product?.name || '-') + '</td>';
                        html += '<td>' + (detail.product?.unit_name || '-') + '</td>';
                        html += '<td class="text-center">' + parseFloat(detail.qty).toFixed(2) + '</td>';
                        html += '<td class="text-center">' + parseFloat(detail.delivered_qty).toFixed(2) + '</td>';
                        html += '<td class="text-center remaining-qty" data-product-id="' + detail.product_id + '"><strong>' + parseFloat(detail.remaining_qty).toFixed(2) + '</strong></td>';
                        html += '<td style="padding:0 !important;">';
                        html += '<input type="number" class="form-control qty-input delivery-qty" ';
                        html += 'data-product-id="' + detail.product_id + '" ';
                        html += 'data-row-id="' + rowId + '" ';
                        html += 'step="1" min="0" max="' + detail.remaining_qty + '" value="0" placeholder="0">';
                        html += '</td>';
                        html += '<td class="text-center">';
                        html += '<button type="button" class="btn btn-sm btn-info" onclick="openCloneModal(\'' + rowId + '\', ' + detail.product_id + ')" title="Clone with conversion">';
                        html += '<i class="fa fa-clone"></i>';
                        html += '</button>';
                        html += '</td>';
                        html += '</tr>';
                    }
                });
                
                if (!hasRemaining) {
                    html = '<tr><td colspan="9" class="text-center text-warning">All products have been fully delivered</td></tr>';
                }
                
                $('#transactionDetailsBody').html(html);
                
                $('.delivery-qty').on('input', function() {
                    updateRemainingQty();
                    validateDeliveryQty();
                });
                
            } else {
                $('#transactionDetailsBody').html('<tr><td colspan="9" class="text-center text-danger">' + response.message + '</td></tr>');
                $('#submitDeliveryBtn').prop('disabled', true);
            }
        },
        error: function() {
            $('#transactionDetailsBody').html('<tr><td colspan="9" class="text-center text-danger">Failed to load transaction details</td></tr>');
            $('#submitDeliveryBtn').prop('disabled', true);
        }
    });
}

function openCloneModal(rowId, productId) {
    let productData = transactionProducts[productId];
    
    if (!productData) {
        alert('Product data not found!');
        return;
    }
    
    currentCloneData = {
        rowId: rowId,
        productId: productId,
        productName: productData.name,
        unitName: productData.unit_name,
        unitId: productData.unit_id,
        maxQty: productData.max_qty
    };
    
    $('#clone_product_name').text(productData.name);
    $('#clone_current_unit').text(productData.unit_name);
    $('#clone_max_qty').text(productData.max_qty);
    $('#clone_unit_label').text(productData.unit_name);
    $('#clone_qty').attr('max', productData.max_qty).val('');
    $('#clone_conversion_info').hide();
    $('#clone_result_info').hide();
    $('#confirmCloneBtn').prop('disabled', true);
    
    $.ajax({
        url: '<?= base_url('delivery-product/get-unit-conversions') ?>',
        type: 'GET',
        data: { unit_id: productData.unit_id },
        dataType: 'json',
        success: function(response) {
            if (response.success && response.data.length > 0) {
                let options = '<option value="">Select Target Unit</option>';
                $.each(response.data, function(index, conversion) {
                    options += '<option value="' + conversion.target_unit_id + '" ';
                    options += 'data-ratio-from="' + conversion.ratio_from + '" ';
                    options += 'data-ratio-to="' + conversion.ratio_to + '" ';
                    options += 'data-unit-name="' + conversion.target_unit_name + '">';
                    options += conversion.target_unit_name + ' (' + parseFloat(conversion.ratio_from).toFixed(2) + ':' + parseFloat(conversion.ratio_to).toFixed(2) + ')';
                    options += '</option>';
                });
                $('#clone_target_unit').html(options);
                $('#cloneProductModal').modal('show');
            } else {
                alert('No unit conversions available for this product');
            }
        },
        error: function() {
            alert('Failed to load unit conversions');
        }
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
    
    let selectedOption = $('#clone_target_unit option:selected');
    let ratioFrom = parseFloat(selectedOption.data('ratio-from'));
    let ratioTo = parseFloat(selectedOption.data('ratio-to'));
    let targetUnitName = selectedOption.data('unit-name');
    
    let convertedQty = Math.floor(cloneQty / ratioFrom) * ratioTo;
    
    currentCloneData.targetUnitId = targetUnitId;
    currentCloneData.targetUnitName = targetUnitName;
    currentCloneData.cloneQty = cloneQty;
    currentCloneData.convertedQty = convertedQty;
    currentCloneData.ratioFrom = ratioFrom;
    currentCloneData.ratioTo = ratioTo;
    
    let conversionText = ratioFrom + ' ' + currentCloneData.unitName + ' = ' + ratioTo + ' ' + targetUnitName;
    $('#clone_conversion_info').html('<strong>Conversion:</strong> ' + conversionText).show();
    
    let resultText = '<strong>Result:</strong><br>';
    resultText += cloneQty + ' ' + currentCloneData.unitName + ' will be converted to ' + convertedQty + ' ' + targetUnitName;
    $('#clone_result_info').html(resultText).show();
    
    $('#confirmCloneBtn').prop('disabled', false);
}

function confirmClone() {
    if (!currentCloneData || !currentCloneData.targetUnitId || !currentCloneData.cloneQty) {
        return;
    }
    
    productRowCounter++;
    let newRowId = 'row-' + productRowCounter;
    
    let clonedRow = '<tr id="' + newRowId + '" class="cloned-row" data-original-product-id="' + currentCloneData.productId + '" data-is-clone="true">';
    clonedRow += '<td>' + productRowCounter + '</td>';
    clonedRow += '<td>' + transactionProducts[currentCloneData.productId].code + ' <span class="badge badge-cloned">CLONED</span></td>';
    clonedRow += '<td>' + currentCloneData.productName + '</td>';
    clonedRow += '<td>' + currentCloneData.targetUnitName + '</td>';
    clonedRow += '<td class="text-center">-</td>';
    clonedRow += '<td class="text-center">-</td>';
    clonedRow += '<td class="text-center"><strong>-</strong></td>';
    clonedRow += '<td style="padding:0 !important;">';
    clonedRow += '<input type="number" class="form-control qty-input delivery-qty cloned-qty" ';
    clonedRow += 'data-original-product-id="' + currentCloneData.productId + '" ';
    clonedRow += 'data-target-unit-id="' + currentCloneData.targetUnitId + '" ';
    clonedRow += 'data-clone-qty="' + currentCloneData.cloneQty + '" ';
    clonedRow += 'data-converted-qty="' + currentCloneData.convertedQty + '" ';
    clonedRow += 'data-ratio-from="' + currentCloneData.ratioFrom + '" ';
    clonedRow += 'data-ratio-to="' + currentCloneData.ratioTo + '" ';
    clonedRow += 'data-row-id="' + newRowId + '" ';
    clonedRow += 'step="1" min="0" max="' + currentCloneData.convertedQty + '" value="' + currentCloneData.convertedQty + '" placeholder="0">';
    clonedRow += '</td>';
    clonedRow += '<td class="text-center">';
    clonedRow += '<button type="button" class="btn btn-sm btn-danger" onclick="removeClonedRow(\'' + newRowId + '\')">';
    clonedRow += '<i class="fa fa-trash"></i>';
    clonedRow += '</button>';
    clonedRow += '</td>';
    clonedRow += '</tr>';
    
    let insertAfter = null;
    $('#transactionDetailsBody tr').each(function() {
        let prodId = $(this).data('original-product-id') || $(this).data('product-id');
        if (prodId == currentCloneData.productId) {
            insertAfter = $(this);
        }
    });
    
    if (insertAfter) {
        insertAfter.after(clonedRow);
    } else {
        $('#' + currentCloneData.rowId).after(clonedRow);
    }
    
    $('#' + newRowId + ' .delivery-qty').on('input', function() {
        let max = parseFloat($(this).attr('max'));
        let val = parseFloat($(this).val()) || 0;
        
        if (val > max) {
            $(this).val(max);
        }
        
        updateRemainingQty();
        validateDeliveryQty();
    });
    
    updateRemainingQty();
    validateDeliveryQty();
    $('#cloneProductModal').modal('hide');
}

function removeClonedRow(clonedRowId) {
    if (!confirm('Remove this cloned product?')) {
        return;
    }
    
    $('#' + clonedRowId).remove();
    updateRemainingQty();
    validateDeliveryQty();
}

function validateDeliveryQty() {
    let hasQty = false;
    
    $('.delivery-qty').each(function() {
        let qty = parseFloat($(this).val()) || 0;
        if (qty > 0) {
            hasQty = true;
            return false;
        }
    });
    
    $('#submitDeliveryBtn').prop('disabled', !hasQty);
}

function updateRemainingQty() {
    let productDeliveries = {};
    
    $.each(originalRemainingQty, function(productId, remainingQty) {
        productDeliveries[productId] = {
            totalDelivered: 0,
            remaining: remainingQty
        };
    });
    
    $('#transactionDetailsBody tr[data-is-original="true"]').each(function() {
        let qtyInput = $(this).find('.delivery-qty');
        let productId = qtyInput.data('product-id');
        let qty = parseFloat(qtyInput.val()) || 0;
        
        if (productDeliveries[productId]) {
            productDeliveries[productId].totalDelivered += qty;
        }
    });
    
    $('#transactionDetailsBody tr[data-is-clone="true"]').each(function() {
        let qtyInput = $(this).find('.delivery-qty');
        let originalProductId = qtyInput.data('original-product-id');
        let qtyInTargetUnit = parseFloat(qtyInput.val()) || 0;
        
        let ratioFrom = parseFloat(qtyInput.data('ratio-from'));
        let ratioTo = parseFloat(qtyInput.data('ratio-to')); 
        
        let qtyInOriginalUnit = (qtyInTargetUnit * ratioFrom) / ratioTo;
        
        if (productDeliveries[originalProductId]) {
            productDeliveries[originalProductId].totalDelivered += qtyInOriginalUnit;
        }
    });
    
    $.each(productDeliveries, function(productId, data) {
        let remaining = data.remaining - data.totalDelivered;
        
        $('.remaining-qty[data-product-id="' + productId + '"]').html(
            '<strong>' + remaining.toFixed(2) + '</strong>'
        );
        
        if (remaining < 0) {
            $('.remaining-qty[data-product-id="' + productId + '"]').addClass('text-danger');
        } else {
            $('.remaining-qty[data-product-id="' + productId + '"]').removeClass('text-danger');
        }
        
        let originalInput = $('#transactionDetailsBody tr[data-is-original="true"][data-product-id="' + productId + '"] .delivery-qty');
        let currentVal = parseFloat(originalInput.val()) || 0;
        let maxAllowed = originalRemainingQty[productId];
        
        let usedByClones = 0;
        $('#transactionDetailsBody tr[data-is-clone="true"]').each(function() {
            let cloneInput = $(this).find('.delivery-qty');
            if (cloneInput.data('original-product-id') == productId) {
                let qtyInTargetUnit = parseFloat(cloneInput.val()) || 0;
                let ratioFrom = parseFloat(cloneInput.data('ratio-from'));
                let ratioTo = parseFloat(cloneInput.data('ratio-to'));
                usedByClones += (qtyInTargetUnit * ratioFrom) / ratioTo;
            }
        });
        
        let availableForOriginal = maxAllowed - usedByClones;
        if (currentVal > availableForOriginal) {
            originalInput.val(Math.max(0, Math.floor(availableForOriginal)));
        }
        
        $('#transactionDetailsBody tr[data-is-clone="true"]').each(function() {
            let cloneInput = $(this).find('.delivery-qty');
            if (cloneInput.data('original-product-id') == productId) {
                let currentCloneVal = parseFloat(cloneInput.val()) || 0;
                let maxCloneVal = parseFloat(cloneInput.attr('max'));
                
                let otherClones = 0;
                let thisClone = $(this);
                $('#transactionDetailsBody tr[data-is-clone="true"]').each(function() {
                    if (!$(this).is(thisClone)) {
                        let otherInput = $(this).find('.delivery-qty');
                        if (otherInput.data('original-product-id') == productId) {
                            let qtyInTargetUnit = parseFloat(otherInput.val()) || 0;
                            let ratioFrom = parseFloat(otherInput.data('ratio-from'));
                            let ratioTo = parseFloat(otherInput.data('ratio-to'));
                            otherClones += (qtyInTargetUnit * ratioFrom) / ratioTo;
                        }
                    }
                });
                
                let originalRowQty = parseFloat(originalInput.val()) || 0;
                let totalOtherUsage = originalRowQty + otherClones;
                
                let ratioFrom = parseFloat(cloneInput.data('ratio-from'));
                let ratioTo = parseFloat(cloneInput.data('ratio-to'));
                
                let availableInOriginal = maxAllowed - totalOtherUsage;
                let maxAllowedInTarget = Math.floor((availableInOriginal * ratioTo) / ratioFrom);
                
                maxAllowedInTarget = Math.min(maxAllowedInTarget, maxCloneVal);
                
                if (currentCloneVal > maxAllowedInTarget) {
                    cloneInput.val(Math.max(0, maxAllowedInTarget));
                }
            }
        });
    });
}

$('#addDeliveryForm').on('submit', function(e) {
    e.preventDefault();
    
    let details = [];
    let hasQty = false;
    
    $('#transactionDetailsBody tr[data-is-original="true"]').each(function() {
        let qtyInput = $(this).find('.delivery-qty');
        let qty = parseFloat(qtyInput.val()) || 0;
        
        if (qty > 0) {
            hasQty = true;
            details.push({
                original_product_id: qtyInput.data('product-id'),
                qty: qty,
                is_clone: false
            });
        }
    });
    
    $('#transactionDetailsBody tr[data-is-clone="true"]').each(function() {
        let qtyInput = $(this).find('.delivery-qty');
        let qty = parseFloat(qtyInput.val()) || 0;
        
        if (qty > 0) {
            hasQty = true;
            let originalProductId = qtyInput.data('original-product-id');
            let targetUnitId = qtyInput.data('target-unit-id');
            let cloneQty = parseFloat(qtyInput.data('clone-qty'));
            let convertedQty = parseFloat(qtyInput.data('converted-qty'));
            
            let ratioFrom = parseFloat(qtyInput.data('ratio-from'));
            let ratioTo = parseFloat(qtyInput.data('ratio-to'));
            let originalQtyUsed = (qty / ratioTo) * ratioFrom;
            
            details.push({
                original_product_id: originalProductId,
                target_unit_id: targetUnitId,
                qty: qty,
                is_clone: true,
                original_qty_used: originalQtyUsed
            });
        }
    });
    
    if (!hasQty) {
        alert('Please enter at least one delivery quantity!');
        return false;
    }
    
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
            if (response.success) {
                let delivery = response.data;
                
                $('#view_code').val(delivery['details'][0].transaction_code);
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
                    html += '<td>' + (detail.product_code || '-') + '</td>';
                    html += '<td>' + (detail.product_name || '-') + '</td>';
                    html += '<td>' + (detail.unit_name || '-') + '</td>';
                    html += '<td class="text-right"><strong>' + parseFloat(detail.qty).toFixed(2) + '</strong></td>';
                    
                    if (delivery.status === 'confirm') {
                        html += '<td class="text-right"><strong>' + parseFloat(detail.qty_received || 0).toFixed(2) + '</strong></td>';
                        
                        let qtyDelivered = parseFloat(detail.qty);
                        let qtyReceived = parseFloat(detail.qty_received || 0);
                        
                        if (qtyReceived === qtyDelivered) {
                            html += '<td class="text-center"><span class="badge badge-match">Match</span></td>';
                        } else {
                            html += '<td class="text-center"><span class="badge badge-mismatch">Diff</span></td>';
                        }
                    }
                    
                    html += '</tr>';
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
        url: '<?= base_url('delivery-product/get-delivery-details') ?>',
        type: 'GET',
        data: { delivery_id: id },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                let delivery = response.data;
                
                $('#edit_code').val(delivery.code);
                $('#edit_date').val(delivery.date);
                $('#editDeliveryForm').attr('action', '<?= route('deliveryproducts.update', 0) ?>/' + id);
                
                let html = '';
                $.each(delivery.details, function(index, detail) {
                    html += '<tr>';
                    html += '<td>' + (index + 1) + '</td>';
                    html += '<td>' + (detail.product_code || '-') + '</td>';
                    html += '<td>' + (detail.product_name || '-') + '</td>';
                    html += '<td>' + (detail.unit_name || '-') + '</td>';
                    html += '<td class="text-center">' + parseFloat(detail.qty).toFixed(2) + '</td>';
                    html += '<td style="padding:0 !important;">';
                    html += '<input type="number" class="form-control qty-input edit-delivery-qty" ';
                    html += 'data-product-id="' + detail.product_id + '" ';
                    html += 'step="1" min="0" value="' + detail.qty + '" required>';
                    html += '</td>';
                    html += '</tr>';
                });
                
                $('#editDetailsBody').html(html);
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
    
    $('.edit-delivery-qty').each(function() {
        let qty = parseFloat($(this).val()) || 0;
        if (qty > 0) {
            hasQty = true;
            details.push({
                original_product_id: $(this).data('product-id'),
                qty: qty
            });
        }
    });
    
    if (!hasQty) {
        alert('Please enter at least one delivery quantity!');
        return false;
    }
    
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
            if (response.success) {
                let delivery = response.data;
                
                $('#confirm_code').val(delivery.code);
                $('#confirm_date').val(formatDate(delivery.date));
                $('#confirmDeliveryForm').attr('action', '<?= route('deliveryproducts.status', 0) ?>/' + id);
                
                let html = '';
                $.each(delivery.details, function(index, detail) {
                    html += '<tr>';
                    html += '<td>' + (index + 1) + '</td>';
                    html += '<td>' + (detail.product_code || '-') + '</td>';
                    html += '<td>' + (detail.product_name || '-') + '</td>';
                    html += '<td>' + (detail.unit_name || '-') + '</td>';
                    html += '<td class="text-center"><strong>' + parseFloat(detail.qty).toFixed(2) + '</strong></td>';
                    html += '<td style="padding:0 !important;">';
                    html += '<input type="number" class="form-control qty-input confirm-qty-received" ';
                    html += 'data-product-id="' + detail.product_id + '" ';
                    html += 'data-qty-delivered="' + detail.qty + '" ';
                    html += 'step="1" min="0" value="' + detail.qty + '" required>';
                    html += '</td>';
                    html += '<td class="text-center status-indicator-' + detail.product_id + '">';
                    html += '<span class="badge badge-match">Match</span>';
                    html += '</td>';
                    html += '</tr>';
                });
                
                $('#confirmDetailsBody').html(html);
                
                $('.confirm-qty-received').on('input', function() {
                    let productId = $(this).data('product-id');
                    let qtyDelivered = parseFloat($(this).data('qty-delivered'));
                    let qtyReceived = parseFloat($(this).val()) || 0;
                    
                    let statusCell = $('.status-indicator-' + productId);
                    
                    if (qtyReceived === qtyDelivered) {
                        statusCell.html('<span class="badge badge-match">Match</span>');
                    } else {
                        statusCell.html('<span class="badge badge-mismatch">Diff</span>');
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
    
    $('.confirm-qty-received').each(function() {
        let qtyReceived = parseFloat($(this).val()) || 0;
        details.push({
            product_id: $(this).data('product-id'),
            qty_received: qtyReceived
        });
    });
    
    $('#confirmDetailsData').val(JSON.stringify(details));
    this.submit();
});

function deleteDelivery(id) {
    $('#confirmDeleteBtn').attr('href', '<?= route('deliveryproducts.delete', 0) ?>/' + id);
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