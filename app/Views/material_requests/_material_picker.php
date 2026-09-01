<?php
/**
 * Tabel pemilihan material untuk permintaan (§22, §28, §112).
 *
 * Dipisah sebagai partial supaya dapat dirender dan diuji berdiri sendiri.
 *
 * §28 menempatkan keputusan pada subcon SETELAH ia melihat kebutuhan, stok,
 * reservasi, dan barang dalam perjalanan. Kelima angka §22 karena itu berada di
 * baris yang sama dengan kolom isiannya — bukan di layar lain, yang memaksa
 * operator mengingat angka sambil berpindah.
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
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>Material</th>
                    <th class="text-right">On Hand</th>
                    <th class="text-right">Reserved</th>
                    <th class="text-right">Available</th>
                    <th class="text-right">Incoming</th>
                    <th class="text-right">Projected</th>
                    <th>Satuan</th>
                    <th style="width:140px;">Diminta</th>
                    <th style="width:200px;">Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($materials)): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted">
                        Belum ada material terdaftar untuk perusahaan Anda.
                    </td>
                </tr>
                <?php endif ?>

                <?php foreach ($materials as $row): ?>
                <?php $id = (int) $row['main_product_detail_id'] ?>
                <tr>
                    <td>
                        <?= esc($row['code'] ?? '-') ?>
                        <?php if (! empty($row['name'])): ?>
                            <span class="text-muted">&mdash; <?= esc($row['name']) ?></span>
                        <?php endif ?>
                    </td>
                    <td class="text-right"><?= $fmt($row['on_hand']) ?></td>
                    <td class="text-right"><?= $fmt($row['reserved']) ?></td>
                    <td class="text-right"><strong><?= $fmt($row['available']) ?></strong></td>
                    <td class="text-right"><?= $fmt($row['incoming']) ?></td>
                    <td class="text-right"><?= $fmt($row['projected_available']) ?></td>
                    <td><?= esc($row['unit_name'] ?? '') ?></td>
                    <td>
                        <input type="number" step="0.000001" min="0"
                               class="form-control form-control-sm"
                               name="requested_qty[<?= $id ?>]"
                               placeholder="0">
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm"
                               name="item_note[<?= $id ?>]" placeholder="opsional">
                    </td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <p class="text-muted mb-0" style="font-size:12px;">
        <strong>Reserved</strong> adalah komitmen ke transaksi lain, bukan penguncian fisik &mdash;
        stoknya tetap satu tumpukan yang sama.
        Tanda <span class="text-muted">?</span> berarti angkanya belum dapat dihitung, bukan nol.
    </p>
