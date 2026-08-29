<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Permintaan Material</h2>
                <h5 class="text-white op-7 mb-2">
                    Subcon meminta, PT IRC menyetujui &mdash; termasuk penyesuaian MOQ.
                </h5>
            </div>
            <?php if (user_permission('material_requests.create')): ?>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('material_requests.create') ?>" class="btn btn-sm btn-white btn-border btn-round">
                    <i class="fa fa-plus"></i> Buat Permintaan
                </a>
            </div>
            <?php endif ?>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?= $this->include('material_requests/_flash') ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Nomor</th>
                                    <th>Subcon</th>
                                    <th>Tanggal</th>
                                    <th>Dibutuhkan</th>
                                    <th class="text-right">Baris</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Belum ada permintaan material.</td>
                                </tr>
                                <?php endif ?>

                                <?php foreach ($requests as $row): ?>
                                <?php $status = \App\Enums\MaterialRequestStatus::from($row['status']) ?>
                                <tr>
                                    <td><strong><?= esc($row['code']) ?></strong></td>
                                    <td><?= esc($row['subcon_name'] ?? '-') ?></td>
                                    <td><?= esc($row['request_date']) ?></td>
                                    <td><?= esc($row['needed_date'] ?? '-') ?></td>
                                    <td class="text-right"><?= (int) $row['item_count'] ?></td>
                                    <td><?= $this->include('material_requests/_status_badge', ['status' => $status]) ?></td>
                                    <td class="text-right">
                                        <a href="<?= route('material_requests.view', $row['id']) ?>"
                                           class="btn btn-sm btn-primary">
                                            <i class="fa fa-eye"></i> Lihat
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
</div>
<?= $this->endSection() ?>
