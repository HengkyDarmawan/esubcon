<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Detail Transaksi Service</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($transaction['code'] ?? '') ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.transaction_service') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
                <a href="<?= route_to('dashboard.transactions.download_po_service', $transaction['id']) ?>"
                   target="_blank" class="btn btn-primary btn-border btn-round">
                    <i class="fa fa-download"></i> Download PDF
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Informasi Transaksi</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="140"><strong>Kode</strong></td>
                                    <td><?= esc($transaction['code'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal</strong></td>
                                    <td><?= esc($transaction['date'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor</strong></td>
                                    <td><?= esc($transaction['vendor'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>
                                        <?php if ((int) ($transaction['status'] ?? 0) === 1): ?>
                                            <span class="badge badge-success">Selesai</span>
                                        <?php else: ?>
                                            <span class="badge badge-info">Draft</span>
                                        <?php endif ?>
                                    </td>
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
                    <h4 class="card-title">Detail Produk</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Kode Produk</th>
                                    <th>Nama Produk</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Harga Finishing</th>
                                    <th class="text-right">Total Harga</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $grandTotal = 0;
                                foreach ($transaction['details'] as $i => $row):
                                    $grandTotal += (float) ($row['total_price'] ?? 0);
                                ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td><strong><?= esc($row['product_code']) ?></strong></td>
                                        <td><?= esc($row['product_name']) ?></td>
                                        <td class="text-right"><?= number_format((float) $row['qty'], 0, ',', '.') ?></td>
                                        <td class="text-right"><?= number_format((float) ($row['price'] ?? 0), 0, ',', '.') ?></td>
                                        <td class="text-right"><?= number_format((float) ($row['total_price'] ?? 0), 0, ',', '.') ?></td>
                                        <td><?= esc($row['keterangan']) ?></td>
                                    </tr>
                                <?php endforeach ?>
                            </tbody>
                            <tfoot>
                                <tr class="font-weight-bold">
                                    <td colspan="5" class="text-right">Grand Total</td>
                                    <td class="text-right"><?= number_format($grandTotal, 0, ',', '.') ?></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
