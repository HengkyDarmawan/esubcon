<?php
/**
 * Panel perencanaan material, selisih penerimaan, dan sisa kewajiban.
 *
 * AUDIT_AND_REFACTOR.md §22–§25, §112, §116.
 *
 * §112 memberi satu larangan yang tegas: jangan menampilkan "STOK CUKUP" bila
 * yang membuatnya cukup hanya barang yang masih dalam perjalanan. Karena itu
 * ketujuh angkanya ditampilkan terpisah dan statusnya dibedakan menjadi tiga,
 * bukan dua — CUKUP tidak sama dengan CUKUP SETELAH KIRIMAN.
 *
 * Angka yang belum dapat dihitung ditampilkan "?" dan diberi keterangan, bukan
 * diisi nol: nol akan terbaca sebagai "tidak ada masalah" (§149).
 *
 * @var list<array<string, mixed>> $planning
 * @var list<array<string, mixed>> $variances
 * @var list<array<string, mixed>> $outstanding
 */

$fmt = static function (?string $value): string {
    if ($value === null) {
        return '<span class="text-muted" title="Belum dapat dihitung">?</span>';
    }

    $trimmed = rtrim(rtrim($value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};

$statusBadge = static function (string $status): string {
    return match ($status) {
        'CUKUP'                  => '<span class="badge badge-success">Cukup</span>',
        'CUKUP_SETELAH_KIRIMAN'  => '<span class="badge badge-warning">Cukup setelah kiriman tiba</span>',
        'KURANG'                 => '<span class="badge badge-danger">Kurang</span>',
        default                  => '<span class="badge badge-secondary">Belum dapat dipastikan</span>',
    };
};

/**
 * §20: giliran schedule ini atas material yang diperebutkan.
 *
 * "Kurang" saja tidak cukup ketika dua schedule membutuhkan material yang sama:
 * keduanya akan melihat kekurangan, padahal stoknya cukup untuk salah satunya
 * secara utuh. Yang ditampilkan di sini adalah jawaban yang berbeda bagi tiap
 * penanya — apakah schedule INI kebagian, mengingat siapa yang di depannya.
 */
$priorityBadge = static function (?array $priority) use ($fmt): string {
    if ($priority === null) {
        // Belum ada reservasi atas material ini, jadi belum ada giliran —
        // berbeda dari "giliran terakhir", dan dikatakan apa adanya (§149).
        return '<span class="text-muted" title="Belum ada reservasi atas material ini">&mdash;</span>';
    }

    if ($priority['fully_covered']) {
        return $priority['ahead_in_queue'] === 0
            ? '<span class="badge badge-success">Giliran pertama</span>'
            : '<span class="badge badge-success">Kebagian penuh</span>';
    }

    return sprintf(
        '<span class="badge badge-danger" title="%d schedule lebih awal mengantre di depan">'
        . 'Kebagian %s dari %s</span>',
        $priority['ahead_in_queue'],
        $fmt($priority['covered']),
        $fmt($priority['reserved']),
    );
};

$openOutstanding = array_filter(
    $outstanding ?? [],
    static fn (array $r): bool => $r['comparable'] && bccomp($r['outstanding'], '0', 6) > 0,
);
$shortVariances = array_filter($variances ?? [], static fn (array $r): bool => $r['is_short']);
?>

<?php if (! empty($planning)): ?>
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title d-inline">Perencanaan Material</h4>
                <span class="text-muted ml-2" style="font-size:12px;">
                    Available = On Hand &minus; Reserved. Incoming belum dapat dipakai produksi.
                </span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th class="text-right">Kebutuhan</th>
                                <th class="text-right">On Hand</th>
                                <th class="text-right">Reserved</th>
                                <th class="text-right">Available</th>
                                <th class="text-right">Incoming</th>
                                <th class="text-right">Projected</th>
                                <th class="text-right">Kurang (fisik)</th>
                                <th class="text-right">Kurang (proyeksi)</th>
                                <th>Satuan</th>
                                <th>Status</th>
                                <?php // §20: giliran menurut tanggal schedule, bukan urutan klik. ?>
                                <th>Giliran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($planning as $row): ?>
                            <tr>
                                <td>
                                    <?= esc($row['material_code'] ?? '-') ?>
                                    <?php if (! empty($row['material_name'])): ?>
                                        <span class="text-muted">&mdash; <?= esc($row['material_name']) ?></span>
                                    <?php endif ?>
                                </td>
                                <td class="text-right"><?= $fmt($row['requirement']) ?></td>
                                <td class="text-right"><?= $fmt($row['on_hand']) ?></td>
                                <td class="text-right"><?= $fmt($row['reserved']) ?></td>
                                <td class="text-right"><strong><?= $fmt($row['available']) ?></strong></td>
                                <td class="text-right"><?= $fmt($row['incoming']) ?></td>
                                <td class="text-right"><?= $fmt($row['projected_available']) ?></td>
                                <td class="text-right"><?= $fmt($row['physical_shortage']) ?></td>
                                <td class="text-right"><?= $fmt($row['projected_shortage']) ?></td>
                                <td><?= esc($row['unit_name'] ?? '') ?></td>
                                <td><?= $statusBadge($row['status']) ?></td>
                                <td><?= $priorityBadge($row['priority'] ?? null) ?></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

                <p class="text-muted mb-0" style="font-size:12px;">
                    <strong>Reserved</strong> adalah komitmen ke transaksi lain, bukan penguncian fisik &mdash;
                    stoknya tetap satu tumpukan yang sama.
                    <strong>Incoming</strong> sudah dikirim tetapi belum diterima, sehingga menaikkan
                    <em>Projected</em> tanpa menaikkan <em>Available</em>.
                    Tanda <span class="text-muted">?</span> berarti angkanya belum dapat dihitung, bukan nol.
                    <br>
                    <strong>Giliran</strong> mengikuti §20: schedule bertanggal paling awal dilayani
                    lebih dulu, dengan nomor dokumen sebagai pemutus seri. Dua schedule yang berebut
                    material yang sama sama-sama terlihat kurang pada kolom <em>Kurang</em> &mdash;
                    kolom ini yang menyatakan siapa yang sebenarnya kebagian.
                </p>
            </div>
        </div>
    </div>
</div>
<?php endif ?>

<?php if (! empty($variances) || ! empty($outstanding)): ?>
<div class="row">
    <?php if (! empty($variances)): ?>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title d-inline">Selisih Penerimaan</h4>
                <?php if ($shortVariances !== []): ?>
                    <span class="badge badge-danger ml-2"><?= count($shortVariances) ?> baris kurang</span>
                <?php endif ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Surat Jalan</th>
                                <th>Material</th>
                                <th class="text-right">Dikirim</th>
                                <th class="text-right">Diterima</th>
                                <th class="text-right">Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($variances as $row): ?>
                            <tr class="<?= $row['is_short'] ? 'table-warning' : '' ?>">
                                <td><?= esc($row['delivery_code'] ?? '-') ?></td>
                                <td><?= esc($row['material_code'] ?? '-') ?></td>
                                <td class="text-right"><?= $fmt($row['shipped_base']) ?></td>
                                <td class="text-right"><?= $fmt($row['received_base']) ?></td>
                                <td class="text-right">
                                    <?php if (! $row['comparable']): ?>
                                        <span class="text-muted" title="Surat jalan ini belum menyatakan satuan kirimnya">?</span>
                                    <?php else: ?>
                                        <?= $fmt($row['variance']) ?>
                                    <?php endif ?>
                                </td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-muted mb-0" style="font-size:12px;">
                    Stok bertambah sebesar qty <em>diterima</em>, bukan qty dikirim. Selisihnya tetap
                    menjadi kewajiban yang belum terpenuhi.
                </p>
            </div>
        </div>
    </div>
    <?php endif ?>

    <?php if (! empty($outstanding)): ?>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title d-inline">Sisa Kewajiban Material</h4>
                <?php if ($openOutstanding !== []): ?>
                    <span class="badge badge-danger ml-2"><?= count($openOutstanding) ?> belum terpenuhi</span>
                <?php else: ?>
                    <span class="badge badge-success ml-2">Terpenuhi</span>
                <?php endif ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th class="text-right">Disetujui</th>
                                <th class="text-right">Diterima</th>
                                <th class="text-right">Sisa</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($outstanding as $row): ?>
                            <?php $isOpen = $row['comparable'] && bccomp($row['outstanding'], '0', 6) > 0 ?>
                            <tr class="<?= $isOpen ? 'table-warning' : '' ?>">
                                <td><?= esc($row['material_code'] ?? '-') ?></td>
                                <td class="text-right">
                                    <?= $fmt($row['approved_qty']) ?> <?= esc($row['approved_unit'] ?? '') ?>
                                </td>
                                <td class="text-right">
                                    <?= $fmt($row['received']) ?> <?= esc($row['base_unit_name'] ?? '') ?>
                                </td>
                                <td class="text-right">
                                    <?php if (! $row['comparable']): ?>
                                        <span class="text-muted" title="Satuan PO berbeda dari satuan gudang">?</span>
                                    <?php else: ?>
                                        <?= $fmt($row['outstanding']) ?>
                                    <?php endif ?>
                                </td>
                                <td>
                                    <?php if ($row['derived_status'] === 'FULFILLED'): ?>
                                        <span class="badge badge-success">Terpenuhi</span>
                                    <?php elseif ($row['derived_status'] === 'PARTIALLY_RECEIVED'): ?>
                                        <span class="badge badge-warning">Sebagian</span>
                                    <?php elseif ($row['derived_status'] === 'AWAITING_RECEIPT'): ?>
                                        <span class="badge badge-secondary">Belum diterima</span>
                                    <?php else: ?>
                                        <span class="badge badge-dark" title="Satuan PO berbeda dari satuan gudang">Satuan tidak sebanding</span>
                                    <?php endif ?>
                                </td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-muted mb-0" style="font-size:12px;">
                    Nilai komersial PO tidak ikut turun karena penerimaan kurang &mdash; material yang
                    belum datang tetap terutang.
                </p>
            </div>
        </div>
    </div>
    <?php endif ?>
</div>
<?php endif ?>
