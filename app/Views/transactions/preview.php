<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Preview Import Data</h2>
                <h5 class="text-white op-7 mb-2">Review and save imported Schedule data</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('transactions.cancelImport') ?>" class="btn btn-warning btn-border btn-round mr-2">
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
    // $needMaterialOrder = false;
    // $lowStockItems = [];
    // foreach ($data['details'] as $detail) {
    //     if ($detail['stock']['minus']['quantity'] > 0) {
    //         $lowStockItems[] = $detail;
    //         if (!empty($detail['stock']['minus']['materials'])) {
    //             foreach ($detail['stock']['minus']['materials'] as $material) {
    //                 if ($material['minus'] > 0) {
    //                     $needMaterialOrder = true;
    //                     break;
    //                 }
    //             }
    //         }
    //     }
    // }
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
                        <h4 class="card-title">Schedule Information</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Code:</strong></td>
                                    <td><?= esc($data['header']['code'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?= esc($data['header']['date'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor:</strong></td>
                                    <td><?= esc($data['header']['vendor'] ?? 'Not specified') ?></td>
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
                        <h4 class="card-title">Schedule Details</h4>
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
                                    <th>Description</th>
                                    <th>Qty</th>
                                    <th>1</th>
                                    <th>2</th>
                                    <th>3</th>
                                    <th>4</th>
                                    <th>5</th>
                                    <th>6</th>
                                    <th>7</th>
                                    <th>8</th>
                                    <th>9</th>
                                    <th>10</th>
                                    <th>11</th>
                                    <th>12</th>
                                    <th>13</th>
                                    <th>14</th>
                                    <th>15</th>
                                    <th>16</th>
                                    <th>17</th>
                                    <th>18</th>
                                    <th>19</th>
                                    <th>20</th>
                                    <th>21</th>
                                    <th>22</th>
                                    <th>23</th>
                                    <th>24</th>
                                    <th>25</th>
                                    <th>26</th>
                                    <th>27</th>
                                    <th>28</th>
                                    <th>29</th>
                                    <th>30</th>
                                    <th>31</th>
                                    <th>Total</th>
                                    <th>Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $save = true ?>
                                <?php foreach ($data['details'] as $index => $detail): ?>
                                <?php 
                                    if($detail['product_name'] == null)
                                        $save = false;
                                ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><strong><?= esc($detail['product_code']) ?></strong></td>
                                    <td>
                                        <?php if ($detail['product_name'] == null): ?>
                                            <span class="badge badge-danger">Product doesn't exist</span>
                                        <?php else: ?>
                                            <strong><?= esc($detail['product_name']) ?></strong>
                                        <?php endif ?>
                                    </td>
                                    <td><strong><?= esc($detail['description']) ?></strong></td>
                                    <td align="center">
                                        <strong><?= number_format($detail['qty'], 0) ?></strong>
                                        <?php if ($detail['product_name'] != null): ?>
                                            <button type="button" class="btn btn-sm btn-warning ml-2" 
                                                    data-toggle="modal" 
                                                    data-target="#stockModal<?= $index ?>"
                                                    title="View Stock Details">
                                                <i class="fa fa-exclamation-triangle"></i>
                                            </button>
                                        <?php endif ?>
                                    </td>
                                    <td><?= number_format(explode('--',$detail['detail'])[0], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[1], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[2], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[3], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[4], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[5], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[6], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[7], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[8], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[9], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[10], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[11], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[12], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[13], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[14], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[15], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[16], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[17], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[18], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[19], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[20], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[21], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[22], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[23], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[24], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[25], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[26], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[27], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[28], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[29], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[30], 0) ?></td>
                                    <td><strong><?= number_format($detail['total'], 0) ?></strong></td>
                                    <td><strong><?= number_format($detail['balance'], 0) ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <?php if ($save == true): ?>
                    <div class="card-body text-center">
                        <a href="<?= route_to('transactions.cancelImport') ?>" class="btn btn-secondary btn-lg mr-3">
                            <i class="fa fa-times"></i> Cancel
                        </a>
                        <form action="<?= route_to('transactions.save') ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="save_draft">
                            <button type="submit" class="btn btn-info btn-lg"
                                    onclick="return confirm('Simpan transaksi ini? Pastikan semua data sudah benar.')">
                                <i class="fa fa-save"></i> Save
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="card-body text-center">
                        <div class="alert alert-danger text-danger font-weight-bold h3">
                            There is a missing product
                        </div>
                        <a href="<?= route_to('transactions.cancelImport') ?>" class="btn btn-secondary btn-lg mr-3">
                            <i class="fa fa-times"></i> Cancel
                        </a>
                        <a href="<?= route_to('dashboard.products') ?>" class="btn btn-danger btn-lg mr-3">
                            <i class="fa fa-arrow-left"></i> Go to menu Product
                        </a>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>

<?php
// globalStock keyed by material identity (main_product_detail_id / material_id),
// so shared materials deplete from a single pool.
$globalStock = [];
foreach ($data['details'] as $detail) {
    foreach ($detail['boms'] as $mat) {
        $key = $mat['main_product_detail_id'] ?? $mat['material_id'] ?? null;
        if ($key === null) {
            continue;
        }
        $globalStock[$key] = $globalStock[$key] ?? (float) ($mat['material_quantity_real'] ?? 0);
    }
}
?>


<?php foreach ($data['details'] as $index => $detail): ?>
    <div class="modal fade" id="stockModal<?= $index ?>" tabindex="-1" role="dialog" aria-labelledby="stockModalLabel<?= $index ?>" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title mb-0" id="stockModalLabel<?= $index ?>">
                        Stock Details - <?= esc($detail['product'] ? $detail['product']['name'] : '') ?>
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                
                <div class="modal-body">
                    <div class="row">
                        <?php
                            $shortage = ((float) $detail['qty']) - ($detail['product'] ? (float) $detail['product']['quantity'] : 0);
                            if ($shortage < 0) {
                                $shortage = 0;
                            }
                        ?>
                        
                        <div class="col-md-5 mb-3">
                            <div class="card shadow-sm">
                                <div class="card-header py-2">
                                    <h6 class="mb-0">Product Stock Information</h6>
                                </div>
                                <div class="card-body p-2">
                                    <table class="table table-sm mb-0">
                                        <!-- <tr>
                                            <td>Available Stock:</td>
                                            <td><strong><?= number_format(($detail['product'] ? (float) $detail['product']['quantity'] : 0), 0).' '.$detail['product']['unit_name'] ?></strong></td>
                                        </tr> -->
                                        <tr>
                                            <td>Required Quantity:</td>
                                            <td><strong><?= number_format($detail['qty'], 0).' '.$detail['product']['unit_name'] ?></strong></td>
                                        </tr>
                                        <!-- <tr class="table-warning">
                                            <td>Shortage:</td>
                                            <td><strong><?= number_format($shortage, 0).' '.$detail['product']['unit_name'] ?></strong></td>
                                        </tr> -->
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        
                        <div class="col-md-7 mb-3">
                            <div class="card shadow-sm">
                                <div class="card-header py-2">
                                    <h6 class="mb-0">Material Requirements</h6>
                                </div>
                                <div class="card-body p-2">
                                    <?php if (($detail['product'] ? $detail['product']['quantity'] : 0) - $detail['qty'] < 0): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered mb-0">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th>Material</th>
                                                        <th class="text-center">Needed</th>
                                                        <!-- <th class="text-center">Available</th> -->
                                                        <!-- <th class="text-center">Shortage</th> -->
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($detail['boms'] as $material): ?>
                                                        <?php
                                                            $materialKey = $material['main_product_detail_id'] ?? $material['material_id'] ?? null;
                                                            $available_before = $materialKey !== null ? (float) ($globalStock[$materialKey] ?? 0) : 0.0;

                                                            $needed = (float) $material['material_quantity'] * (float) $detail['qty'];

                                                            $shortage = 0;
                                                            $available_after = $available_before;

                                                            if ($needed > 0) {
                                                                if ($needed <= $available_before) {
                                                                    $available_after = $available_before - $needed;
                                                                } else {
                                                                    $shortage = $needed - $available_before;
                                                                    $available_after = 0;
                                                                }
                                                            }

                                                            if ($materialKey !== null) {
                                                                $globalStock[$materialKey] = $available_after;
                                                            }
                                                            $ratio = 1;
                                                            if (!empty($material['uc_ratio2'])) {
                                                                $ratio = $material['uc_ratio2'];
                                                            } elseif (!empty($material['uc_ratio'])) {
                                                                $ratio = $material['uc_ratio'];
                                                            }
                                                        ?>
                                                        <tr>
                                                            <td><?= esc($material['material_name']) ?></td>
                                                            <td class="text-center"><?= number_format(($needed/$ratio), 2).' '.$material['unit_name'] ?></td>
                                                            <!-- <td class="text-center"><?= number_format($available_before, 2).' '.$material['unit_name'] ?></td>
                                                            <td class="text-center">
                                                                <?php if ($shortage > 0): ?>
                                                                    <strong class="text-danger"><?= number_format($shortage, 2).' '.$material['unit_name'] ?></strong>
                                                                <?php else: ?>
                                                                    <span class="text-success">-</span>
                                                                <?php endif; ?>
                                                            </td> -->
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
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-times"></i> Close
                    </button>
                </div>
                
            </div>
        </div>
    </div>
<?php endforeach ?>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
    <style>
        .modal-xl{
            max-width:1140px
        }
    </style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?= $this->endSection() ?>