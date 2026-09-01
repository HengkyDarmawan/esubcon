<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div>
            <h2 class="text-white pb-2 fw-bold">Barang Jadi Ditolak</h2>
            <h5 class="text-white op-7 mb-2">
                Barang yang ditolak PT IRC menunggu keputusan &mdash; belum masuk stok, belum memenuhi schedule.
            </h5>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?= $this->include('material_requests/_flash') ?>

    <?= $this->include('fg_rejections/_decision_table') ?>

    <?= $this->include('fg_rejections/_awaiting_return') ?>
</div>
<?= $this->endSection() ?>
