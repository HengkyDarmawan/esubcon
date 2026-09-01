<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
/**
 * Layar telusur dokumen (§65).
 *
 * @var list<\App\Enums\DocumentType>  $types
 * @var \App\Enums\DocumentType|null   $type
 * @var int                            $id
 * @var array<string, mixed>|null      $trace
 */
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Telusur Dokumen</h2>
                <h5 class="text-white op-7 mb-2">
                    Dari mana sebuah dokumen berasal, dan apa saja yang lahir darinya.
                </h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route_to('audit_logs.index') ?>" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-history"></i> Jejak Audit
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?= $this->include('material_requests/_flash') ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Pilih Dokumen</h4>
                </div>
                <div class="card-body">
                    <form method="get" action="<?= route_to('audit_logs.trace') ?>" class="form-row">
                        <div class="col-md-4 form-group">
                            <label>Jenis dokumen</label>
                            <select class="form-control" name="type" required>
                                <option value="">Pilih jenis</option>
                                <?php foreach ($types as $option): ?>
                                    <option value="<?= esc($option->value) ?>" <?= $type === $option ? 'selected' : '' ?>>
                                        <?= esc($option->label()) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>ID dokumen</label>
                            <input type="number" min="1" class="form-control" name="id"
                                   value="<?= $id > 0 ? (int) $id : '' ?>" required>
                        </div>
                        <div class="col-md-2 form-group d-flex align-items-end">
                            <button type="submit" class="btn btn-dark btn-block">Telusuri</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($trace !== null): ?>
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title d-inline">
                            <?= esc($trace['root']['label']) ?>
                            <strong><?= esc($trace['root']['code'] ?? '(tanpa nomor)') ?></strong>
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (empty($trace['upstream']) && empty($trace['downstream'])): ?>
                            <p class="text-muted mb-0">
                                Dokumen ini belum punya rujukan ke mana pun. Kosong di sini berarti
                                relasinya belum tercatat &mdash; bukan bahwa dokumennya berdiri sendiri.
                            </p>
                        <?php else: ?>
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-muted">Berasal dari</h6>
                                <?php if (empty($trace['upstream'])): ?>
                                    <p class="text-muted">&mdash;</p>
                                <?php else: ?>
                                    <?= $this->include('audit_logs/_trace_tree', ['nodes' => $trace['upstream'], 'level' => 0]) ?>
                                <?php endif ?>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted">Melahirkan</h6>
                                <?php if (empty($trace['downstream'])): ?>
                                    <p class="text-muted">&mdash;</p>
                                <?php else: ?>
                                    <?= $this->include('audit_logs/_trace_tree', ['nodes' => $trace['downstream'], 'level' => 0]) ?>
                                <?php endif ?>
                            </div>
                        </div>

                        <p class="text-muted mb-0 mt-3" style="font-size:12px;">
                            Tiap nomor dapat diklik untuk menelusuri dari dokumen itu. Rantai yang
                            bercabang lalu bertemu kembali hanya ditampilkan sekali &mdash; dokumen
                            yang sudah muncul tidak diulang.
                        </p>
                        <?php endif ?>
                    </div>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
