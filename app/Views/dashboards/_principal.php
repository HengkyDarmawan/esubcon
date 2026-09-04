<?php
/**
 * Dashboard PRINCIPAL — antrean keputusan sisi pemberi kerja (§4).
 *
 * ---------------------------------------------------------------------------
 * BARU. Sebelum ini role `principal` tidak punya blok sama sekali: view
 * bercabang pada `session('role')` dengan tiga cabang — `admin`,
 * `admin_checkup2/3`, `penjahit` — dan `principal` lahir belakangan. Pengguna
 * operasional PT IRC karena itu membuka halaman kosong.
 * ---------------------------------------------------------------------------
 * Isinya bukan salinan dashboard admin. §4 menempatkan principal sebagai
 * pengguna OPERASIONAL: yang ia butuhkan adalah apa yang menunggu keputusannya
 * hari ini, bukan angka kesehatan sistem.
 *
 * @var array<string, int>       $scheduleStatus
 * @var int                      $pendingRequests
 * @var int                      $openMaterialOrders
 * @var int                      $fgAwaitingReceipt
 * @var int                      $undecidedRejections
 */
?>
<div class="page-inner">
    <div class="row">
        <div class="col-sm-3">
            <div class="card card-dark bg-primary-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($pendingRequests) ?></h2>
                    <p>Permintaan material menunggu persetujuan</p>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($openMaterialOrders) ?></h2>
                    <p>PO material belum tiba</p>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark bg-secondary-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($fgAwaitingReceipt) ?></h2>
                    <p>FG menunggu diterima</p>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark <?= $undecidedRejections > 0 ? 'bg-danger-gradient' : 'bg-success-gradient' ?>">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($undecidedRejections) ?></h2>
                    <p>Barang tolak belum diputus</p>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Schedule per Status</div>
                </div>
                <div class="card-body">
                    <?php if ($scheduleStatus === []): ?>
                        <p class="text-muted mb-0">Belum ada schedule.</p>
                    <?php else: ?>
                        <table class="table table-sm mb-0">
                            <tbody>
                                <?php foreach ($scheduleStatus as $status => $count): ?>
                                <tr>
                                    <td><span class="badge badge-light"><?= esc($status) ?></span></td>
                                    <td class="text-right"><strong><?= number_format($count) ?></strong></td>
                                </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                        <small class="text-muted">
                            Status <strong>diturunkan</strong> dari dokumen turunannya, bukan
                            disimpan &mdash; jadi tabel ini sekaligus menunjukkan alurnya berjalan.
                        </small>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Retur Berjalan</div>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h3 class="mb-0"><?= number_format($retur_approve) ?></h3>
                            <p class="text-muted mb-0">Draft</p>
                        </div>
                        <div class="col-6">
                            <h3 class="mb-0"><?= number_format($retur_confirm) ?></h3>
                            <p class="text-muted mb-0">Dikonfirmasi</p>
                        </div>
                    </div>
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
                        Produksi vs Pengiriman per Perusahaan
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
