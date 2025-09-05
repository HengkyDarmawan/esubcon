<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Purchase Order Details</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($transaction['po_number']) ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.transactions') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to List
                </a>
                <?php if (user_permission('transactions.view')): ?>
                <a href="<?= route('transactions.edit', $transaction['id']) ?>" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-edit"></i> Edit
                </a>
                <?php endif; ?>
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


    <?php if (!empty($materialOrders) && $transaction['status'] !== 'draft'): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <h5><i class="fa fa-info-circle"></i> Material Orders Created</h5>
            <p><strong><?= count($materialOrders) ?> material order(s) have been created for this purchase order.</strong></p>
            <p class="mb-0">Material orders are automatically created when there is insufficient material stock to fulfill the production requirements.</p>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Purchase Order Information</h4>
                        <div>
                            <?php if ($transaction['status'] === 'draft'): ?>
                                <span class="badge badge-warning badge-lg">Draft</span>
                            <?php elseif ($transaction['status'] === 'pending'): ?>
                                <span class="badge badge-info badge-lg">Pending</span>
                            <?php elseif ($transaction['status'] === 'approved'): ?>
                                <span class="badge badge-success badge-lg">Approved</span>
                            <?php elseif ($transaction['status'] === 'rejected'): ?>
                                <span class="badge badge-danger badge-lg">Rejected</span>
                            <?php elseif ($transaction['status'] === 'check_stock'): ?>
                                <span class="badge badge-primary badge-lg">Check Stock</span>
                            <?php elseif ($transaction['status'] === 'delivery_item_to_subcon'): ?>
                                <span class="badge badge-warning badge-lg">Delivery to Subcon</span>
                            <?php elseif ($transaction['status'] === 'item_accepted_subcon'): ?>
                                <span class="badge badge-info badge-lg">Accepted by Subcon</span>
                            <?php elseif ($transaction['status'] === 'process_production'): ?>
                                <span class="badge badge-primary badge-lg">Process Production</span>
                            <?php elseif ($transaction['status'] === 'delivery'): ?>
                                <span class="badge badge-warning badge-lg">Delivery</span>
                            <?php elseif ($transaction['status'] === 'accept_delivery'): ?>
                                <span class="badge badge-info badge-lg">Accept Delivery</span>
                            <?php elseif ($transaction['status'] === 'completed'): ?>
                                <span class="badge badge-success badge-lg">Completed</span>
                            <?php else: ?>
                                <span class="badge badge-secondary badge-lg"><?= ucfirst(str_replace('_', ' ', $transaction['status'])) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="35%"><strong>PO Number:</strong></td>
                                    <td><?= esc($transaction['po_number']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>PO Date:</strong></td>
                                    <td><?= date('d/m/Y', strtotime($transaction['po_date'])) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>PR Number:</strong></td>
                                    <td><?= esc($transaction['pr_number']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor:</strong></td>
                                    <td><?= esc($transaction['buyer_name']) ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="35%"><strong>Delivery Address:</strong></td>
                                    <td><?= nl2br(esc($transaction['delivery_address'] ?? 'Not specified')) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Payment Terms:</strong></td>
                                    <td><?= esc($transaction['payment_terms'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Currency:</strong></td>
                                    <td><?= esc($transaction['currency'] ?? 'IDR') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tax Percentage:</strong></td>
                                    <td><?= number_format($transaction['tax_percentage'] ?? 11, 0) ?>%</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Purchase Order Details</h4>
                        <div>
                            <span class="badge badge-info"><?= count($transaction['details'] ?? []) ?> items</span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="detailsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Product Code</th>
                                    <th>Product Name</th>
                                    <th>Unit</th>
                                    <th class="text-right">Quantity</th>
                                    <th>Delivery Schedule</th>
                                    <th class="text-right">Unit Price</th>
                                    <th class="text-right">Total Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $subtotal = 0;
                                if (!empty($transaction['details'])): 
                                ?>
                                    <?php foreach ($transaction['details'] as $index => $detail): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><strong><?= esc($detail['product_code']) ?></strong></td>
                                        <td><?= esc($detail['product_name']) ?></td>
                                        <td><?= esc($detail['unit_name']) ?></td>
                                        <td class="text-right"><?= number_format($detail['quantity'], 0) ?></td>
                                        <td><?= $detail['delivery_schedule'] ? date('d/m/Y', strtotime($detail['delivery_schedule'])) : 'Not specified' ?></td>
                                        <td class="text-right"><?= number_format($detail['unit_price'] ?? 0, 0) ?></td>
                                        <td class="text-right"><strong><?= number_format($detail['total_price'] ?? 0, 0) ?></strong></td>
                                    </tr>
                                    <?php $subtotal += ($detail['total_price'] ?? 0); ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No items found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($transaction['details'])): ?>
                            <tfoot>
                                <tr class="table-info">
                                    <th colspan="7" class="text-right">Subtotal:</th>
                                    <th class="text-right"><?= number_format($transaction['subtotal'] ?? $subtotal, 0) ?></th>
                                </tr>
                                <tr class="table-info">
                                    <th colspan="7" class="text-right">Tax (<?= number_format($transaction['tax_percentage'] ?? 11, 0) ?>%):</th>
                                    <th class="text-right"><?= number_format($transaction['tax_amount'] ?? ($subtotal * 0.11), 0) ?></th>
                                </tr>
                                <tr class="table-success">
                                    <th colspan="7" class="text-right">Grand Total:</th>
                                    <th class="text-right"><?= number_format($transaction['total_amount'] ?? ($subtotal * 1.11), 0) ?></th>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <?php if (!empty($materialOrders) && $transaction['status'] !== 'draft'): ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Related Material Orders</h4>
                        <div>
                            <span class="badge badge-info"><?= count($materialOrders) ?> orders</span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="15%">Order Number</th>
                                    <th>Supplier</th>
                                    <th width="12%">Order Date</th>
                                    <th width="12%">Expected Delivery</th>
                                    <th width="12%" class="text-right">Total Amount</th>
                                    <th width="10%">Status</th>
                                    <th width="8%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($materialOrders as $index => $materialOrder): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><strong><?= esc($materialOrder['order_number']) ?></strong></td>
                                    <td><?= esc($materialOrder['supplier_name'] ?? 'Not assigned') ?></td>
                                    <td><?= date('d/m/Y', strtotime($materialOrder['order_date'])) ?></td>
                                    <td><?= $materialOrder['expected_delivery'] ? date('d/m/Y', strtotime($materialOrder['expected_delivery'])) : 'Not specified' ?></td>
                                    <td class="text-right"><?= number_format($materialOrder['total_amount'] ?? 0, 0) ?></td>
                                    <td>
                                        <?php if ($materialOrder['status'] === 'pending'): ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php elseif ($materialOrder['status'] === 'ordered'): ?>
                                            <span class="badge badge-info">Ordered</span>
                                        <?php elseif ($materialOrder['status'] === 'delivered'): ?>
                                            <span class="badge badge-success">Delivered</span>
                                        <?php elseif ($materialOrder['status'] === 'cancelled'): ?>
                                            <span class="badge badge-danger">Cancelled</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><?= ucfirst($materialOrder['status']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <!-- <a href="<?= route('dashboard.material_orders.view', $materialOrder['id']) ?>" 
                                           class="btn btn-sm btn-primary" title="View Details">
                                            <i class="fa fa-eye"></i>
                                        </a> -->
                                        <a href="#" 
                                           class="btn btn-sm btn-primary" title="View Details">
                                            <i class="fa fa-eye"></i>
                                        </a>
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
    <?php endif; ?>


    <?php if (user_permission('transactions.view') && $transaction['status'] !== 'draft' && empty($materialOrders)): ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Material Management</h4>
                </div>
                <div class="card-body text-center">
                    <p class="text-muted mb-3">No material orders found for this purchase order. You can create a material order manually if needed.</p>
                    <form action="<?= route('dashboard.transactions.createMaterialOrder', $transaction['id']) ?>" method="post" class="d-inline">
                        <button type="submit" class="btn btn-info btn-lg" onclick="return confirm('Create material order for this purchase order?')">
                            <i class="fa fa-plus"></i> Create Material Order
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>


    <?php if (user_permission('transactions.view') && !in_array($transaction['status'], ['completed', 'cancelled', 'rejected'])): ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Actions</h4>
                </div>
                <div class="card-body text-center">
                    <?php if ($transaction['status'] == 'draft'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'check_stock')">
                            <i class="fa fa-check"></i> Check Stock
                        </button>
                        <button type="button" class="btn btn-info btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'pending')">
                            <i class="fa fa-clock"></i> Set as Pending
                        </button>
                        <button type="button" class="btn btn-danger btn-lg" onclick="updateStatus(<?= $transaction['id'] ?>, 'rejected')">
                            <i class="fa fa-times"></i> Reject
                        </button>
                    <?php endif; ?>

                    <?php if ($transaction['status'] == 'pending'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'check_stock')">
                            <i class="fa fa-check"></i> Check Stock
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'check_stock'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'delivery_item_to_subcon')">
                            <i class="fa fa-truck"></i> Delivery Item to Subcon
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'delivery_item_to_subcon'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'item_accepted_subcon')">
                            <i class="fa fa-check-circle"></i> Item Accepted by Subcon
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'item_accepted_subcon'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'process_production')">
                            <i class="fa fa-cogs"></i> Process Production
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'process_production'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'delivery')">
                            <i class="fa fa-shipping-fast"></i> Ready for Delivery
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'delivery'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'accept_delivery')">
                            <i class="fa fa-hand-receiving"></i> Accept Delivery
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'accept_delivery'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'completed')">
                            <i class="fa fa-check-double"></i> Mark as Completed
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<form id="updateStatusForm" method="post" style="display: none;">
    <input type="hidden" id="statusInput" name="status">
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('#detailsTable').DataTable({
        order: [],
        columnDefs: [
            {
                targets: 0,
                orderable: false
            }
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]]
    });
});

function updateStatus(id, status) {
    var statusTexts = {
        'check_stock': 'Check Stock',
        'pending': 'Pending',
        'delivery_item_to_subcon': 'Delivery Item to Subcon',
        'item_accepted_subcon': 'Item Accepted by Subcon',
        'process_production': 'Process Production',
        'delivery': 'Ready for Delivery',
        'accept_delivery': 'Accept Delivery',
        'completed': 'Completed',
        'rejected': 'Rejected'
    };
    
    var statusText = statusTexts[status] || status.charAt(0).toUpperCase() + status.slice(1);
    
    if (confirm('Are you sure you want to update the status to ' + statusText + '?')) {
        $('#updateStatusForm').attr('action', '<?= route_to('transactions.updateStatus', 0) ?>'.replace('0', id));
        $('#statusInput').val(status);
        $('#updateStatusForm').submit();
    }
}
</script>
<?= $this->endSection() ?>