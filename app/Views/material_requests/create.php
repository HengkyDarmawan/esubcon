<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
/**
 * Layar §113 — subcon menyusun permintaan material.
 *
 * §28 menempatkan keputusan pada subcon SETELAH ia melihat kebutuhan, stok,
 * reservasi, dan barang dalam perjalanan. Karena itu kelima angka §22
 * ditampilkan di baris yang sama dengan kolom isiannya — bukan di layar lain,
 * yang memaksa operator mengingat angka sambil berpindah.
 *
 * §112 tetap berlaku di sini: "Available" dan "Projected" dibedakan, dan yang
 * belum dapat dihitung ditandai "?" alih-alih nol.
 *
 * @var list<array<string, mixed>> $materials
 */
$fmt = static function (?string $value): string {
    if ($value === null) {
        return '<span class="text-muted" title="Belum dapat dihitung">?</span>';
    }

    $trimmed = rtrim(rtrim($value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Permintaan Material Baru</h2>
                <h5 class="text-white op-7 mb-2">Isi kuantitas hanya untuk material yang Anda minta.</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('material_requests.index') ?>" class="btn btn-sm btn-white btn-border btn-round">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?= $this->include('material_requests/_flash') ?>

    <form action="<?= route('material_requests.store') ?>" method="post">
        <?= csrf_field() ?>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title d-inline">Material</h4>
                        <span class="text-muted ml-2" style="font-size:12px;">
                            Available = On Hand &minus; Reserved. Incoming belum dapat dipakai produksi.
                        </span>
                    </div>
                    <div class="card-body">
                        <?= $this->include('material_requests/_material_picker') ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="needed_date">Tanggal Dibutuhkan</label>
                            <input type="date" class="form-control" id="needed_date" name="needed_date">
                        </div>
                        <div class="form-group">
                            <label for="note">Catatan</label>
                            <textarea class="form-control" id="note" name="note" rows="3"
                                      placeholder="opsional"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan sebagai Draft
                        </button>
                        <span class="text-muted ml-2" style="font-size:12px;">
                            Draft masih dapat Anda ubah sebelum diserahkan ke PT IRC.
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
