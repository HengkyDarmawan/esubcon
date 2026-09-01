<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Transaction Details</h2>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.transaction_material') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to List
                </a>
                <?php if (user_permission('transaction_material.view')): ?>
                <!-- <a href="<?= route('transaction_material.edit', $transaction['id']) ?>" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-edit"></i> Edit
                </a> -->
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

    <div class="mt--1">
        <div class="card">
            <table class="table table-borderless">
                <tr>
                    <td width="4%"><strong>Code</strong></td>
                    <td>: <?= esc($transaction['code'] ?? 'Not specified') ?></td>
                </tr>
                <tr>
                    <td width="4%"><strong>Date</strong></td>
                    <td>: <?= esc($transaction['date'] ?? 'Not specified') ?></td>
                </tr>
                <tr>
                    <td width="4%"><strong>Vendor</strong></td>
                    <td>: <?= esc($transaction['vendor'] ?? 'Not specified') ?></td>
                </tr>
            </table>
        </div>
    </div>  


<?php
// globalStock is keyed by material identity (main_product_detail_id / material_id), so the same
// material shared across multiple FG BOMs depletes a single shared pool — not the array index.
$globalStock = [];
foreach ($transaction['details'] as $detail) {
    foreach ($detail['boms'] as $mat) {
        $key = $mat['main_product_detail_id'] ?? $mat['material_id'] ?? null;
        if ($key === null) {
            continue;
        }
        $globalStock[$key] = $globalStock[$key] ?? (float) ($mat['materials_quantity'] ?? $mat['material_quantity_real'] ?? 0);
    }
}
// Subtract active stock_reservations from other transactions so Cut Qty persists across previews.
$reservedMap = $reservedMap ?? [];
foreach ($globalStock as $key => $val) {
    $reserved = (float) ($reservedMap[(int) $key] ?? 0);
    $globalStock[$key] = max(0.0, $val - $reserved);
}
?>

<form action="<?= base_url('transaction_material/create') ?>" method="post">
    <?= csrf_field() ?>
<input type="hidden" name="transaction_id" value="<?= $transaction['id'] ?>">
<?php foreach ($transaction['details'] as $index => $detail): ?>
    <div class="modal-header bg-primary text-white">
        <h5 class="modal-title mb-0" id="stockModalLabel<?= $index ?>">
            Stock Details - <?= esc($detail['product'] ? $detail['product']['code'].' - '.$detail['product']['name'] : '') ?><br>
            <div class="form-group p-0">
                <input type="checkbox" name="straight_cut[]" value="<?= esc((string) ($detail['product_id'] ?? 0)) ?>" id="check-<?= esc((string) ($detail['product_id'] ?? 0)) ?>">
                <label for="check-<?= esc((string) ($detail['product_id'] ?? 0)) ?>" class="ml-1 text-white">
                    Cut Qty?
                </label>
            </div>
        </h5>
    </div>
    
    <div class="modal-body">
        <div class="row">
            <?php  
                $main_shortage = ($detail['qty_available'] - $detail['qty']) * -1;
            ?>
            
            <div class="col-md-5">
                <div class="card shadow-sm">
                    <div class="card-header py-2">
                        <h6 class="mb-0">Product Stock Information</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm mb-0">
                            <tr>
                                <td>Available Stock:</td>
                                <td><strong><?= number_format($detail['qty_available'], 0).' '.($detail['product']['unit_name'] ?? '') ?></strong></td>
                            </tr>
                            <tr>
                                <td>Required Quantity:</td>
                                <td><strong><?= number_format($detail['qty'], 0).' '.($detail['product']['unit_name'] ?? '') ?></strong></td>
                            </tr>
                            <tr class="table-warning">
                                <td>Shortage:</td>
                                <td><strong><?= number_format($main_shortage > 0 ? $main_shortage : 0, 0).' '.($detail['product']['unit_name'] ?? '') ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            
            <div class="col-md-7">
                <div class="card shadow-sm">
                    <div class="card-header py-2">
                        <h6 class="mb-0">Material Requirements</h6>
                    </div>
                    <div class="card-body p-2">
                        <?php if ((float) ($detail['qty_available'] ?? 0) < (float) $detail['qty']): ?>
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
                                        <?php foreach ($detail['boms'] as $material): ?>
                                            <?php
                                                $materialKey = $material['main_product_detail_id'] ?? $material['material_id'] ?? null;
                                                // available_before is already in stock unit (e.g. kg, gram).
                                                $available_before = $materialKey !== null ? (float) ($globalStock[$materialKey] ?? 0) : 0.0;

                                                // Pick the BOM ↔ stock unit conversion ratio first, so all maths
                                                // happens in stock unit. uc_ratio2 / uc_ratio come from the
                                                // unit_conversions table joined on the material's stock unit.
                                                $ratio = 1;
                                                if (!empty($material['uc_ratio2'])) {
                                                    $ratio = (float) $material['uc_ratio2'];
                                                } elseif (!empty($material['uc_ratio'])) {
                                                    $ratio = (float) $material['uc_ratio'];
                                                }
                                                if ($ratio == 0) { $ratio = 1; }

                                                // needed_in_stock_unit = FG_shortage * BOM_ratio / unit_ratio.
                                                // Always reduced to stock unit so it can be compared directly
                                                // with available_before (also stock unit).
                                                $fgShortage = (float) $detail['qty']
                                                    - ((float) ($detail['qty_available'] ?? 0)
                                                    + (float) ($checkupFgMap[(int) ($detail['product_id'] ?? 0)] ?? 0.0));
                                                $needed_stock = ($fgShortage * (float) $material['material_quantity']) / $ratio;

                                                $shortage_stock = 0.0;
                                                $available_after = $available_before;

                                                if ($needed_stock > 0) {
                                                    if ($needed_stock <= $available_before) {
                                                        $available_after = $available_before - $needed_stock;
                                                    } else {
                                                        $shortage_stock = $needed_stock - $available_before;
                                                        $available_after = 0;
                                                    }
                                                }

                                                if ($materialKey !== null) {
                                                    $globalStock[$materialKey] = $available_after;
                                                }
                                            ?>
                                            <tr>
                                                <td><?= esc($material['material_name']) ?></td>
                                                <td class="text-center"><?= number_format($needed_stock, 2).' '.$material['unit_name'] ?></td>
                                                <td class="text-center"><?= number_format($available_before, 2).' '.$material['unit_name'] ?></td>
                                                <td class="text-center">
                                                    <?php if ($shortage_stock > 0): ?>
                                                        <strong class="text-danger"><?= number_format($shortage_stock, 2).' '.$material['unit_name'] ?></strong>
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
    </div>
<?php endforeach ?>
    
    <div class="modal-footer mb-3">
        <button type="submit" class="btn btn-secondary">
            Create Transaction Material
        </button>
    </div>
</form>
            

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
    <style>
        .modal-xl{
            max-width:1140px
        }
        .modal-body{
            padding-bottom: 0 !important;
        }
    </style>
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
    // var statusTexts = {
    //     'check_stock': 'Check Stock',
    //     'pending': 'Pending',
    //     'delivery_item_to_subcon': 'Delivery Item to Subcon',
    //     'item_accepted_subcon': 'Item Accepted by Subcon',
    //     'process_production': 'Process Production',
    //     'delivery': 'Ready for Delivery',
    //     'accept_delivery': 'Accept Delivery',
    //     'completed': 'Completed',
    //     'rejected': 'Rejected'
    // };
    
    // var statusText = statusTexts[status] || status.charAt(0).toUpperCase() + status.slice(1);
    
    if (confirm('Are you sure you want to update the status to ' + status + '?')) {
        $('#updateStatusForm').attr('action', '<?= route_to('transaction_material.updateStatus', 0) ?>'.replace('0', id));
        $('#statusInput').val(status);
        $('#updateStatusForm').submit();
    }
}
</script>
<?= $this->endSection() ?>