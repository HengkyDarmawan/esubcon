<?php
/**
 * Riwayat revisi schedule (AUDIT_AND_REFACTOR.md §19, §68, §90).
 *
 * §19 meminta versi sebelumnya tersimpan, dan panel inilah yang membuatnya
 * terbaca. Riwayat yang tersimpan tetapi tidak dapat dibuka sama saja dengan
 * tidak ada — pertanyaan "kenapa angkanya berbeda dari yang saya ingat?" tetap
 * tanpa jawaban.
 *
 * Yang ditampilkan bukan hanya angkanya, melainkan juga ALASANNYA: koreksi
 * tanpa alasan tidak dapat dibedakan dari salah ketik yang kedua (§49).
 *
 * Dipisah sebagai partial agar dapat dirender dan diuji berdiri sendiri.
 *
 * @var list<array<string, mixed>> $revisions
 * @var array<string, mixed>       $transaction
 * @var bool                       $isRevisable
 */

$isRevisable = $isRevisable ?? false;

// Panel muncul bila ada riwayatnya ATAU bila schedule ini masih boleh
// dikoreksi. Menyembunyikannya saat belum pernah direvisi akan membuat
// kemampuan itu tidak dapat ditemukan siapa pun.
if (empty($revisions) && ! $isRevisable) {
    return;
}

$fmt = static function (?string $value): string {
    $trimmed = rtrim(rtrim((string) $value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};
?>

<div class="row">
    <div class="col-md-12">
        <div class="card border-primary">
            <div class="card-header">
                <h4 class="card-title d-inline">Riwayat Revisi</h4>
                <span class="badge badge-primary ml-2"><?= count($revisions) ?></span>
            </div>
            <div class="card-body">
                <p class="text-muted" style="font-size:12px;">
                    Setiap koreksi membekukan versi sebelumnya apa adanya. Angka di bawah adalah
                    <strong>keadaan sebelum</strong> koreksi itu &mdash; bukan sesudahnya. Revisi 1
                    karena itu selalu berarti bentuk asli schedule ini.
                </p>

                <?php if (empty($revisions)): ?>
                    <p class="text-muted">Schedule ini belum pernah dikoreksi.</p>
                <?php endif ?>

                <?php foreach ($revisions as $revision): ?>
                    <div class="mb-3">
                        <h6 class="mb-1">
                            <span class="badge badge-secondary">Rev <?= (int) $revision['revision'] ?></span>
                            <span class="text-muted" style="font-size:12px;">
                                dibekukan <?= esc($revision['created_at']) ?>
                                <?php if (! empty($revision['created_by_name'])): ?>
                                    oleh <?= esc($revision['created_by_name']) ?>
                                <?php endif ?>
                            </span>
                        </h6>

                        <p class="mb-1" style="font-size:12px;">
                            <strong>Alasan:</strong> <?= esc($revision['reason']) ?>
                        </p>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Kode</th>
                                        <th>Produk</th>
                                        <th class="text-right">Qty saat itu</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($revision['details'] as $line): ?>
                                    <tr>
                                        <td><?= esc($line['code'] ?? '-') ?></td>
                                        <td><?= esc($line['product_name'] ?? $line['product_code'] ?? '-') ?></td>
                                        <td class="text-right"><strong><?= $fmt($line['qty']) ?></strong></td>
                                        <td><?= esc($line['description'] ?? '-') ?></td>
                                    </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach ?>

                <?php if ($isRevisable && user_permission('transactions.edit')): ?>
                    <hr>
                    <h6>Koreksi Schedule</h6>
                    <p class="text-muted" style="font-size:12px;">
                        Keadaan sekarang akan dibekukan lebih dulu sebagai
                        <strong>Rev <?= count($revisions) + 1 ?></strong>. Isi hanya baris yang
                        berubah &mdash; yang dikosongkan dibiarkan apa adanya.
                    </p>

                    <form action="<?= base_url('transactions/revise/' . (int) $transaction['id']) ?>" method="post">
                        <?= csrf_field() ?>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Kode</th>
                                        <th>Produk</th>
                                        <th class="text-right">Qty sekarang</th>
                                        <th style="width:150px;">Qty baru</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (($transaction['details'] ?? []) as $line): ?>
                                    <tr>
                                        <td><?= esc($line['code'] ?? '-') ?></td>
                                        <td><?= esc($line['product_name'] ?? $line['product_code'] ?? '-') ?></td>
                                        <td class="text-right"><?= $fmt($line['qty'] ?? '0') ?></td>
                                        <td>
                                            <?php // Kuantitas schedule dicatat dalam satuan utuh. ?>
                                            <input type="number" step="1" min="1"
                                                   class="form-control form-control-sm"
                                                   name="qty[<?= (int) $line['id'] ?>]"
                                                   placeholder="<?= $fmt($line['qty'] ?? '0') ?>">
                                        </td>
                                    </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="form-group">
                            <label>Alasan koreksi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="reason" required maxlength="255"
                                   placeholder="mis. order dikurangi pembeli">
                            <small class="form-text text-muted">
                                Koreksi tanpa alasan tidak dapat dibedakan dari salah ketik yang kedua.
                            </small>
                        </div>

                        <button type="submit" class="btn btn-primary"
                                onclick="return confirm('Versi sekarang akan dibekukan dan tidak dapat diubah lagi. Lanjutkan?')">
                            Bekukan &amp; Terapkan Koreksi
                        </button>
                    </form>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>
