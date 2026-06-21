<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Terima Material</h2>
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
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Form Penerimaan Material</h4></div>
                <div class="card-body">
                    <form action="<?= route_to('dashboard.material_orders.saveReceipt', $materialOrder['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Tanggal Terima <span class="text-danger">*</span></label>
                                    <input type="date" name="receipt_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Catatan</label>
                                    <input type="text" name="notes" class="form-control" placeholder="Catatan penerimaan...">
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Material</th>
                                        <th>Qty Dipesan</th>
                                        <th>Sudah Diterima</th>
                                        <th>Qty Diterima Sekarang</th>
                                        <th>Status Kualitas</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($materialOrder['details'] ?? [] as $detail): ?>
                                    <tr>
                                        <td>
                                            <input type="hidden" name="detail_id[]" value="<?= $detail['id'] ?>">
                                            <?= esc($detail['material_name'] ?? $detail['product_name'] ?? '-') ?>
                                        </td>
                                        <td><?= number_format((float)($detail['quantity_ordered'] ?? 0), 2) ?> <?= esc($detail['unit1'] ?? '') ?></td>
                                        <td><?= number_format((float)($detail['quantity_received'] ?? 0), 2) ?></td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="quantity_received[]"
                                                class="form-control"
                                                max="<?= max(0, ($detail['quantity_ordered'] ?? 0) - ($detail['quantity_received'] ?? 0)) ?>"
                                                placeholder="0">
                                        </td>
                                        <td>
                                            <select name="quality_status[]" class="form-control">
                                                <option value="good">Good</option>
                                                <option value="damaged">Damaged</option>
                                                <option value="rejected">Rejected</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="detail_notes[]" class="form-control" placeholder="Catatan...">
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-success btn-round">
                                <i class="fa fa-save"></i> Simpan Penerimaan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
