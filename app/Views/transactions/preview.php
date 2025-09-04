<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Preview Import Data</h2>
                <h5 class="text-white op-7 mb-2">Review and save imported purchase order data</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('transactions.cancelImport') ?>" class="btn btn-secondary btn-border btn-round mr-2">
                    <i class="fa fa-times"></i> Cancel Import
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

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Purchase Order Information</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>PO Number:</strong></td>
                                    <td><?= esc($data['header']['po_number'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>PO Date:</strong></td>
                                    <td><?= esc($data['header']['po_date'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>PR Number:</strong></td>
                                    <td><?= esc($data['header']['pr_number'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor:</strong></td>
                                    <td><?= esc($data['header']['buyer_name'] ?? 'Not specified') ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Delivery Address:</strong></td>
                                    <td><?= esc($data['header']['delivery_address'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Payment Terms:</strong></td>
                                    <td><?= esc($data['header']['payment_terms'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Currency:</strong></td>
                                    <td><?= esc($data['header']['currency'] ?? 'IDR') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tax Percentage:</strong></td>
                                    <td><?= esc($data['header']['tax_percentage'] ?? '11.00') ?>%</td>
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
                        <span class="badge badge-info"><?= count($data['details']) ?> items</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="previewTable" class="display table table-striped table-hover">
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
                                <?php $totalAmount = 0; ?>
                                <?php foreach ($data['details'] as $index => $detail): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><strong><?= esc($detail['product_code']) ?></strong></td>
                                    <td><?= esc($detail['product_name']) ?></td>
                                    <td><?= esc($detail['unit']) ?></td>
                                    <td class="text-right"><?= number_format($detail['quantity'], 0) ?></td>
                                    <td><?= esc($detail['delivery_schedule']) ?></td>
                                    <td class="text-right"><?= number_format($detail['price'], 0) ?></td>
                                    <td class="text-right"><strong><?= number_format($detail['total'], 0) ?></strong></td>
                                </tr>
                                <?php $totalAmount += $detail['total']; ?>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-info">
                                    <th colspan="7" class="text-right">Subtotal:</th>
                                    <th class="text-right"><?= number_format($data['header']['subtotal'] ?? $totalAmount, 0) ?></th>
                                </tr>
                                <tr class="table-info">
                                    <th colspan="7" class="text-right">Tax (<?= $data['header']['tax_percentage'] ?? 11 ?>%):</th>
                                    <th class="text-right"><?= number_format($data['header']['tax_amount'] ?? ($totalAmount * 0.11), 0) ?></th>
                                </tr>
                                <tr class="table-success">
                                    <th colspan="7" class="text-right">Grand Total:</th>
                                    <th class="text-right"><?= number_format($data['header']['total_amount'] ?? ($totalAmount * 1.11), 0) ?></th>
                                </tr>
                            </tfoot>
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
                    <form action="<?= route_to('transactions.save') ?>" method="post" class="d-inline">
                        <input type="hidden" name="action" value="save_draft">
                        <button type="submit" class="btn btn-warning btn-lg mr-3">
                            <i class="fa fa-save"></i> Save as Draft
                        </button>
                    </form>
                    
                    <form action="<?= route_to('transactions.save') ?>" method="post" class="d-inline">
                        <input type="hidden" name="action" value="save_final">
                        <button type="submit" class="btn btn-success btn-lg mr-3">
                            <i class="fa fa-check"></i> Save Purchase Order
                        </button>
                    </form>
                    
                    <a href="<?= route_to('transactions.cancelImport') ?>" class="btn btn-secondary btn-lg">
                        <i class="fa fa-times"></i> Cancel
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#previewTable').DataTable({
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

    $('form').on('submit', function(e) {
        var action = $(this).find('input[name="action"]').val();
        var message = action === 'save_draft' 
            ? 'Are you sure you want to save this as draft?' 
            : 'Are you sure you want to save this Purchase Order?';
        
        if (!confirm(message)) {
            e.preventDefault();
        }
    });
});
</script>
<?= $this->endSection() ?>