<?php
/**
 * Dashboard untuk kedudukan yang belum punya blok sendiri.
 *
 * Ini bukan hiasan. Sebelum ini, kedudukan yang tidak cocok dengan satu pun
 * cabang mendapat halaman KOSONG — tanpa judul, tanpa keterangan, tanpa cara
 * mengetahui bahwa yang salah adalah konfigurasinya dan bukan aplikasinya.
 * Itulah yang dialami role `principal` selama tiga port berturut-turut.
 *
 * Kali ini keadaan yang sama dikatakan apa adanya, dan pengguna tetap punya
 * jalan ke pekerjaannya lewat sidebar (§149).
 *
 * @var string $roleType
 * @var string $companyName
 */
?>
<div class="page-inner">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <h4>Belum ada ringkasan untuk kedudukan ini</h4>
                    <p class="text-muted mb-2">
                        Kedudukan Anda <strong><?= esc($roleType) ?></strong> pada
                        <strong><?= esc($companyName) ?></strong> belum punya halaman ringkasan
                        sendiri. Seluruh layar yang menjadi hak Anda tetap dapat dibuka lewat menu
                        di samping.
                    </p>
                    <p class="text-muted mb-0" style="font-size:12px;">
                        Bila ini tidak seperti yang diharapkan, kemungkinan besar peran Anda belum
                        punya <code>role_type</code> yang benar &mdash; periksa di layar Roles.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h3 class="mb-0"><?= number_format($totalPO) ?></h3>
                    <p class="text-muted mb-0">Schedule pada rentang tanggal ini</p>
                </div>
            </div>
        </div>
    </div>
</div>
