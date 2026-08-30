<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
/**
 * @var array<string, mixed>       $filters
 * @var array<string, list<string>> $options
 * @var list<array<string, mixed>> $users
 * @var int                        $total
 * @var int                        $page
 * @var int                        $perPage
 */
$pages = (int) max(1, ceil($total / max(1, $perPage)));
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div>
            <h2 class="text-white pb-2 fw-bold">Jejak Audit</h2>
            <h5 class="text-white op-7 mb-2">
                Siapa mengubah apa, dari nilai berapa menjadi berapa, dan atas alasan apa.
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
                    <h4 class="card-title">Saring</h4>
                </div>
                <div class="card-body">
                    <form method="get" action="<?= route_to('audit_logs.index') ?>" class="form-row">
                        <div class="col-md-2 form-group">
                            <label>Aksi</label>
                            <select class="form-control" name="action">
                                <option value="">Semua</option>
                                <?php foreach ($options['actions'] as $action): ?>
                                    <option value="<?= esc($action) ?>" <?= $filters['action'] === $action ? 'selected' : '' ?>>
                                        <?= esc($action) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Objek</label>
                            <select class="form-control" name="entity_type">
                                <option value="">Semua</option>
                                <?php foreach ($options['entity_types'] as $entity): ?>
                                    <option value="<?= esc($entity) ?>" <?= $filters['entity_type'] === $entity ? 'selected' : '' ?>>
                                        <?= esc($entity) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Pelaku</label>
                            <select class="form-control" name="user_id">
                                <option value="">Semua</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= (int) $user['id'] ?>" <?= (int) $filters['user_id'] === (int) $user['id'] ? 'selected' : '' ?>>
                                        <?= esc($user['username']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Nomor dokumen</label>
                            <input type="text" class="form-control" name="document_code"
                                   value="<?= esc($filters['document_code'] ?? '') ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Dari</label>
                            <input type="date" class="form-control" name="date_from"
                                   value="<?= esc($filters['date_from'] ?? '') ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Sampai</label>
                            <input type="date" class="form-control" name="date_to"
                                   value="<?= esc($filters['date_to'] ?? '') ?>">
                        </div>

                        <div class="col-md-12">
                            <button type="submit" class="btn btn-dark">Saring</button>
                            <a href="<?= route_to('audit_logs.index') ?>" class="btn btn-secondary">Reset</a>
                            <a href="<?= route_to('audit_logs.trace') ?>" class="btn btn-info float-right">
                                <i class="fa fa-project-diagram"></i> Telusur Dokumen
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <?= $this->include('audit_logs/_list') ?>

            <?php if ($pages > 1): ?>
                <nav>
                    <ul class="pagination">
                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link"
                                   href="<?= current_url() . '?' . http_build_query(array_merge($filters, ['page' => $i])) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor ?>
                    </ul>
                </nav>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
