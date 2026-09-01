<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Edit Material Order</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($materialOrder['order_number'] ?? '') ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route_to('dashboard.material_orders.view', $materialOrder['id']) ?>" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <?php foreach ($details as $detail): ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><?= esc($detail['material_name'] ?? $detail['product_name'] ?? 'Material') ?></h4>
                </div>
                <div class="card-body">
                    <form action="<?= route_to('dashboard.material_orders.update', $materialOrder['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Qty Dipesan</label>
                                    <input type="number" step="0.01" name="quantity_ordered" class="form-control"
                                        value="<?= $detail['quantity_ordered'] ?? 0 ?>" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Unit 1</label>
                                    <input type="text" name="unit1" class="form-control"
                                        value="<?= esc($detail['unit1'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Unit 2 (opsional)</label>
                                    <input type="text" name="unit2" class="form-control"
                                        value="<?= esc($detail['unit2'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Catatan</label>
                                    <input type="text" name="notes" class="form-control"
                                        value="<?= esc($detail['notes'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-round">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
