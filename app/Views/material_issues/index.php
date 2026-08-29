<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
/**
 * Daftar pengeluaran material (AUDIT_AND_REFACTOR.md §42, §117).
 *
 * @var list<array<string, mixed>> $issues
 * @var list<array<string, mixed>> $awaiting
 */
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Pengeluaran Material</h2>
                <h5 class="text-white op-7 mb-2">
                    Apa yang benar-benar dikeluarkan ke produksi &mdash; bukan apa yang direncanakan BOM.
                </h5>
            </div>
            <?php if (user_permission('material_issues.create')): ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <a href="<?= route_to('material_issues.create') ?>" class="btn btn-white btn-border btn-round mr-2">
                        <i class="fa fa-plus"></i> Catat Pengeluaran
                    </a>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?= $this->include('material_requests/_flash') ?>

    <?php if (!empty($awaiting)): ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card border-warning">
                <div class="card-header">
                    <h4 class="card-title d-inline">Menunggu Konfirmasi Operator</h4>
                    <span class="badge badge-warning ml-2"><?= count($awaiting) ?></span>
                </div>
                <div class="card-body">
                    <p class="text-muted" style="font-size:12px;">
                        Dokumen di bawah terbit <strong>otomatis dari BOM</strong> saat produksi
                        dicatat, jadi angkanya masih <strong>rencana</strong>. Ia belum tentu salah
                        &mdash; tetapi belum ada yang memeriksanya, dan selama itu belum terjadi,
                        angkanya terbaca sebagai kejadian padahal bukan (§42, §117).
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Tanggal</th>
                                    <th>Subcon</th>
                                    <th>Schedule</th>
                                    <th style="width:110px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($awaiting as $row): ?>
                                <tr>
                                    <td><?= esc($row['code']) ?></td>
                                    <td><?= esc($row['issue_date']) ?></td>
                                    <td><?= esc($row['subcon_name'] ?? '-') ?></td>
                                    <td><?= esc($row['transaction_code'] ?? '-') ?></td>
                                    <td>
                                        <a class="btn btn-sm btn-warning"
                                           href="<?= base_url('dashboard/material-issues/' . (int) $row['id']) ?>">
                                            Periksa
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Dokumen Pengeluaran</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($issues)): ?>
                        <p class="text-muted mb-0">Belum ada pengeluaran material yang dicatat.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Tanggal</th>
                                    <th>Subcon</th>
                                    <th>Schedule</th>
                                    <th>Produksi</th>
                                    <th>Catatan</th>
                                    <th style="width:110px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($issues as $row): ?>
                                <tr>
                                    <td><?= esc($row['code']) ?></td>
                                    <td><?= esc($row['issue_date']) ?></td>
                                    <td><?= esc($row['subcon_name'] ?? '-') ?></td>
                                    <td><?= esc($row['transaction_code'] ?? '-') ?></td>
                                    <td><?= $row['checkup_id'] === null ? '-' : 'Checkup #' . (int) $row['checkup_id'] ?></td>
                                    <td><?= esc($row['note'] ?? '-') ?></td>
                                    <td>
                                        <a class="btn btn-sm btn-info"
                                           href="<?= base_url('dashboard/material-issues/' . (int) $row['id']) ?>">
                                            Rincian
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
