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

    
    <?php 
    $needMaterialOrder = false;
    $lowStockItems = [];
    foreach ($data['details'] as $detail) {
        if ($detail['stock']['minus']['quantity'] > 0) {
            $lowStockItems[] = $detail;
            if (!empty($detail['stock']['minus']['materials'])) {
                foreach ($detail['stock']['minus']['materials'] as $material) {
                    if ($material['minus'] > 0) {
                        $needMaterialOrder = true;
                        break;
                    }
                }
            }
        }
    }
    ?>

    <?php if (!empty($lowStockItems)): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <h5><i class="fa fa-exclamation-triangle"></i> Stock Alert!</h5>
            <p><strong><?= count($lowStockItems) ?> product(s) have insufficient stock.</strong></p>
            <?php if ($needMaterialOrder): ?>
                <p class="mb-0"><i class="fa fa-info-circle"></i> Material order will be created automatically to cover the shortage.</p>
            <?php endif; ?>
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
                        <div>
                            <span class="badge badge-info"><?= count($data['details']) ?> items</span>
                            <?php if (!empty($lowStockItems)): ?>
                                <span class="badge badge-warning ml-2"><?= count($lowStockItems) ?> low stock</span>
                            <?php endif; ?>
                        </div>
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
                                    <th class="text-center">Stock Status</th>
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
                                    <td>
                                        <?= esc($detail['product_name']) ?>
                                        <?php if ($detail['stock']['minus']['quantity'] > 0): ?>
                                            <button type="button" class="btn btn-sm btn-warning ml-2" 
                                                    data-toggle="modal" 
                                                    data-target="#stockModal<?= $index ?>"
                                                    title="View Stock Details">
                                                <i class="fa fa-exclamation-triangle"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($detail['unit']) ?></td>
                                    <td class="text-right"><?= number_format($detail['quantity'], 0) ?></td>
                                    <td class="text-center">
                                        <?php if ($detail['stock']['minus']['quantity'] > 0): ?>
                                            <span class="badge badge-warning">
                                                <?= number_format($detail['stock']['available'], 0) ?> / <?= number_format($detail['stock']['required'], 0) ?>
                                            </span>
                                            <br>
                                            <small class="text-danger">Short: <?= number_format($detail['stock']['minus']['quantity'], 0) ?></small>
                                        <?php else: ?>
                                            <span class="badge badge-success">
                                                <?= number_format($detail['stock']['available'], 0) ?> / <?= number_format($detail['stock']['required'], 0) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($detail['delivery_schedule']) ?></td>
                                    <td class="text-right"><?= number_format($detail['price'], 0) ?></td>
                                    <td class="text-right"><strong><?= number_format($detail['total'], 0) ?></strong></td>
                                </tr>
                                <?php $totalAmount += $detail['total']; ?>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-info">
                                    <th colspan="8" class="text-right">Subtotal:</th>
                                    <th class="text-right"><?= number_format($data['header']['subtotal'] ?? $totalAmount, 0) ?></th>
                                </tr>
                                <tr class="table-info">
                                    <th colspan="8" class="text-right">Tax (<?= $data['header']['tax_percentage'] ?? 11 ?>%):</th>
                                    <th class="text-right"><?= number_format($data['header']['tax_amount'] ?? ($totalAmount * 0.11), 0) ?></th>
                                </tr>
                                <tr class="table-success">
                                    <th colspan="8" class="text-right">Grand Total:</th>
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
                            <?php if ($needMaterialOrder): ?>
                                <br><small>(+ Create Material Order)</small>
                            <?php endif; ?>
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


<?php foreach ($data['details'] as $index => $detail): ?>
    <?php if ($detail['stock']['minus']['quantity'] > 0): ?>
        <div class="modal fade" id="stockModal<?= $index ?>" tabindex="-1" role="dialog" aria-labelledby="stockModalLabel<?= $index ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title mb-0" id="stockModalLabel<?= $index ?>">
                            Stock Details - <?= esc($detail['product_name']) ?>
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="row">
                            
                            
                            <div class="col-md-6 mb-3">
                                <div class="card shadow-sm">
                                    <div class="card-header py-2">
                                        <h6 class="mb-0">Product Stock Information</h6>
                                    </div>
                                    <div class="card-body p-2">
                                        <table class="table table-sm mb-0">
                                            <tr>
                                                <td>Available Stock:</td>
                                                <td><strong><?= number_format($detail['stock']['available'], 0) ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td>Required Quantity:</td>
                                                <td><strong><?= number_format($detail['stock']['required'], 0) ?></strong></td>
                                            </tr>
                                            <tr class="table-warning">
                                                <td>Shortage:</td>
                                                <td><strong><?= number_format($detail['stock']['minus']['quantity'], 0) ?></strong></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            
                            <div class="col-md-6 mb-3">
                                <div class="card shadow-sm">
                                    <div class="card-header py-2">
                                        <h6 class="mb-0">Material Requirements</h6>
                                    </div>
                                    <div class="card-body p-2">
                                        <?php if (!empty($detail['stock']['minus']['materials'])): ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm table-bordered mb-0">
                                                    <thead class="thead-light">
                                                        <tr>
                                                            <th>Material</th>
                                                            <th class="text-center">Needed</th>
                                                            <th class="text-center">Available</th>
                                                            <th class="text-center">Shortage</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($detail['stock']['minus']['materials'] as $material): ?>
                                                            <tr class="<?= $material['minus'] > 0 ? 'table-danger' : '' ?>">
                                                                <td><?= esc($material['material_name']) ?></td>
                                                                <td class="text-center"><?= number_format($material['needs'], 2) ?></td>
                                                                <td class="text-center"><?= number_format($material['available'], 2) ?></td>
                                                                <td class="text-center">
                                                                    <?php if ($material['minus'] > 0): ?>
                                                                        <strong class="text-danger"><?= number_format($material['minus'], 2) ?></strong>
                                                                    <?php else: ?>
                                                                        <span class="text-success">-</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php else: ?>
                                            <p class="text-muted mb-0">No BOM materials defined for this product.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        
                        <?php if (!empty($detail['stock']['minus']['materials'])): ?>
                            <?php 
                            $hasMaterialShortage = false;
                            foreach ($detail['stock']['minus']['materials'] as $material) {
                                if ($material['minus'] > 0) {
                                    $hasMaterialShortage = true;
                                    break;
                                }
                            }
                            ?>
                            <?php if ($hasMaterialShortage): ?>
                                <div class="alert alert-info mt-3">
                                    <i class="fa fa-info-circle"></i> 
                                    <strong>Auto Action:</strong> Material order will be created automatically to cover the material shortage when you save this purchase order.
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fa fa-times"></i> Close
                        </button>
                    </div>
                    
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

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
        
        <?php if ($needMaterialOrder): ?>
        if (action === 'save_final') {
            message += '\n\nNote: Material order will be created automatically due to material shortage.';
        }
        <?php endif; ?>
        
        if (!confirm(message)) {
            e.preventDefault();
        }
    });
});
</script>
<?= $this->endSection() ?>