<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
/**
 * Rincian satu pengeluaran material, beserta jalan pulang sisanya
 * (AUDIT_AND_REFACTOR.md §43, §44).
 *
 * @var array<string, mixed>       $issue
 * @var list<array<string, mixed>> $consumption
 * @var list<array<string, mixed>> $returns
 */
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div>
            <h2 class="text-white pb-2 fw-bold"><?= esc($issue['code']) ?></h2>
            <h5 class="text-white op-7 mb-2">
                <?= esc($issue['subcon_name'] ?? '-') ?>
                &mdash; <?= esc($issue['issue_date']) ?>
                <?php if (!empty($issue['transaction_code'])): ?>
                    &mdash; schedule <?= esc($issue['transaction_code']) ?>
                <?php endif ?>
            </h5>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?= $this->include('material_requests/_flash') ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title d-inline">Konsumsi Material</h4>
                    <a href="<?= route_to('material_issues.index') ?>" class="btn btn-sm btn-secondary float-right">
                        Kembali
                    </a>
                </div>
                <div class="card-body">
                    <?= $this->include('material_issues/_status') ?>

                    <?= $this->include('material_issues/_consumption') ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (user_permission('material_issues.create')): ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Kembalikan Sisa Material</h4>
                </div>
                <div class="card-body">
                    <p class="text-muted" style="font-size:12px;">
                        Sisa yang tidak jadi terpakai dicatat sebagai <strong>dokumen tersendiri</strong>,
                        bukan dengan menyunting angka pengeluaran. Menyuntingnya akan menghapus fakta
                        bahwa material itu sempat keluar &mdash; padahal justru itu yang perlu
                        dipertanggungjawabkan (§43).
                    </p>

                    <form action="<?= base_url('dashboard/material-issues/' . (int) $issue['id'] . '/return') ?>" method="post">
                        <?= csrf_field() ?>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Material</th>
                                        <th class="text-right">Masih di tangan</th>
                                        <th style="width:150px;">Dikembalikan</th>
                                        <th style="width:250px;">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($consumption as $row): ?>
                                    <tr>
                                        <td><?= esc($row['material_code'] ?? '-') ?></td>
                                        <td class="text-right">
                                            <?= esc(rtrim(rtrim((string) $row['consumed'], '0'), '.') ?: '0') ?>
                                        </td>
                                        <td>
                                            <input type="number" step="any" min="0"
                                                   class="form-control form-control-sm"
                                                   name="returned_qty[<?= (int) $row['material_id'] ?>]"
                                                   max="<?= esc($row['consumed']) ?>">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm"
                                                   name="return_note[<?= (int) $row['material_id'] ?>]">
                                        </td>
                                    </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="form-group">
                            <label>Catatan pengembalian</label>
                            <input type="text" class="form-control" name="note" maxlength="255">
                        </div>

                        <button type="submit" class="btn btn-warning">Catat Pengembalian</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif ?>

    <?php if (!empty($returns)): ?>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Dokumen Pengembalian</h4>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <?php foreach ($returns as $ref): ?>
                            <li><?= esc($ref['code'] ?? ('#' . $ref['id'])) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
