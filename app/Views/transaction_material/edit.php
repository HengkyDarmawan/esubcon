<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Edit Purchase Order</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($transaction['po_number']) ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('transaction_material.view', $transaction['id']) ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to View
                </a>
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

    <form action="<?= route('transaction_material.update', $transaction['id']) ?>" method="post">
        <?= csrf_field() ?>
        <div class="row mt--2">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center justify-content-between">
                            <h4 class="card-title">Edit Purchase Order Information</h4>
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
                                
                                <div class="form-group">
                                    <label for="po_number">PO Number</label>
                                    <input type="text" class="form-control" id="po_number" value="<?= esc($transaction['po_number']) ?>" readonly>
                                    <small class="form-text text-muted">PO Number cannot be changed</small>
                                </div>

                                <div class="form-group">
                                    <label for="po_date">PO Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="po_date" name="po_date" 
                                           value="<?= esc($transaction['po_date']) ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="pr_number">PR Number</label>
                                    <input type="text" class="form-control" id="pr_number" value="<?= esc($transaction['pr_number']) ?>" readonly>
                                    <small class="form-text text-muted">PR Number cannot be changed</small>
                                </div>

                                <div class="form-group">
                                    <label for="delivery_date">Delivery Date</label>
                                    <input type="date" class="form-control" id="delivery_date" name="delivery_date" 
                                           value="<?= esc($transaction['delivery_date']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h5 class="mb-3">Vendor & Delivery Information</h5>
                                
                                <div class="form-group">
                                    <label for="buyer_name">Vendor Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="buyer_name" name="buyer_name" 
                                           value="<?= esc($transaction['buyer_name']) ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="buyer_detail">Vendor Detail</label>
                                    <textarea class="form-control" id="buyer_detail" name="buyer_detail" rows="3"><?= esc($transaction['buyer_detail']) ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="delivery_address">Delivery Address</label>
                                    <textarea class="form-control" id="delivery_address" name="delivery_address" rows="3"><?= esc($transaction['delivery_address']) ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="payment_terms">Payment Terms</label>
                                    <input type="text" class="form-control" id="payment_terms" name="payment_terms" 
                                           value="<?= esc($transaction['payment_terms']) ?>" placeholder="e.g., 30 days">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="notes">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Additional notes or special instructions"><?= esc($transaction['notes']) ?></textarea>
                                </div>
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
                            <h4 class="card-title">Purchase Order Items</h4>
                            <span class="badge badge-info"><?= count($details ?? []) ?> items</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <strong>Note:</strong> Item details cannot be modified here. To change items, you need to import a new Excel file or contact administrator.
                        </div>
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
                                    if (!empty($details)): 
                                    ?>
                                        <?php foreach ($details as $index => $detail): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><strong><?= esc($detail['product_code']) ?></strong></td>
                                            <td><?= esc($detail['product_name']) ?></td>
                                            <td><?= esc($detail['unit_name']) ?></td>
                                            <td class="text-right"><?= number_format($detail['quantity'], 0) ?></td>
                                            <td><?= $detail['delivery_schedule'] ? date('d/m/Y', strtotime($detail['delivery_schedule'])) : 'Not specified' ?></td>
                                            <td class="text-right"><?= number_format($detail['product_price'] ?? 0, 0) ?></td>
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
                                <?php if (!empty($details)): ?>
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

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body text-center">
                        <button type="submit" class="btn btn-success btn-lg mr-3">
                            <i class="fa fa-save"></i> Update Purchase Order
                        </button>
                        <a href="<?= route_to('transaction_material.view', $transaction['id']) ?>" class="btn btn-secondary btn-lg">
                            <i class="fa fa-times"></i> Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('form').on('submit', function(e) {
        var isValid = true;
        
        $('input[required], select[required], textarea[required]').each(function() {
            if ($(this).val().trim() === '') {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields.');
        } else {
            if (!confirm('Are you sure you want to update this Purchase Order?')) {
                e.preventDefault();
            }
        }
    });
    
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
    });

    $('textarea').each(function() {
        this.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    });
});
</script>
<?= $this->endSection() ?>