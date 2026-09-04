<?php
/**
 * Dashboard SUPER_ADMIN — keadaan sistem, lintas perusahaan (§4).
 *
 * Isinya sengaja tetap seperti sebelumnya; yang berubah hanya bahwa ia kini
 * berdiri sendiri alih-alih menjadi cabang pertama dari sebuah `if` bertingkat
 * yang mencocokkan nama role.
 */
?>
<div class="page-inner">
    <div class="row">
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($delivery_pending) ?></h2>
                    <p>Total Delivery Pending</p>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($delivery_confirm) ?></h2>
                    <p>Total Delivery Diterima</p>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($retur_confirm) ?></h2>
                    <p>Total Retur Dikirim</p>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($retur_approve) ?></h2>
                    <p>Total Retur Diterima</p>
                </div>
            </div>
        </div>

        <div class="col-sm-4">
            <div class="card">
                <div class="card-body">
                    <h3 class="mb-0"><?= number_format($totalUsers) ?></h3>
                    <p class="text-muted mb-0">Pengguna</p>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card">
                <div class="card-body">
                    <h3 class="mb-0"><?= number_format($totalSubcons) ?></h3>
                    <p class="text-muted mb-0">Perusahaan</p>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card">
                <div class="card-body">
                    <h3 class="mb-0"><?= number_format($totalProducts) ?></h3>
                    <p class="text-muted mb-0">Produk aktif</p>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Product Outstanding</div>
                </div>
                <div class="card-body">
                    <?= $this->include('dashboards/_product_outstanding') ?>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        Graphic Delivery vs Outstanding
                        <?= $this->include('dashboards/_month_filter') ?>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="adminChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
