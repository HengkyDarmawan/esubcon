<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div>
            <h2 class="text-white pb-2 fw-bold">Alur QC</h2>
            <h5 class="text-white op-7 mb-2">
                Tahap pemeriksaan per subcon &mdash; dan tahap mana yang menentukan
                hasil produksi masuk persediaan.
            </h5>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?= $this->include('material_requests/_flash') ?>

    <?= $this->include('quality_workflows/_editor') ?>
</div>
<?= $this->endSection() ?>
