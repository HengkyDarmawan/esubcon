<?php
/**
 * Konsumsi material satu pengeluaran, beserta selisihnya
 * (AUDIT_AND_REFACTOR.md §43, §44, §93).
 *
 * Empat angka yang sengaja dipisahkan, karena masing-masing menjawab pertanyaan
 * yang berbeda:
 *
 *     Usulan BOM   apa yang direncanakan
 *     Dikeluarkan  apa yang benar-benar keluar dari gudang
 *     Dikembalikan sisa yang pulang (§43)
 *     Terpakai     dikeluarkan dikurangi dikembalikan
 *
 * §44 menegaskan "Terpakai" TIDAK boleh diturunkan dari jumlah barang jadi:
 * barang yang ditolak QC tetap sudah memakan bahan. Menghitungnya dari hasil
 * akan membuat pemakaian tampak lebih hemat justru ketika produksinya paling
 * banyak gagal.
 *
 * Dipisah sebagai partial agar dapat dirender dan diuji berdiri sendiri.
 *
 * @var list<array<string, mixed>> $consumption
 * @var array<string, mixed>       $issue
 */

$fmt = static function (?string $value): string {
    if ($value === null) {
        return '-';
    }

    $trimmed = rtrim(rtrim($value, '0'), '.');

    return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
};
?>

<div class="table-responsive">
    <table class="table table-bordered">
        <thead class="thead-light">
            <tr>
                <th>Material</th>
                <th class="text-right">Usulan BOM</th>
                <th class="text-right">Dikeluarkan</th>
                <th class="text-right">Dikembalikan</th>
                <th class="text-right">Terpakai</th>
                <th class="text-right">Selisih thd Usulan</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($consumption as $row): ?>
            <tr>
                <td><?= esc($row['material_code'] ?? '-') ?></td>
                <td class="text-right"><?= esc($fmt($row['recommended'])) ?></td>
                <td class="text-right"><?= esc($fmt($row['issued'])) ?></td>
                <td class="text-right"><?= esc($fmt($row['returned'])) ?></td>
                <td class="text-right"><strong><?= esc($fmt($row['consumed'])) ?></strong></td>
                <td class="text-right">
                    <?php
                        // Selisih yang belum diketahui tetap ditulis "-", bukan 0:
                        // nol berarti sudah dihitung dan memang sama (§149).
                        $variance = $row['variance'];
                    ?>
                    <?php if ($variance === null): ?>
                        <span class="text-muted">-</span>
                    <?php elseif (bccomp($variance, '0', 6) > 0): ?>
                        <span class="badge badge-warning">+<?= esc($fmt($variance)) ?></span>
                    <?php elseif (bccomp($variance, '0', 6) < 0): ?>
                        <span class="badge badge-info"><?= esc($fmt($variance)) ?></span>
                    <?php else: ?>
                        <?= esc($fmt($variance)) ?>
                    <?php endif ?>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>

<p class="text-muted mb-0" style="font-size:12px;">
    <strong>Terpakai</strong> dihitung dari yang dikeluarkan dikurangi yang dikembalikan &mdash;
    bukan diturunkan dari jumlah barang jadi. Barang yang ditolak QC tetap sudah memakan bahan (§44).
</p>
