<?php
/**
 * Dashboard QC — lot yang menunggu TAHAP YANG DITUGASKAN kepadanya (§4, §45).
 *
 * ---------------------------------------------------------------------------
 * Angka lamanya dua cabang mati: `checkups.status == 1` untuk role
 * `admin_checkup2` dan `== 2` untuk `admin_checkup3`. Keduanya tidak dapat
 * menyatakan tahap keempat, dan berhenti bergerak begitu `status` mentok di 3
 * padahal alurnya belum selesai (§70, §71).
 *
 * Yang dihitung sekarang diturunkan dari catatan tahap lewat jalan yang SAMA
 * dengan tombol Process pada layar checkup, sehingga keduanya tidak dapat
 * berselisih: kalau di sini tertulis 3, ada tepat 3 tombol yang dapat ditekan.
 * ---------------------------------------------------------------------------
 *
 * @var int          $lotsAwaitingMe
 * @var int          $lotsTotal
 * @var list<string> $myStages
 */
?>
<div class="page-inner">
    <div class="row">
        <div class="col-sm-4">
            <div class="card card-dark <?= $lotsAwaitingMe > 0 ? 'bg-primary-gradient' : 'bg-success-gradient' ?>">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($lotsAwaitingMe) ?></h2>
                    <p>Lot menunggu pemeriksaan Anda</p>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2"><?= number_format($lotsTotal) ?></h2>
                    <p>Total lot perusahaan ini</p>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card">
                <div class="card-body">
                    <p class="text-muted mb-1">Tahap yang ditugaskan kepada Anda</p>
                    <?php if ($myStages === []): ?>
                        <p class="mb-0">
                            <span class="badge badge-warning">belum ditugaskan</span>
                            <br>
                            <small class="text-muted">
                                Anda dapat memeriksa tahap mana pun yang belum punya petugas.
                                Penugasan diatur di layar <strong>Alur QC</strong>.
                            </small>
                        </p>
                    <?php else: ?>
                        <?php foreach ($myStages as $stage): ?>
                            <span class="badge badge-success mr-1"><?= esc($stage) ?></span>
                        <?php endforeach ?>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        Produksi Harian
                        <?= $this->include('dashboards/_month_filter') ?>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="penjahitChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
