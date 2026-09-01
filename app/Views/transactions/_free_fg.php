<?php
/**
 * Barang jadi yang belum dijanjikan ke schedule mana pun — "Free FG"
 * (AUDIT_AND_REFACTOR.md §52, §53, §23).
 *
 * §52 menyatakan produksi berlebih **tidak dibuang**: lima unit di atas target
 * menjadi Free FG, dan §53 membolehkannya memenuhi schedule lain.
 *
 * Secara struktur hal itu sudah mungkin sejak dulu — stok FG milik pasangan
 * (produk, subcon), tidak terkunci ke satu schedule. Yang tidak pernah ada
 * adalah **angkanya**. Selama pertanyaan "berapa yang belum dijanjikan ke siapa
 * pun?" tidak terjawab, kelebihan produksi tampak sama saja dengan barang yang
 * sudah ada pemiliknya, dan §53 tidak dapat dijalankan dengan sadar.
 *
 * Dipisah sebagai partial agar dapat dirender dan diuji berdiri sendiri.
 *
 * @var list<array<string, mixed>> $freeFg
 */

if (empty($freeFg)) {
    return;
}

$fmt = static function (?string $value): string {
    $trimmed = rtrim(rtrim((string) $value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};
?>

<div class="row">
    <div class="col-md-12">
        <div class="card border-info">
            <div class="card-header">
                <h4 class="card-title d-inline">Barang Jadi Bebas</h4>
                <span class="badge badge-info ml-2"><?= count($freeFg) ?></span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-right">Ada di gudang</th>
                                <th class="text-right">Terikat schedule</th>
                                <th class="text-right">Bebas</th>
                                <th>Satuan</th>
                                <th>Masih menunggu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($freeFg as $row): ?>
                            <tr>
                                <td>
                                    <?= esc($row['code']) ?>
                                    <span class="text-muted">&mdash; <?= esc($row['name']) ?></span>
                                </td>
                                <td class="text-right"><?= $fmt($row['on_hand']) ?></td>
                                <td class="text-right"><?= $fmt($row['committed']) ?></td>
                                <td class="text-right">
                                    <span class="badge badge-info"><?= $fmt($row['free']) ?></span>
                                </td>
                                <td><?= esc($row['unit_name'] ?? '') ?></td>
                                <td>
                                    <?php if (empty($row['commitments'])): ?>
                                        <span class="text-muted">tidak ada</span>
                                    <?php else: ?>
                                        <?php foreach ($row['commitments'] as $commitment): ?>
                                            <span class="badge badge-light">
                                                <?= esc($commitment['transaction_code'] ?? '-') ?>:
                                                <?= $fmt($commitment['outstanding']) ?>
                                            </span>
                                        <?php endforeach ?>
                                    <?php endif ?>
                                </td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

                <p class="text-muted mb-0" style="font-size:12px;">
                    <strong>Terikat</strong> adalah sisa target schedule yang masih terbuka, dihitung
                    dari yang sudah <em>diterima baik</em> IRC &mdash; bukan yang dikirim, dan bukan
                    pula yang diterima lalu ditolak (§56, §57).
                    <br>
                    Yang <strong>bebas</strong> boleh dipakai memenuhi schedule lain (§53). Asal-usul
                    produksinya tetap tertelusur; rujukan asal bukan penguncian stok.
                </p>
            </div>
        </div>
    </div>
</div>
