<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Detail Penerimaan Material</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($receipt['receipt_number'] ?? '') ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="javascript:history.back()" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Informasi Receipt</h4></div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr><td class="text-muted" width="40%">No. Receipt</td><td><strong><?= esc($receipt['receipt_number'] ?? '-') ?></strong></td></tr>
                        <tr><td class="text-muted">Tgl Terima</td><td><?= $receipt['receipt_date'] ? date('d/m/Y', strtotime($receipt['receipt_date'])) : '-' ?></td></tr>
                        <tr><td class="text-muted">Status</td><td>
                            <span class="badge badge-<?= $receipt['status'] === 'completed' ? 'success' : 'warning' ?>">
                                <?= ucfirst($receipt['status'] ?? '-') ?>
                            </span>
                        </td></tr>
                        <tr><td class="text-muted">Catatan</td><td><?= esc($receipt['notes'] ?? '-') ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Detail Penerimaan</h4></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Material</th>
                                    <th>Qty Diterima</th>
                                    <th>Status Kualitas</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 0; foreach ($receipt['details'] ?? [] as $detail): $no++; ?>
                                <tr>
                                    <td><?= $no ?></td>
                                    <td><?= esc($detail['material_name'] ?? $detail['product_name'] ?? '-') ?></td>
                                    <td><?= number_format((float)($detail['quantity_received'] ?? 0), 2) ?></td>
                                    <td>
                                        <?php $qMap = ['good'=>'success','damaged'=>'warning','rejected'=>'danger']; ?>
                                        <span class="badge badge-<?= $qMap[$detail['quality_status'] ?? ''] ?? 'secondary' ?>">
                                            <?= ucfirst($detail['quality_status'] ?? '-') ?>
                                        </span>
                                    </td>
                                    <td><?= esc($detail['notes'] ?? '-') ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($receipt['details'])): ?>
                                <tr><td colspan="5" class="text-center text-muted">Tidak ada detail.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
