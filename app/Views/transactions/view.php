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
                            <?php else: ?>
                                <span class="badge badge-secondary badge-lg"><?= ucfirst($transaction['status']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3">Basic Information</h5>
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
                                    <td><strong>Currency:</strong></td>
                                    <td><?= esc($transaction['currency'] ?? 'IDR') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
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
                                </tr>
                                <tr>
                                    <td><strong>Created:</strong></td>
                                    <td><?= date('d/m/Y H:i', strtotime($transaction['created_at'])) ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5 class="mb-3">Vendor & Delivery Information</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td width="35%"><strong>Vendor:</strong></td>
                                    <td><?= esc($transaction['buyer_name']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor Detail:</strong></td>
                                    <td><?= nl2br(esc($transaction['buyer_detail'] ?? 'Not specified')) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Delivery Address:</strong></td>
                                    <td><?= nl2br(esc($transaction['delivery_address'] ?? 'Not specified')) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Delivery Date:</strong></td>
                                    <td><?= $transaction['delivery_date'] ? date('d/m/Y', strtotime($transaction['delivery_date'])) : 'Not specified' ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Payment Terms:</strong></td>
                                    <td><?= esc($transaction['payment_terms'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tax Percentage:</strong></td>
                                    <td><?= number_format($transaction['tax_percentage'] ?? 11, 0) ?>%</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <?php if (!empty($transaction['notes'])): ?>
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <h5 class="mb-3">Notes</h5>
                            <div class="alert alert-info">
                                <?= nl2br(esc($transaction['notes'])) ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Purchase Order Items</h4>
                        <span class="badge badge-info"><?= count($transaction['details'] ?? []) ?> items</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="15%">Product Code</th>
                                    <th>Product Name</th>
                                    <th width="10%">Unit</th>
                                    <th width="10%" class="text-right">Quantity</th>
                                    <th width="12%">Delivery Schedule</th>
                                    <th width="12%" class="text-right">Unit Price</th>
                                    <th width="15%" class="text-right">Total Price</th>
                                    <th width="8%">Status</th>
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
                                        <td>
                                            <?php if ($detail['status'] === 'pending'): ?>
                                                <span class="badge badge-info">Pending</span>
                                            <?php elseif ($detail['status'] === 'delivered'): ?>
                                                <span class="badge badge-success">Delivered</span>
                                            <?php elseif ($detail['status'] === 'cancelled'): ?>
                                                <span class="badge badge-danger">Cancelled</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary"><?= ucfirst($detail['status']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php $subtotal += ($detail['total_price'] ?? 0); ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center">No items found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($transaction['details'])): ?>
                            <tfoot>
                                <tr class="table-light">
                                    <th colspan="7" class="text-right">Subtotal:</th>
                                    <th class="text-right"><?= number_format($transaction['subtotal'] ?? $subtotal, 0) ?></th>
                                    <th></th>
                                </tr>
                                <tr class="table-light">
                                    <th colspan="7" class="text-right">Tax (<?= number_format($transaction['tax_percentage'] ?? 11, 0) ?>%):</th>
                                    <th class="text-right"><?= number_format($transaction['tax_amount'] ?? ($subtotal * 0.11), 0) ?></th>
                                    <th></th>
                                </tr>
                                <tr class="table-success">
                                    <th colspan="7" class="text-right">Grand Total:</th>
                                    <th class="text-right"><?= number_format($transaction['total_amount'] ?? ($subtotal * 1.11), 0) ?></th>
                                    <th></th>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (user_permission('transactions.view') && $transaction['status'] !== 'approved'): ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Actions</h4>
                </div>
                <div class="card-body text-center">
                    <?php if ($transaction['status'] == 'draft'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'check_stock')">
                            <i class="fa fa-check"></i> check_stock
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
                            <i class="fa fa-check"></i> check_stock
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'check_stock'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'delivery_item_to_subcon')">
                            <i class="fa fa-check"></i> delivery_item_to_subcon
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'delivery_item_to_subcon'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'item_accepted_subcon')">
                            <i class="fa fa-check"></i> item_accepted_subcon
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'item_accepted_subcon'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'process_production')">
                            <i class="fa fa-check"></i> process_production
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'process_production'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'delivery')">
                            <i class="fa fa-check"></i> delivery
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'delivery'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'accept_delivery')">
                            <i class="fa fa-check"></i> accept_delivery
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] == 'accept_delivery'): ?>
                        <button type="button" class="btn btn-success btn-lg mr-3" onclick="updateStatus(<?= $transaction['id'] ?>, 'completed')">
                            <i class="fa fa-check"></i> completed
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($transaction['status'] !== 'rejected'): ?>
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
function updateStatus(id, status) {
    var statusText = status.charAt(0).toUpperCase() + status.slice(1);
    
    if (confirm('Are you sure you want to update the status to ' + statusText + '?')) {
        $('#updateStatusForm').attr('action', '<?= route_to('transactions.updateStatus', 0) ?>'.replace('0', id));
        $('#statusInput').val(status);
        $('#updateStatusForm').submit();
    }
}
</script>
<?= $this->endSection() ?>