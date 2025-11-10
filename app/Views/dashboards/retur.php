<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Retur Management</h2>
                <h5 class="text-white op-7 mb-2">Manage retur from transactions and deliveries</h5>
            </div>
            <?php if (user_permission('retur.create')) { ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addReturModal">
                        <i class="fa fa-plus"></i> Create Retur
                    </button>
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
                    <h4 class="card-title">Retur List</h4>
                    <form action="<?= base_url('dashboard/retur') ?>" class="row mt-2 ml-0">
                        <select class="form-control col-sm-2 selectpicker" data-live-search="true"  name="retur_type" id="filterReturType">
                            <option value="">All Types</option>
                            <option value="transaction" <?= service('request')->getGet('retur_type') === 'transaction' ? 'selected' : '' ?>>Transaction</option>
                            <option value="delivery" <?= service('request')->getGet('retur_type') === 'delivery' ? 'selected' : '' ?>>Delivery</option>
                        </select>
                        <select class="form-control col-sm-2 ml-2" name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?= service('request')->getGet('status') === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= service('request')->getGet('status') === 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="rejected" <?= service('request')->getGet('status') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                        <select class="form-control col-sm-3 ml-2 selectpicker" data-live-search="true"  name="transaction_id" id="filterTransaction">
                            <option value="">Select Transaction</option>
                            <?php foreach ($transactions as $transaction): ?>
                                <option value="<?= $transaction['id'] ?>" <?= service('request')->getGet('transaction_id') == $transaction['id'] ? 'selected' : '' ?>>
                                    <?= esc($transaction['code']) ?> - <?= esc($transaction['name_sj'] ?? 'N/A') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-dark ml-2">Filter</button>
                        <a href="<?= base_url('dashboard/retur') ?>" class="btn btn-primary ml-2">Reset</a>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="returTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Code</th>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Reference</th>
                                    <th>Subcon</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                    <th style="width: 150px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($returs as $retur): ?>
                                <tr>
                                    <td class="text-center"><?= $counter++ ?></td>
                                    <td><?= esc($retur['code']) ?></td>
                                    <td><?= date('d M Y', strtotime($retur['date'])) ?></td>
                                    <td>
                                        <?php if ($retur['retur_type'] === 'transaction'): ?>
                                            <span class="badge badge-info">Transaction</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Delivery</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($retur['retur_type'] === 'transaction'): ?>
                                            <?= esc($retur['transaction_code'] ?? '-') ?>
                                        <?php else: ?>
                                            <?= esc($retur['delivery_code'] ?? '-') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($retur['subcon_name'] ?? '-') ?></td>
                                    <td>
                                        <?php if ($retur['status'] === 'pending'): ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php elseif ($retur['status'] === 'approved'): ?>
                                            <span class="badge badge-success">Approved</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Confirmed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($retur['created_by_name'] ?? '-') ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <button type="button" class="btn btn-link btn-info btn-sm" 
                                                    onclick="viewReturInvoice(<?= $retur['id'] ?>)" 
                                                    title="View Invoice">
                                                <i class="fa fa-file-invoice"></i>
                                            </button>

                                            <?php if ($retur['status'] === 'confirmed'): ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                    onclick="window.open('<?= route_to('dashboard.transactions.retur-sj', $retur['retur_type'], $retur['id']) ?>')" 
                                                    data-toggle="tooltip" title="SJ Retur">
                                                    <i class="fa fa-file-invoice"></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <?php if ($retur['status'] === 'approved'): ?>
                                                <!-- $retur['retur_type'] === 'delivery' &&  -->
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="window.open('<?= route_to('dashboard.transactions.retur-po-gr', $retur['id']) ?>')" 
                                                        data-toggle="tooltip" title="PO GR Retur">
                                                    <i class="fas fa-file-download"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($retur['status'] === 'pending' && user_permission('retur.edit')): ?>
                                                <button type="button" class="btn btn-link btn-primary btn-sm" 
                                                        onclick="editRetur(<?= $retur['id'] ?>)" 
                                                        title="Edit Retur">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($retur['status'] === 'pending' && user_permission('retur.process')): ?>
                                                <button type="button" class="btn btn-link btn-success btn-sm" 
                                                        onclick="confirmRetur(<?= $retur['id'] ?>, '<?= esc($retur['code']) ?>')" 
                                                        title="Confirm Retur">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($retur['status'] === 'confirmed' && user_permission('retur.approve')): ?>
                                                <button type="button" class="btn btn-link btn-success btn-sm" 
                                                        onclick="approveRetur(<?= $retur['id'] ?>, '<?= esc($retur['code']) ?>')" 
                                                        title="Approve Retur">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($retur['status'] === 'pending' && user_permission('retur.delete')): ?>
                                                <button type="button" class="btn btn-link btn-danger btn-sm" 
                                                        onclick="deleteRetur(<?= $retur['id'] ?>, '<?= esc($retur['code']) ?>')" 
                                                        title="Delete Retur">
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

<?php if (user_permission('retur.create')) { ?>
<div class="modal fade" id="addReturModal" tabindex="-1" role="dialog" aria-labelledby="addReturModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addReturModalLabel">Create New Retur</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= route_to('retur.create') ?>" method="post" id="addReturForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="date">Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="date" name="date" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="retur_type">Retur Type <span class="text-danger">*</span></label>
                                <select class="form-control" id="retur_type" name="retur_type" required>
                                    <option value="">Select Type</option>
                                    <option value="transaction">Transaction (Material)</option>
                                    <option value="delivery">Delivery (Product)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" id="transactionSelectGroup" style="display: none;">
                        <label for="transaction_id">Transaction <span class="text-danger">*</span></label>
                        <select class="form-control" id="transaction_id selectpicker" data-live-search="true"  name="transaction_id">
                            <option value="">Select Transaction</option>
                            <?php foreach ($transactions as $transaction): ?>
                                <option value="<?= $transaction['id'] ?>">
                                    <?= esc($transaction['code']) ?> - <?= esc($transaction['name_sj'] ?? 'N/A') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" id="deliverySelectGroup" style="display: none;">
                        <label for="delivery_product_id">Delivery Product <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker" data-live-search="true"  id="delivery_product_id" name="delivery_product_id">
                            <option value="">Select Delivery</option>
                            <?php foreach ($deliveries as $delivery): ?>
                                <option value="<?= $delivery['id'] ?>">
                                    <?= esc($delivery['code']) ?> - <?= date('d M Y', strtotime($delivery['date'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">Retur Items</h6>
                        <button type="button" class="btn btn-sm btn-primary" id="loadItemsBtn" disabled>
                            <i class="fa fa-download"></i> Load Items
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered" id="returItemsTable">
                            <thead class="bg-light">
                                <tr>
                                    <th width="40%">Item</th>
                                    <th width="15%">Available Qty</th>
                                    <th width="15%">Retur Qty</th>
                                    <th width="25%">Reason</th>
                                    <th width="5%">
                                        <button type="button" class="btn btn-sm btn-success" id="addItemBtn" disabled>
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="returItemsBody">
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Please select retur type and reference</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <input type="hidden" name="details" id="returDetailsInput">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create Retur</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

<div class="modal fade" id="invoiceModal" tabindex="-1" role="dialog" aria-labelledby="invoiceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="invoiceModalLabel">Retur Invoice</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="invoiceContent">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="printInvoice()">
                    <i class="fa fa-print"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="approve" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Retur</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to confirm retur <strong id="confirmReturCode"></strong>?</p>
                <p class="text-info">This will update the stock accordingly.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="completeConfirmBtn" class="btn btn-success">Confirm</a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="approveReturModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Approve Retur</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to approve retur <strong id="approveReturCode"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="completeApproveBtn" class="btn btn-success">Approve</a>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteReturModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Retur</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete retur <strong id="deleteReturCode"></strong>?</p>
                <p class="text-danger">This action cannot be undone!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<!-- Edit Retur Modal -->
<?php if (user_permission('retur.edit')) { ?>
<div class="modal fade" id="editReturModal" tabindex="-1" role="dialog" aria-labelledby="editReturModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editReturModalLabel">Edit Retur</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="post" id="editReturForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_date">Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="edit_date" name="date" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_retur_type">Retur Type</label>
                                <input type="text" class="form-control" id="edit_retur_type" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" id="editTransactionGroup" style="display: none;">
                        <label for="edit_transaction_id">Transaction</label>
                        <input type="text" class="form-control" id="edit_transaction_id" readonly>
                    </div>

                    <div class="form-group" id="editDeliveryGroup" style="display: none;">
                        <label for="edit_delivery_product_id">Delivery Product</label>
                        <input type="text" class="form-control" id="edit_delivery_product_id" readonly>
                    </div>

                    <div class="form-group">
                        <label for="edit_notes">Notes</label>
                        <textarea class="form-control" id="edit_notes" name="notes" rows="2"></textarea>
                    </div>

                    <hr>

                    <h6 class="mb-3">Retur Items</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="bg-light">
                                <tr>
                                    <th width="50%">Item</th>
                                    <th width="20%">Retur Qty</th>
                                    <th width="30%">Reason</th>
                                </tr>
                            </thead>
                            <tbody id="editReturItemsBody">
                            </tbody>
                        </table>
                    </div>

                    <input type="hidden" name="details" id="editReturDetailsInput">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Retur</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-*.min.js"></script>
<script>
let availableItems = [];

$(document).ready(function() {
    $('#returTable').DataTable({
        columnDefs: [{
            targets: 0,
            orderable: false
        }]
    });

    $('#retur_type').on('change', function() {
        const type = $(this).val();
        
        $('#transactionSelectGroup').hide();
        $('#deliverySelectGroup').hide();
        $('#loadItemsBtn').prop('disabled', true);
        $('#addItemBtn').prop('disabled', true);
        
        if (type === 'transaction') {
            $('#transactionSelectGroup').show();
            $('#transaction_id').prop('required', true);
            $('#delivery_product_id').prop('required', false);
        } else if (type === 'delivery') {
            $('#deliverySelectGroup').show();
            $('#delivery_product_id').prop('required', true);
            $('#transaction_id').prop('required', false);
        }
        
        resetItemsTable();
    });

    $('#transaction_id, #delivery_product_id').on('change', function() {
        if ($(this).val()) {
            $('#loadItemsBtn').prop('disabled', false);
        } else {
            $('#loadItemsBtn').prop('disabled', true);
        }
        resetItemsTable();
    });

    $('#loadItemsBtn').on('click', function() {
        const type = $('#retur_type').val();
        
        if (type === 'transaction') {
            loadTransactionMaterials();
        } else {
            loadDeliveryProducts();
        }
    });

    $('#addItemBtn').on('click', function() {
        addItemRow();
    });

    $('#addReturForm').on('submit', function(e) {
        if (!validateAndBuildDetails()) {
            e.preventDefault();
            alert('Please add at least one item with quantity > 0');
        }
    });
});

function resetItemsTable() {
    availableItems = [];
    $('#returItemsBody').html('<tr><td colspan="5" class="text-center text-muted">Click "Load Items" to get items</td></tr>');
    $('#addItemBtn').prop('disabled', true);
}

function loadTransactionMaterials() {
    const transactionId = $('#transaction_id').val();
    
    $.ajax({
        url: '<?= base_url('retur/getTransactionMaterials') ?>',
        method: 'GET',
        data: { transaction_id: transactionId },
        success: function(response) {
            if (response.success) {
                availableItems = response.data.materials;
                renderItemsTable();
                $('#addItemBtn').prop('disabled', false);
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Failed to load materials');
        }
    });
}

function loadDeliveryProducts() {
    const deliveryId = $('#delivery_product_id').val();
    
    $.ajax({
        url: '<?= base_url('retur/getDeliveryProducts') ?>',
        method: 'GET',
        data: { delivery_id: deliveryId },
        success: function(response) {
            if (response.success) {
                availableItems = response.data.details.map(d => ({
                    product_id: d.product_id,
                    product_code: d.product_code,
                    product_name: d.product_name,
                    unit_name: d.unit_name,
                    quantity: d.qty,
                    quantity_received: d.qty_received
                }));
                renderItemsTable();
                $('#addItemBtn').prop('disabled', false);
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Failed to load products');
        }
    });
}

function renderItemsTable() {
    if (availableItems.length === 0) {
        $('#returItemsBody').html('<tr><td colspan="5" class="text-center text-muted">No items available</td></tr>');
        return;
    }
    
    $('#returItemsBody').empty();
    addItemRow();
}

function addItemRow() {
    const type = $('#retur_type').val();
    const rowIndex = $('#returItemsBody tr').length;
    
    let options = '<option value="">Select Item</option>';
    availableItems.forEach(item => {
        if (type === 'transaction') {
            options += `<option value="${item.material_id}" data-qty="${item.quantity}" data-unit="${item.unit_name}">
                ${item.material_code} - ${item.material_name} (${item.unit_name})
            </option>`;
        } else {
            options += `<option value="${item.product_id}" data-qty="${item.quantity_received}" data-qty-delivery="${item.quantity}" data-unit="${item.unit_name}">
                ${item.product_code} - ${item.product_name} (${item.unit_name})
            </option>`;
        }
    });
    
    let qtyAvailable = '';
    if (type === 'transaction') {
        qtyAvailable = `
            <div class="mb-2">
                <input type="text" class="form-control available-qty" readonly>
            </div>
        `;
    } else {
        qtyAvailable = `
            <div class="mb-2">
                <label class="form-label">Delivered</label>
                <input type="text" class="form-control available-qty-delivery" readonly>
            </div>
            <div class="mb-2">
                <label class="form-label">Received</label>
                <input type="text" class="form-control available-qty" readonly>
            </div>
        `;
    }

    const row = `
        <tr data-row="${rowIndex}">
            <td>
                <select class="form-control item-select" name="item_${rowIndex}" required>
                    ${options}
                </select>
            </td>
            <td>
                ${qtyAvailable}
            </td>
            <td>
                <input type="number" class="form-control retur-qty" step="0.01" min="0" required>
            </td>
            <td>
                <input type="text" class="form-control reason" placeholder="Reason for return">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-danger remove-item-btn">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
    
    $('#returItemsBody').append(row);
    
    $(`[name="item_${rowIndex}"]`).on('change', function() {
        const selected = $(this).find(':selected');
        const qty = selected.data('qty');
        const qtyDelivery = selected.data('qty-delivery');
        const unit = selected.data('unit');
        $(this).closest('tr').find('.available-qty').val(qty + ' ' + unit);

        if (qtyDelivery !== undefined) {
            $(this).closest('tr').find('.available-qty-delivery').val(qtyDelivery + ' ' + unit);
        }
    });
    
    $('.remove-item-btn').off('click').on('click', function() {
        if ($('#returItemsBody tr').length > 1) {
            $(this).closest('tr').remove();
        }
    });
}

function validateAndBuildDetails() {
    const type = $('#retur_type').val();
    const details = [];
    
    $('#returItemsBody tr').each(function() {
        const itemId = $(this).find('.item-select').val();
        const qty = parseFloat($(this).find('.retur-qty').val());
        const reason = $(this).find('.reason').val();
        
        if (itemId && qty > 0) {
            if (type === 'transaction') {
                details.push({
                    material_id: itemId,
                    qty: qty,
                    reason: reason
                });
            } else {
                details.push({
                    product_id: itemId,
                    qty: qty,
                    reason: reason
                });
            }
        }
    });
    
    if (details.length === 0) {
        return false;
    }
    
    $('#returDetailsInput').val(JSON.stringify(details));
    return true;
}

function viewReturInvoice(id) {
    $.ajax({
        url: '<?= base_url('retur/getReturDetails') ?>',
        method: 'GET',
        data: { retur_id: id },
        success: function(response) {
            if (response.success) {
                renderInvoice(response.data);
                $('#invoiceModal').modal('show');
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Failed to load retur details');
        }
    });
}

function renderInvoice(data) {
    const content = `
        <div class="invoice-container p-4" id="printableInvoice">
            <div class="text-center mb-4">
                <h3 class="mb-1">RETUR INVOICE</h3>
                <p class="text-muted">${data.code}</p>
            </div>
            
            <div class="row">
                <div class="col-md-12">
                    <h6>Retur Information</h6>
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td width="120">Date</td>
                            <td>: ${new Date(data.date).toLocaleDateString('id-ID')}</td>
                        </tr>
                        <tr>
                            <td>Type</td>
                            <td>: ${data.retur_type === 'transaction' ? 'Transaction (Material)' : 'Delivery (Product)'}</td>
                        </tr>
                        <tr>
                            <td>Reference</td>
                            <td>: ${data.retur_type === 'transaction' ? data.transaction_code : data.delivery_code}</td>
                        </tr>
                        <tr>
                            <td>Status</td>
                            <td>: <span class="badge badge-${data.status === 'approved' ? 'success' : data.status === 'rejected' ? 'danger' : 'warning'}">${data.status.toUpperCase()}</span></td>
                        </tr>
                        <tr>
                            <td width="120">Subcon</td>
                            <td>: ${data.subcon_name || '-'}</td>
                        </tr>
                        <tr>
                            <td>Created By</td>
                            <td>: ${data.created_by_name || '-'}</td>
                        </tr>
                        ${data.approved_by_name ? `<tr><td>Approved By</td><td>: ${data.approved_by_name}</td></tr>` : ''}
                        <tr>
                            <td>Notes</td>
                            <td>: ${data.notes || '-'}</td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <h6 class="mb-3">Retur Items</h6>
            <table class="table table-bordered">
                <thead class="bg-light">
                    <tr>
                        <th width="5%">#</th>
                        <th width="20%">Code</th>
                        <th width="35%">Item Name</th>
                        <th width="15%">Quantity</th>
                        <th width="25%">Reason</th>
                    </tr>
                </thead>
                <tbody>
                    ${data.details.map((item, index) => `
                        <tr>
                            <td class="text-center">${index + 1}</td>
                            <td>${data.retur_type === 'transaction' ? item.material_code : item.product_code}</td>
                            <td>${data.retur_type === 'transaction' ? item.material_name : item.product_name}</td>
                            <td>${parseFloat(item.qty).toLocaleString('id-ID')} ${item.unit_name}</td>
                            <td>${item.reason || '-'}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
            
            <div class="mt-4 text-right">
                <p class="mb-0"><small>Generated on: ${new Date().toLocaleString('id-ID')}</small></p>
            </div>
        </div>
    `;
    
    $('#invoiceContent').html(content);
}

function printInvoice() {
    const content = document.getElementById('printableInvoice').innerHTML;
    const printWindow = window.open('', '', 'height=600,width=800');
    
    printWindow.document.write('<html><head><title>Retur Invoice</title>');
    printWindow.document.write('<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">');
    printWindow.document.write('<style>body { padding: 20px; } @media print { .no-print { display: none; } }</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write(content);
    printWindow.document.write('</body></html>');
    
    printWindow.document.close();
    printWindow.focus();
    
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 250);
}

function confirmRetur(id, code) {
    $('#confirmReturCode').text(code);
    $('#completeConfirmBtn').attr('href', '<?= base_url('retur/confirm') ?>/' + id);
    $('#approve').modal('show');
}

function approveRetur(id, code) {
    $('#approveReturCode').text(code);
    $('#completeApproveBtn').attr('href', '<?= base_url('retur/approve') ?>/' + id);
    $('#approveReturModal').modal('show');
}

function deleteRetur(id, code) {
    $('#deleteReturCode').text(code);
    $('#confirmDeleteBtn').attr('href', '<?= route_to('retur.delete', 0) ?>/' + id);
    $('#deleteReturModal').modal('show');
}

function editRetur(id) {
    $.ajax({
        url: '<?= base_url('retur/getReturDetails') ?>',
        method: 'GET',
        data: { retur_id: id },
        success: function(response) {
            if (response.success) {
                const data = response.data;
                
                $('#edit_date').val(data.date);
                $('#edit_retur_type').val(data.retur_type).trigger('change');
                $('#edit_notes').val(data.notes);
                
                if (data.retur_type === 'transaction') {
                    $('#edit_transaction_id').val(data.transaction_id);
                    $('#edit_transaction_id').selectpicker('refresh');
                } else {
                    $('#edit_delivery_product_id').val(data.delivery_product_id);
                    $('#edit_delivery_product_id').selectpicker('refresh');
                }
                
                $('#editReturItemsBody').empty();
                data.details.forEach((item, index) => {
                    const row = `
                        <tr>
                            <td>
                                ${data.retur_type === 'transaction' ? 
                                    `${item.material_code} - ${item.material_name}` : 
                                    `${item.product_code} - ${item.product_name}`}
                                <input type="hidden" name="edit_item_id_${index}" value="${data.retur_type === 'transaction' ? item.material_id : item.product_id}">
                            </td>
                            <td>
                                <input type="number" class="form-control edit-retur-qty" name="edit_qty_${index}" value="${item.qty}" step="1" min="0" required>
                            </td>
                            <td>
                                <input type="text" class="form-control" name="edit_reason_${index}" value="${item.reason || ''}" placeholder="Reason">
                            </td>
                        </tr>
                    `;
                    $('#editReturItemsBody').append(row);
                });
                
                $('#editReturForm').attr('action', '<?= base_url('retur/update') ?>/' + id);
                $('#editReturModal').modal('show');
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Failed to load retur details');
        }
    });
}

$('#editReturForm').on('submit', function(e) {
    const details = [];
    const type = $('#edit_retur_type').val();
    
    $('#editReturItemsBody tr').each(function(index) {
        const itemId = $(this).find(`[name="edit_item_id_${index}"]`).val();
        const qty = parseFloat($(this).find(`[name="edit_qty_${index}"]`).val());
        const reason = $(this).find(`[name="edit_reason_${index}"]`).val();
        
        if (itemId && qty > 0) {
            if (type === 'transaction') {
                details.push({
                    material_id: itemId,
                    qty: qty,
                    reason: reason
                });
            } else {
                details.push({
                    product_id: itemId,
                    qty: qty,
                    reason: reason
                });
            }
        }
    });
    
    if (details.length === 0) {
        e.preventDefault();
        alert('Please ensure at least one item has quantity > 0');
        return false;
    }
    
    $('#editReturDetailsInput').val(JSON.stringify(details));
});

</script>
<?= $this->endSection() ?>