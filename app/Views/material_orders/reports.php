<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Laporan Material Order</h2>
                <h5 class="text-white op-7 mb-2">Ringkasan periode <?= esc($dateFrom) ?> – <?= esc($dateTo) ?></h5>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <div class="row">
        <div class="col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon"><div class="icon-big text-center icon-primary bubble-shadow-small"><i class="fas fa-list"></i></div></div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers"><p class="card-category">Total Order</p><h4 class="card-title"><?= $stats['total_orders'] ?? 0 ?></h4></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon"><div class="icon-big text-center icon-success bubble-shadow-small"><i class="fas fa-check-circle"></i></div></div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers"><p class="card-category">Selesai</p><h4 class="card-title"><?= $stats['completed_orders'] ?? 0 ?></h4></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon"><div class="icon-big text-center icon-warning bubble-shadow-small"><i class="fas fa-clock"></i></div></div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers"><p class="card-category">Pending</p><h4 class="card-title"><?= $stats['pending_orders'] ?? 0 ?></h4></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon"><div class="icon-big text-center icon-info bubble-shadow-small"><i class="fas fa-dollar-sign"></i></div></div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers"><p class="card-category">Total Nilai</p><h4 class="card-title"><?= number_format($stats['total_amount'] ?? 0) ?></h4></div>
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
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Daftar Material Order</h4>
                        <form class="ml-auto d-flex gap-2" method="get">
                            <input type="date" name="date_from" class="form-control" value="<?= esc($dateFrom) ?>">
                            <input type="date" name="date_to" class="form-control" value="<?= esc($dateTo) ?>">
                            <button type="submit" class="btn btn-primary btn-round ml-2"><i class="fa fa-filter"></i> Filter</button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>No. Order</th>
                                    <th>Supplier</th>
                                    <th>Tgl Order</th>
                                    <th>Status</th>
                                    <th>Total Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 0; foreach ($materialOrders as $order): $no++; ?>
                                <tr>
                                    <td><?= $no ?></td>
                                    <td><?= esc($order['order_number']) ?></td>
                                    <td><?= esc($order['supplier_name'] ?: '-') ?></td>
                                    <td><?= $order['order_date'] ? date('d/m/Y', strtotime($order['order_date'])) : '-' ?></td>
                                    <td>
                                        <?php $statusMap = ['pending'=>'warning','ordered'=>'primary','delivered'=>'success','cancelled'=>'danger']; ?>
                                        <span class="badge badge-<?= $statusMap[$order['status']] ?? 'secondary' ?>">
                                            <?= ucfirst($order['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= number_format((float)($order['total_amount'] ?? 0)) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($materialOrders)): ?>
                                <tr><td colspan="6" class="text-center text-muted">Tidak ada data pada periode ini.</td></tr>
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
