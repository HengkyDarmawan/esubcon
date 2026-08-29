<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
/**
 * Riwayat revisi alur QC (AUDIT_AND_REFACTOR.md §68, §90).
 *
 * Alur yang berhenti berlaku TIDAK dihapus. Catatan QC menunjuk baris tahapnya,
 * dan menyalin `stage_name` ke tiap catatan; menghapusnya berarti menghilangkan
 * arti pemeriksaan yang sudah terjadi.
 *
 * @var list<array<string, mixed>>  $revisions
 * @var array<string, mixed>|null   $current
 * @var int|null                    $subconId
 */
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div>
            <h2 class="text-white pb-2 fw-bold">Riwayat Alur QC</h2>
            <h5 class="text-white op-7 mb-2">
                Revisi yang sudah berhenti berlaku tetap tersimpan, karena catatan QC
                lama menunjuk tahapnya.
            </h5>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title d-inline">
                        <?= $subconId === null ? 'Alur bawaan' : 'Alur subcon #' . (int) $subconId ?>
                    </h4>
                    <a href="<?= route_to('quality_workflows.index') ?>" class="btn btn-sm btn-secondary float-right">
                        Kembali
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($revisions)): ?>
                        <p class="text-muted mb-0">Belum ada alur yang pernah disusun.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th style="width:90px;">Revisi</th>
                                    <th>Status</th>
                                    <th>Berlaku</th>
                                    <th class="text-right">Jumlah Tahap</th>
                                    <th>Dibuat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($revisions as $row): ?>
                                <tr>
                                    <td>Rev <?= (int) $row['revision'] ?></td>
                                    <td>
                                        <?php if ($row['status'] === 'active'): ?>
                                            <span class="badge badge-success">Berlaku</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Sudah diganti</span>
                                        <?php endif ?>
                                    </td>
                                    <td>
                                        <?= esc($row['effective_from'] ?? '-') ?>
                                        &mdash;
                                        <?= esc($row['effective_to'] ?? 'sekarang') ?>
                                    </td>
                                    <td class="text-right"><?= (int) $row['stage_count'] ?></td>
                                    <td><?= esc($row['created_at'] ?? '-') ?></td>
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
