<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
/**
 * Layar pencatatan pengeluaran material (§42, §80, §117).
 *
 * @var list<array<string, mixed>> $subcons
 * @var list<array<string, mixed>> $products
 * @var int                        $subconId
 * @var int                        $productId
 */
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div>
            <h2 class="text-white pb-2 fw-bold">Catat Pengeluaran Material</h2>
            <h5 class="text-white op-7 mb-2">
                BOM mengusulkan; operator yang menyatakan berapa yang benar-benar keluar.
            </h5>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?= $this->include('material_requests/_flash') ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Usulan dari BOM</h4>
                </div>
                <div class="card-body">
                    <form method="get" action="<?= route_to('material_issues.create') ?>" class="form-row">
                        <?php if (!empty($subcons)): ?>
                            <div class="col-md-4 form-group">
                                <label>Subcon</label>
                                <select class="form-control" name="subcon_id" required>
                                    <option value="">Pilih subcon</option>
                                    <?php foreach ($subcons as $subcon): ?>
                                        <option value="<?= (int) $subcon['id'] ?>" <?= $subconId === (int) $subcon['id'] ? 'selected' : '' ?>>
                                            <?= esc($subcon['name']) ?>
                                        </option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                        <?php endif ?>

                        <div class="col-md-4 form-group">
                            <label>Produk yang diproduksi</label>
                            <select class="form-control" name="main_product_id" required>
                                <option value="">Pilih produk</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= (int) $product['id'] ?>" <?= $productId === (int) $product['id'] ? 'selected' : '' ?>>
                                        <?= esc($product['code']) ?> &mdash; <?= esc($product['name']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>

                        <div class="col-md-2 form-group">
                            <label>Jumlah produksi</label>
                            <input type="number" step="any" min="0" class="form-control"
                                   name="production_qty" value="<?= esc($productionQty ?? '') ?>" required>
                        </div>

                        <div class="col-md-2 form-group d-flex align-items-end">
                            <button type="submit" class="btn btn-dark btn-block">Muat Usulan</button>
                        </div>
                    </form>
                </div>
            </div>

            <?= $this->include('material_issues/_form') ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
