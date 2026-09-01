<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Material Orders</h2>
                <h5 class="text-white op-7 mb-2">Daftar pesanan material</h5>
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
                        <div class="col-icon"><div class="icon-big text-center icon-warning bubble-shadow-small"><i class="fas fa-clock"></i></div></div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers"><p class="card-category">Pending</p><h4 class="card-title"><?= $stats['pending'] ?? 0 ?></h4></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon"><div class="icon-big text-center icon-primary bubble-shadow-small"><i class="fas fa-shopping-cart"></i></div></div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers"><p class="card-category">Ordered</p><h4 class="card-title"><?= $stats['ordered'] ?? 0 ?></h4></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon"><div class="icon-big text-center icon-success bubble-shadow-small"><i class="fas fa-check"></i></div></div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers"><p class="card-category">Delivered</p><h4 class="card-title"><?= $stats['delivered'] ?? 0 ?></h4></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon"><div class="icon-big text-center icon-danger bubble-shadow-small"><i class="fas fa-times"></i></div></div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers"><p class="card-category">Cancelled</p><h4 class="card-title"><?= $stats['cancelled'] ?? 0 ?></h4></div>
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
                        <h4 class="card-title">Material Orders</h4>
                        <form class="ml-auto d-flex gap-2" method="get">
                            <input type="text" name="search" class="form-control" placeholder="Cari no. order / supplier..." value="<?= esc($search ?? '') ?>">
                            <button type="submit" class="btn btn-primary btn-round ml-2"><i class="fa fa-search"></i></button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (session()->getFlashdata('success')): ?>
                        <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
                    <?php endif; ?>
                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>No. Order</th>
                                    <th>Supplier</th>
                                    <th>Tgl Order</th>
                                    <th>Est. Delivery</th>
                                    <th>Status</th>
                                    <th>Dibuat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 0; foreach ($materialOrders as $order): $no++; ?>
                                <tr>
                                    <td><?= $no ?></td>
                                    <td><strong><?= esc($order['order_number']) ?></strong></td>
                                    <td><?= esc($order['supplier_name'] ?: '-') ?></td>
                                    <td><?= $order['order_date'] ? date('d/m/Y', strtotime($order['order_date'])) : '-' ?></td>
                                    <td><?= $order['expected_delivery'] ? date('d/m/Y', strtotime($order['expected_delivery'])) : '-' ?></td>
                                    <td>
                                        <?php $statusMap = ['pending'=>'warning','ordered'=>'primary','delivered'=>'success','cancelled'=>'danger']; ?>
                                        <span class="badge badge-<?= $statusMap[$order['status']] ?? 'secondary' ?>">
                                            <?= ucfirst($order['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= esc($order['created_by_name'] ?? '-') ?></td>
                                    <td>
                                        <a href="<?= route_to('dashboard.material_orders.view', $order['id']) ?>" class="btn btn-sm btn-info"><i class="fa fa-eye"></i></a>
                                        <?php if ($order['status'] === 'pending'): ?>
                                            <a href="<?= route_to('dashboard.material_orders.edit', $order['id']) ?>" class="btn btn-sm btn-warning"><i class="fa fa-edit"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($materialOrders)): ?>
                                <tr><td colspan="8" class="text-center text-muted">Tidak ada data material order.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?= $pager->links() ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
