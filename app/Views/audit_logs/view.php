<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Rincian Jejak Audit</h2>
                <h5 class="text-white op-7 mb-2">#<?= (int) $entry['id'] ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route_to('audit_logs.index') ?>" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <div class="row">
        <div class="col-md-12">
            <?= $this->include('audit_logs/_entry') ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
