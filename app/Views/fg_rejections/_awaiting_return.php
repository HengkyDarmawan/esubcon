<?php
/**
 * Barang tolak yang menunggu diterbitkan returnya (§58, §64).
 *
 * Keputusan "dikembalikan ke subcon" dan "perbaikan" TIDAK memindahkan barangnya
 * saat itu juga: barangnya masih di gudang IRC, dan memindahkannya ketika
 * niatnya dicatat berarti mengklaim pengiriman yang belum terjadi.
 *
 * Panel ini yang membuat langkah berikutnya terlihat. Tanpanya keputusan itu
 * berhenti sebagai niat — barangnya keluar dari layar karantina, tidak pernah
 * masuk retur, dan mengendap tanpa satu pun layar yang menyebutnya.
 *
 * Satu retur boleh memuat beberapa barang tolak sekaligus, termasuk dari
 * transaksi yang berbeda (§64) — asalkan subcon tujuannya sama, karena satu
 * surat jalan hanya menuju satu alamat.
 *
 * @var list<array<string, mixed>> $awaitingReturn
 */

if (empty($awaitingReturn)) {
    return;
}

$fmt = static function (?string $value): string {
    $trimmed = rtrim(rtrim((string) $value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};

// Dikelompokkan per subcon tujuan: satu retur = satu surat jalan = satu alamat.
$bySubcon = [];

foreach ($awaitingReturn as $row) {
    $bySubcon[(string) ($row['subcon_name'] ?? 'Tanpa subcon')][] = $row;
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card border-warning">
            <div class="card-header">
                <h4 class="card-title d-inline">Menunggu Diterbitkan Returnya</h4>
                <span class="badge badge-warning ml-2"><?= count($awaitingReturn) ?></span>
            </div>
            <div class="card-body">
                <p class="text-muted" style="font-size:12px;">
                    Barang di bawah sudah diputuskan kembali ke subcon, tetapi <strong>masih ada di
                    gudang IRC</strong> &mdash; tercatat sebagai karantina. Ia baru benar-benar berpindah
                    ketika returnya diterbitkan dan dikonfirmasi, lengkap dengan surat jalan dan bukti
                    terimanya.
                </p>

                <?php foreach ($bySubcon as $subconName => $rows): ?>
                    <form action="<?= route_to('retur.from-rejections') ?>" method="post" class="mb-4">
                        <?= csrf_field() ?>

                        <h6 class="mt-2">Kepada: <?= esc($subconName) ?></h6>

                        <div class="table-responsive">
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr>
                                        <th style="width:40px;"></th>
                                        <th>Surat Jalan</th>
                                        <th>Transaksi</th>
                                        <th>Produk</th>
                                        <th class="text-right">Qty</th>
                                        <th>Keputusan</th>
                                        <th>Alasan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" name="rejection_ids[]" value="<?= (int) $row['id'] ?>" checked>
                                        </td>
                                        <td><?= esc($row['delivery_code'] ?? '-') ?></td>
                                        <td><?= esc($row['transaction_id'] ?? '-') ?></td>
                                        <td><?= esc($row['product_code'] ?? '-') ?></td>
                                        <td class="text-right"><strong><?= $fmt($row['qty']) ?></strong></td>
                                        <td>
                                            <?= esc(\App\Enums\FgRejectionDisposition::from((string) $row['disposition'])->label()) ?>
                                        </td>
                                        <td><?= esc($row['reason'] ?? '-') ?></td>
                                    </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="form-row align-items-center">
                            <div class="col-md-8">
                                <input type="text" name="notes" class="form-control form-control-sm"
                                       placeholder="Catatan retur (opsional)">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-sm btn-warning btn-block">
                                    <i class="fa fa-truck"></i> Terbitkan Retur &amp; Surat Jalan
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>
