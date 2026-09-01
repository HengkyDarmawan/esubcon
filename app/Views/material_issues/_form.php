<?php
/**
 * Isian pengeluaran material (AUDIT_AND_REFACTOR.md §42, §80, §117).
 *
 * Inti layar ini adalah **dua kolom yang berbeda**: usulan BOM dan jumlah yang
 * benar-benar dikeluarkan. Selama keduanya disamakan di muka — seperti yang
 * dilakukan pemotongan otomatis — selisihnya tidak pernah lahir, dan analisis
 * pemakaian material (§44, §93) tidak punya bahan sama sekali.
 *
 * Stok yang ada ikut ditampilkan supaya kekurangannya terlihat SEBELUM disimpan,
 * bukan sebagai penolakan setelahnya (§112).
 *
 * Dipisah sebagai partial agar dapat dirender dan diuji berdiri sendiri —
 * halaman penuhnya meng-`extend` layout dashboard.
 *
 * @var list<array<string, mixed>> $recommendation
 * @var list<array<string, mixed>> $transactions
 * @var int                        $subconId
 */

$fmt = static function (?string $value): string {
    $trimmed = rtrim(rtrim((string) $value, '0'), '.');

    return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
};
?>

<div class="card">
    <div class="card-header">
        <h4 class="card-title">Material yang Dikeluarkan</h4>
    </div>
    <div class="card-body">
        <?php if (empty($recommendation)): ?>
            <p class="text-muted mb-0">
                Pilih subcon, produk, dan jumlah produksi di atas, lalu muat usulannya.
                Usulan disusun dari BOM yang berlaku &mdash; ia <strong>saran</strong>, bukan angka
                yang langsung dipotong dari stok.
            </p>
        <?php else: ?>
        <form action="<?= route_to('material_issues.store') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="subcon_id" value="<?= (int) $subconId ?>">

            <div class="form-row">
                <div class="col-md-6 form-group">
                    <label>Schedule (opsional)</label>
                    <select class="form-control" name="transaction_id">
                        <option value="">Tanpa schedule</option>
                        <?php foreach ($transactions as $transaction): ?>
                            <option value="<?= (int) $transaction['id'] ?>">
                                <?= esc($transaction['code']) ?> &mdash; <?= esc($transaction['name_sj'] ?? '-') ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label>Catatan</label>
                    <input type="text" class="form-control" name="note" maxlength="255">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>Kode</th>
                            <th>Material</th>
                            <th class="text-right">Usulan BOM</th>
                            <th class="text-right">Stok Ada</th>
                            <th style="width:150px;">Dikeluarkan</th>
                            <th style="width:220px;">Alasan bila berbeda</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recommendation as $row): ?>
                            <?php
                                $short = bccomp(
                                    (string) $row['on_hand'],
                                    (string) $row['recommended_qty'],
                                    6,
                                ) < 0;
                            ?>
                            <tr>
                                <td><?= esc($row['material_code'] ?? '-') ?></td>
                                <td><?= esc($row['material_name'] ?? '-') ?></td>
                                <td class="text-right">
                                    <?= esc($fmt($row['recommended_qty'])) ?>
                                    <?= esc($row['unit_name'] ?? '') ?>
                                    <input type="hidden" name="recommended_qty[<?= (int) $row['material_id'] ?>]"
                                           value="<?= esc($row['recommended_qty']) ?>">
                                </td>
                                <td class="text-right">
                                    <?php // §112: kekurangan terlihat sebelum disimpan, bukan sesudah ditolak. ?>
                                    <?php if ($short): ?>
                                        <span class="badge badge-danger"><?= esc($fmt($row['on_hand'])) ?></span>
                                    <?php else: ?>
                                        <?= esc($fmt($row['on_hand'])) ?>
                                    <?php endif ?>
                                </td>
                                <td>
                                    <input type="number" step="any" min="0"
                                           class="form-control form-control-sm"
                                           name="issued_qty[<?= (int) $row['material_id'] ?>]"
                                           value="<?= esc($fmt($row['recommended_qty'])) ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="variance_reason[<?= (int) $row['material_id'] ?>]"
                                           placeholder="mis. bahan tambahan, sisa gulungan">
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>

            <p class="text-muted" style="font-size:12px;">
                Angka <strong>Dikeluarkan</strong> boleh berbeda dari usulan &mdash; justru selisihnya
                yang ingin diketahui. Keduanya disimpan berdampingan, sehingga pertanyaan
                &ldquo;kenapa pemakaiannya berbeda dari rencana?&rdquo; dapat dijawab oleh data (§44).
                <br>
                Material yang keluar berlebih <strong>tidak</strong> diperbaiki dengan menyunting
                angka ini kelak; sisanya dicatat sebagai <em>pengembalian</em> tersendiri, agar fakta
                bahwa material itu sempat keluar tidak terhapus (§43).
            </p>

            <button type="submit" class="btn btn-primary">Catat Pengeluaran</button>
        </form>
        <?php endif ?>
    </div>
</div>
