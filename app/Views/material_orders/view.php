<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Detail Material Order</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($materialOrder['order_number'] ?? '') ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route_to('dashboard.material_orders') ?>" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
                <?php if (($materialOrder['status'] ?? '') === 'ordered'): ?>
                    <a href="<?= route_to('dashboard.material_orders.createReceipt', $materialOrder['id']) ?>" class="btn btn-success btn-round ml-2">
                        <i class="fa fa-download"></i> Terima Material
                    </a>
                <?php endif; ?>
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

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Informasi Order</h4></div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr><td class="text-muted" width="40%">No. Order</td><td><strong><?= esc($materialOrder['order_number'] ?? '-') ?></strong></td></tr>
                        <tr><td class="text-muted">Supplier</td><td><?= esc($materialOrder['supplier_name'] ?? '-') ?></td></tr>
                        <tr><td class="text-muted">Tgl Order</td><td><?= $materialOrder['order_date'] ? date('d/m/Y', strtotime($materialOrder['order_date'])) : '-' ?></td></tr>
                        <tr><td class="text-muted">Est. Delivery</td><td><?= $materialOrder['expected_delivery'] ? date('d/m/Y', strtotime($materialOrder['expected_delivery'])) : '-' ?></td></tr>
                        <tr><td class="text-muted">Status</td><td>
                            <?php $statusMap = ['pending'=>'warning','ordered'=>'primary','delivered'=>'success','cancelled'=>'danger']; ?>
                            <span class="badge badge-<?= $statusMap[$materialOrder['status'] ?? ''] ?? 'secondary' ?>">
                                <?= ucfirst($materialOrder['status'] ?? '-') ?>
                            </span>
                        </td></tr>
                        <tr><td class="text-muted">Catatan</td><td><?= esc($materialOrder['notes'] ?? '-') ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Detail Material</h4></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Material</th>
                                    <th>Qty Dibutuhkan</th>
                                    <th>Qty Dipesan</th>
                                    <th>Qty Diterima</th>
                                    <th>Unit</th>
                                    <th>Harga Satuan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 0; foreach ($materialOrder['details'] ?? [] as $detail): $no++; ?>
                                <tr>
                                    <td><?= $no ?></td>
                                    <td><?= esc($detail['material_name'] ?? $detail['product_name'] ?? '-') ?></td>
                                    <td><?= number_format((float)($detail['quantity_needed'] ?? 0), 2) ?></td>
                                    <td><?= number_format((float)($detail['quantity_ordered'] ?? 0), 2) ?></td>
                                    <td><?= number_format((float)($detail['quantity_received'] ?? 0), 2) ?></td>
                                    <td><?= esc($detail['unit1'] ?? '-') ?></td>
                                    <td><?= number_format((float)($detail['unit_price'] ?? 0)) ?></td>
                                    <td><?= number_format((float)($detail['total_price'] ?? 0)) ?></td>
                                    <td>
                                        <?php $dMap = ['pending'=>'warning','ordered'=>'primary','partial'=>'info','completed'=>'success','cancelled'=>'danger']; ?>
                                        <span class="badge badge-<?= $dMap[$detail['status'] ?? ''] ?? 'secondary' ?>"><?= ucfirst($detail['status'] ?? '-') ?></span>
                                    </td>
                                    <td><?= esc($detail['notes'] ?? '-') ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($materialOrder['details'])): ?>
                                <tr><td colspan="10" class="text-center text-muted">Tidak ada detail.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($receipts)): ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Riwayat Penerimaan</h4></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead><tr><th>#</th><th>No. Receipt</th><th>Tgl Terima</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php $no = 0; foreach ($receipts as $receipt): $no++; ?>
                                <tr>
                                    <td><?= $no ?></td>
                                    <td><?= esc($receipt['receipt_number'] ?? '-') ?></td>
                                    <td><?= $receipt['receipt_date'] ? date('d/m/Y', strtotime($receipt['receipt_date'])) : '-' ?></td>
                                    <td><span class="badge badge-<?= $receipt['status'] === 'completed' ? 'success' : 'warning' ?>"><?= ucfirst($receipt['status'] ?? '-') ?></span></td>
                                    <td><a href="<?= route_to('dashboard.material_orders.viewReceipt', $receipt['id']) ?>" class="btn btn-sm btn-info"><i class="fa fa-eye"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
