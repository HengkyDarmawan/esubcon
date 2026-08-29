<?php
/**
 * Tabel keputusan barang jadi yang ditolak (§58, §120).
 *
 * §58 melarang barang tolak diam-diam menjadi stok FG normal, dan meminta
 * keadaan karantina lebih dulu. Layar ini yang membuat keputusannya dapat
 * benar-benar diambil — karantina tanpa layar keputusan hanya menunda masalah,
 * bukan menyelesaikannya.
 *
 * Setiap pilihan punya akibat yang berbeda pada stok, dan akibat itu dinyatakan
 * di layar supaya operator tahu sebelum memilih, bukan sesudahnya:
 *
 *     Diterima dengan Penyimpangan  karantina -> baik, tetap di IRC
 *     Dimusnahkan                   karantina -> rusak, tetap di IRC
 *     Dikembalikan ke Subcon        tetap karantina sampai retur dikirim
 *     Perbaikan (Rework)            tetap karantina sampai retur dikirim
 *
 * Dua yang terakhir sengaja tidak memindahkan apa pun saat diputuskan: barangnya
 * masih di gudang IRC. Ia berpindah ketika returnya diterbitkan dan
 * dikonfirmasi — dan panel "Menunggu Diterbitkan Returnya" yang menagihnya.
 *
 * Dipisah sebagai partial agar dapat dirender dan diuji berdiri sendiri —
 * halaman penuhnya meng-`extend` layout dashboard.
 *
 * @var list<array<string, mixed>>                $quarantined
 * @var list<\App\Enums\FgRejectionDisposition>   $dispositions
 */

$fmt = static function (?string $value): string {
    $trimmed = rtrim(rtrim((string) $value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title d-inline">Menunggu Keputusan</h4>
                <span class="badge badge-danger ml-2"><?= count($quarantined) ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($quarantined)): ?>
                    <p class="text-muted mb-0">
                        Tidak ada barang jadi yang menunggu keputusan.
                    </p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Surat Jalan</th>
                                <th>Produk</th>
                                <th class="text-right">Qty Ditolak</th>
                                <th>Alasan Penolakan</th>
                                <th style="width:230px;">Keputusan</th>
                                <th style="width:220px;">Catatan</th>
                                <th style="width:110px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quarantined as $row): ?>
                            <tr>
                                <form action="<?= route('fg_rejections.decide', $row['id']) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <td><?= esc($row['delivery_code'] ?? '-') ?></td>
                                    <td><?= esc($row['product_code'] ?? '-') ?></td>
                                    <td class="text-right"><strong><?= $fmt($row['qty']) ?></strong></td>
                                    <td><?= esc($row['reason'] ?? '-') ?></td>
                                    <td>
                                        <select name="disposition" class="form-control form-control-sm" required>
                                            <option value="">-- Pilih Keputusan --</option>
                                            <?php foreach ($dispositions as $option): ?>
                                                <?php
                                                    $akibat = match (true) {
                                                        $option->addsToIrcStock()  => ' — karantina jadi stok baik',
                                                        $option->returnsToSubcon() => ' — menerbitkan retur ke subcon',
                                                        default                    => ' — karantina jadi barang rusak',
                                                    };
                                                ?>
                                                <option value="<?= esc($option->value) ?>">
                                                    <?= esc($option->label() . $akibat) ?>
                                                </option>
                                            <?php endforeach ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="reason" class="form-control form-control-sm"
                                               placeholder="opsional">
                                    </td>
                                    <td>
                                        <button type="submit" class="btn btn-sm btn-primary"
                                                onclick="return confirm('Keputusan ini tidak dapat diubah tanpa revisi. Lanjutkan?')">
                                            <i class="fa fa-check"></i> Putuskan
                                        </button>
                                    </td>
                                </form>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

                <p class="text-muted mb-0" style="font-size:12px;">
                    Barang ini <strong>tidak</strong> masuk stok FG normal dan <strong>tidak</strong> memenuhi
                    schedule; ia tercatat sebagai <strong>karantina</strong> di gudang IRC. Hanya
                    <em>Diterima dengan Penyimpangan</em> yang menjadikannya stok baik. <em>Dikembalikan ke
                    Subcon</em> dan <em>Perbaikan</em> belum memindahkan barangnya &mdash; returnya masih harus
                    diterbitkan. Keputusan yang sudah diambil hanya dapat diubah lewat revisi.
                </p>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>
