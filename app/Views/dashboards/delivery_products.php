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
                    <!-- Filter Section -->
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
        <div class="modal-dialog modal-lg" role="document">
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
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="5%">#</th>
                                            <th width="20%">Product Code</th>
                                            <th width="25%">Product Name</th>
                                            <th width="10%">Unit</th>
                                            <th width="12%" class="text-center">Ordered</th>
                                            <th width="12%" class="text-center">Delivered</th>
                                            <th width="12%" class="text-center">Remaining</th>
                                            <th width="14%" class="text-center">Delivery Qty</th>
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

<!-- Modal View Delivery Details -->
<div class="modal fade" id="viewDeliveryModal" tabindex="-1" role="dialog" aria-labelledby="viewDeliveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewDeliveryModalLabel">Delivery Product Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Code</label>
                            <input type="text" class="form-control" id="view_code" readonly>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Date</label>
                            <input type="text" class="form-control" id="view_date" readonly>
                        </div>
                    </div>
                    <div class="col-md-4">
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
    <!-- Modal Confirm Delivery -->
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
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.15.2/js/selectize.min.js"
        integrity="sha512-IOebNkvA/HZjMM7MxL0NYeLYEalloZ8ckak+NDtOViP7oiYzG5vn6WVXyrJDiJPhl4yRdmNAG49iuLmhkUdVsQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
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
                loadTransactionDetails(value);
            } else {
                $('#transactionInfo').hide();
                $('#submitDeliveryBtn').prop('disabled', true);
            }
        }
    });

    $('[data-toggle="tooltip"]').tooltip();
});

function loadTransactionDetails(transactionId) {
    $.ajax({
        url: '<?= base_url('delivery-product/get-transaction-details') ?>',
        type: 'GET',
        data: { transaction_id: transactionId },
        dataType: 'json',
        beforeSend: function() {
            $('#transactionDetailsBody').html('<tr><td colspan="8" class="text-center">Loading...</td></tr>');
            $('#transactionInfo').show();
        },
        success: function(response) {
            if (response.success) {
                let html = '';
                let hasRemaining = false;
                
                $.each(response.data.details, function(index, detail) {
                    if (detail.remaining_qty > 0) {
                        hasRemaining = true;
                        html += '<tr>';
                        html += '<td>' + (index + 1) + '</td>';
                        html += '<td>' + (detail.product?.code || '-') + '</td>';
                        html += '<td>' + (detail.product?.name || '-') + '</td>';
                        html += '<td>' + (detail.product?.unit_name || '-') + '</td>';
                        html += '<td class="text-center">' + parseFloat(detail.qty).toFixed(2) + '</td>';
                        html += '<td class="text-center">' + parseFloat(detail.delivered_qty).toFixed(2) + '</td>';
                        html += '<td class="text-center"><strong>' + parseFloat(detail.remaining_qty).toFixed(2) + '</strong></td>';
                        html += '<td style="padding:0 !important;">';
                        html += '<input type="number" class="form-control qty-input delivery-qty" ';
                        html += 'data-product-id="' + detail.product_id + '" ';
                        html += 'data-max="' + detail.remaining_qty + '" ';
                        html += 'step="1" min="0" max="' + detail.remaining_qty + '" value="0">';
                        html += '</td>';
                        html += '</tr>';
                    }
                });
                
                if (!hasRemaining) {
                    html = '<tr><td colspan="8" class="text-center text-warning">All products have been fully delivered</td></tr>';
                }
                
                $('#transactionDetailsBody').html(html);
                
                $('.delivery-qty').on('input', function() {
                    let max = parseFloat($(this).data('max'));
                    let val = parseFloat($(this).val()) || 0;
                    
                    if (val > max) {
                        $(this).val(max);
                    }
                    
                    validateDeliveryQty();
                });
                
            } else {
                $('#transactionDetailsBody').html('<tr><td colspan="8" class="text-center text-danger">' + response.message + '</td></tr>');
                $('#submitDeliveryBtn').prop('disabled', true);
            }
        },
        error: function() {
            $('#transactionDetailsBody').html('<tr><td colspan="8" class="text-center text-danger">Failed to load transaction details</td></tr>');
            $('#submitDeliveryBtn').prop('disabled', true);
        }
    });
}

function validateDeliveryQty() {
    let hasQty = false;
    let details = [];
    
    $('.delivery-qty').each(function() {
        let qty = parseFloat($(this).val()) || 0;
        if (qty > 0) {
            hasQty = true;
            details.push({
                product_id: $(this).data('product-id'),
                qty: qty
            });
        }
    });
    
    $('#detailsData').val(JSON.stringify(details));
    $('#submitDeliveryBtn').prop('disabled', !hasQty);
}

$('#addDeliveryForm').on('submit', function(e) {
    e.preventDefault();
    
    let details = [];
    let hasQty = false;
    
    $('.delivery-qty').each(function() {
        let qty = parseFloat($(this).val()) || 0;
        if (qty > 0) {
            hasQty = true;
            details.push({
                product_id: $(this).data('product-id'),
                qty: qty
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
                
                $('#view_code').val(delivery.code);
                $('#view_date').val(formatDate(delivery.date));
                $('#view_status').val(delivery.status === 'pending' ? 'Pending' : 'Confirmed');
                
                // Show/hide qty_received column based on status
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
                        
                        // Status badge
                        let qtyDelivered = parseFloat(detail.qty);
                        let qtyReceived = parseFloat(detail.qty_received || 0);
                        
                        if (qtyReceived === qtyDelivered) {
                            html += '<td class="text-center"><span class="badge badge-match">Sama</span></td>';
                        } else {
                            html += '<td class="text-center"><span class="badge badge-mismatch">Selisih</span></td>';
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
                product_id: $(this).data('product-id'),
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
                    html += '<span class="badge badge-match">Sama</span>';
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
                        statusCell.html('<span class="badge badge-match">Sama</span>');
                    } else {
                        statusCell.html('<span class="badge badge-mismatch">Selisih</span>');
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