<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
/**
 * Layar §114 — persetujuan IRC, dengan MOQ.
 *
 * §114 meminta satu hal terlihat jelas di layar ini:
 *
 *     Diminta vs Disetujui
 *
 * dan §33 melarang yang diminta ditimpa. Karena itu kolom "Diminta" selalu
 * ditampilkan sebagai teks — tidak pernah sebagai isian — sementara yang dapat
 * disunting hanyalah kolom "Disetujui" beserta alasannya.
 *
 * §29 dan §30: schedule asal setiap baris ikut ditampilkan, karena itulah yang
 * menjawab "kenapa material ini diminta?". Ia tidak mengunci stok.
 *
 * @var array<string, mixed>                 $request
 * @var \App\Enums\MaterialRequestStatus     $status
 * @var bool                                 $canApprove
 * @var bool                                 $canSubmit
 */
$fmt = static function (string|null $value): string {
    if ($value === null) {
        return '-';
    }

    $trimmed = rtrim(rtrim($value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold"><?= esc($request['code']) ?></h2>
                <h5 class="text-white op-7 mb-2">
                    Permintaan Material &middot; <?= esc($request['request_date']) ?>
                </h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('material_requests.index') ?>" class="btn btn-sm btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>

                <?php if ($canSubmit): ?>
                <form action="<?= route('material_requests.submit', $request['id']) ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-white btn-border btn-round"
                            onclick="return confirm('Serahkan permintaan ini ke PT IRC? Setelah diserahkan, isinya tidak dapat Anda ubah lagi.')">
                        <i class="fa fa-paper-plane"></i> Serahkan ke IRC
                    </button>
                </form>
                <?php endif ?>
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
                    <h4 class="card-title d-inline">Rincian Permintaan</h4>
                    <span class="ml-2"><?= $this->include('material_requests/_status_badge', ['status' => $status]) ?></span>
                    <?php if (! empty($request['approval_note'])): ?>
                        <span class="text-muted ml-2" style="font-size:12px;">
                            Catatan IRC: <?= esc($request['approval_note']) ?>
                        </span>
                    <?php endif ?>
                </div>

                <form action="<?= route('material_requests.approve', $request['id']) ?>" method="post">
                    <?= csrf_field() ?>

                    <div class="card-body">
                        <?= $this->include('material_requests/_approval_table') ?>
                    </div>

                    <?php if ($canApprove): ?>
                    <div class="card-footer">
                        <div class="form-group">
                            <label for="approval_note">Catatan Persetujuan</label>
                            <textarea class="form-control" id="approval_note" name="approval_note" rows="2"
                                      placeholder="opsional"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success"
                                onclick="return confirm('Setujui permintaan material ini?')">
                            <i class="fa fa-check"></i> Setujui
                        </button>
                    </div>
                    <?php endif ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
