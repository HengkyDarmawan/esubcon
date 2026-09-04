<?php
/**
 * Dashboard SUBCON — pekerjaan perusahaannya sendiri (§4, §5).
 *
 * Angkanya kini benar-benar terkurung perusahaan pengguna. Sebelumnya sebagian
 * dihitung lintas sistem, sehingga sebuah subcon membaca stok dan jumlah
 * perusahaan lain di halaman pertamanya.
 *
 * @var int                      $total_production
 * @var int                      $total_delivery
 * @var int                      $incomingMaterials
 * @var list<array<string,mixed>> $product_qty_delivery
 */
?>
<div class="page-inner">
    <div class="row">
        <div class="col-sm-4">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($total_production) ?></h2>
                    <p>Total Produksi</p>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($total_delivery) ?></h2>
                    <p>Total Pengiriman</p>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card card-dark <?= $incomingMaterials > 0 ? 'bg-primary-gradient' : 'bg-success-gradient' ?>">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($incomingMaterials) ?></h2>
                    <p>Material menunggu diterima</p>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        Total Production vs Delivery
                        <?= $this->include('dashboards/_month_filter') ?>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="penjahitChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Product Quantity</div>
                </div>
                <div class="card-body">
                    <table class="table" id="table-product">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Name</th>
                                <th>On stock</th>
                                <th>Has been delivery</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($product_qty_delivery as $key => $value): ?>
                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><?= esc($value['name']) ?></td>
                                <td><?= number_format((float) $value['quantity']) ?></td>
                                <td><?= number_format((float) $value['quantity_delivery']) ?></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        Product
                        <?= $this->include('dashboards/_month_filter') ?>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="penjahit2Chart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
