<?php
/**
 * Barang jadi yang ditolak dan menunggu keputusan (§57, §58, §120).
 *
 * §58 melarang barang tolak diam-diam masuk stok FG normal IRC, dan meminta
 * keadaan karantina lebih dulu. Karantina yang tidak terlihat di layar sama
 * saja dengan tidak ada — barangnya akan tertinggal tanpa ada yang memutuskan
 * nasibnya.
 *
 * Panel ini yang membuatnya terlihat. Keputusannya sendiri (§58: return,
 * rework, scrap, terima dengan penyimpangan) belum punya layar; untuk sekarang
 * lewat `FgReceiptService::decideDisposition()`.
 *
 * @var list<array<string, mixed>> $quarantined
 */

if (empty($quarantined)) {
    return;
}

$fmt = static function (?string $value): string {
    $trimmed = rtrim(rtrim((string) $value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};
?>

<div class="row">
    <div class="col-md-12">
        <div class="card border-danger">
            <div class="card-header">
                <h4 class="card-title d-inline">Barang Jadi Ditolak &mdash; Menunggu Keputusan</h4>
                <span class="badge badge-danger ml-2"><?= count($quarantined) ?></span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Surat Jalan</th>
                                <th>Produk</th>
                                <th class="text-right">Qty Ditolak</th>
                                <th>Alasan</th>
                                <th>Sejak</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quarantined as $row): ?>
                            <tr>
                                <td><?= esc($row['delivery_code'] ?? '-') ?></td>
                                <td><?= esc($row['product_code'] ?? '-') ?></td>
                                <td class="text-right"><strong><?= $fmt($row['qty']) ?></strong></td>
                                <td><?= esc($row['reason'] ?? '-') ?></td>
                                <td><?= esc($row['created_at'] ?? '-') ?></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

                <p class="text-muted mb-0" style="font-size:12px;">
                    Barang ini <strong>tidak</strong> masuk stok FG normal dan <strong>tidak</strong> memenuhi
                    schedule. Nasibnya perlu diputuskan &mdash; dikembalikan, diperbaiki, dimusnahkan, atau
                    diterima dengan penyimpangan. Hanya pilihan terakhir yang menambah stok IRC.
                </p>
            </div>
        </div>
    </div>
</div>
