<?php
/**
 * Pengeluaran material produksi: usulan vs kejadian (§42, §43, §44, §80, §117).
 *
 * §117 meminta layar produksi menampilkan "Recommended Material Issue" dan
 * "Actual Material Issue" berdampingan. Keduanya berdampingan bukan demi
 * kelengkapan — §42 memisahkan BOM (rencana) dari issue (kejadian), dan
 * perbedaan itu hanya terlihat bila keduanya ada di baris yang sama.
 *
 * §44 ditegaskan di catatan bawah: konsumsi TIDAK diturunkan dari jumlah barang
 * jadi. Barang yang di-reject tetap sudah memakan bahan.
 *
 * @var list<array<string, mixed>> $consumption
 * @var list<array<string, mixed>> $issues
 */

if (empty($issues)) {
    return;
}

$fmt = static function (?string $value): string {
    if ($value === null) {
        return '-';
    }

    $trimmed = rtrim(rtrim($value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};

$hasVariance = array_filter(
    $consumption,
    static fn (array $r): bool => $r['variance'] !== null && bccomp($r['variance'], '0', 6) !== 0,
);
$hasReturn = array_filter($consumption, static fn (array $r): bool => bccomp($r['returned'], '0', 6) > 0);
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title d-inline">Pengeluaran Material Produksi</h4>
                <?php if ($hasVariance !== []): ?>
                    <span class="badge badge-warning ml-2">
                        <?= count($hasVariance) ?> berbeda dari usulan BOM
                    </span>
                <?php endif ?>
                <?php if ($hasReturn !== []): ?>
                    <span class="badge badge-info ml-2"><?= count($hasReturn) ?> ada pengembalian</span>
                <?php endif ?>
            </div>
            <div class="card-body">
                <p class="text-muted" style="font-size:12px;">
                    Dokumen pengeluaran:
                    <?php foreach ($issues as $issue): ?>
                        <strong><?= esc($issue['code']) ?></strong>
                        <span class="text-muted">(<?= esc($issue['issue_date']) ?>)</span>
                    <?php endforeach ?>
                </p>

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th class="text-right">Usulan BOM</th>
                                <th class="text-right">Dikeluarkan</th>
                                <th class="text-right">Selisih</th>
                                <th class="text-right">Dikembalikan</th>
                                <th class="text-right">Konsumsi Bersih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($consumption as $row): ?>
                            <?php $differs = $row['variance'] !== null && bccomp($row['variance'], '0', 6) !== 0 ?>
                            <tr class="<?= $differs ? 'table-warning' : '' ?>">
                                <td><?= esc($row['material_code'] ?? '-') ?></td>
                                <td class="text-right text-muted"><?= $fmt($row['recommended']) ?></td>
                                <td class="text-right"><?= $fmt($row['issued']) ?></td>
                                <td class="text-right">
                                    <?php if ($differs): ?>
                                        <strong><?= $fmt($row['variance']) ?></strong>
                                    <?php else: ?>
                                        <?= $fmt($row['variance']) ?>
                                    <?php endif ?>
                                </td>
                                <td class="text-right"><?= $fmt($row['returned']) ?></td>
                                <td class="text-right"><strong><?= $fmt($row['consumed']) ?></strong></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

                <p class="text-muted mb-0" style="font-size:12px;">
                    <strong>Usulan BOM</strong> adalah rencana; <strong>Dikeluarkan</strong> adalah yang
                    benar-benar terjadi. Konsumsi bersih = dikeluarkan &minus; dikembalikan, dan
                    <em>tidak</em> dihitung dari jumlah barang jadi &mdash; barang yang di-reject tetap
                    sudah memakan bahan.
                </p>
            </div>
        </div>
    </div>
</div>
