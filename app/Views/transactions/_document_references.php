<?php
/**
 * Panel referensi dokumen (AUDIT_AND_REFACTOR.md §63, §65, §92, §110).
 *
 * §92 meminta setiap dokumen menampilkan rujukan hulunya, dan §110 meminta
 * nomor dokumen yang ditampilkan — bukan id internal.
 *
 * Panel ini sengaja menampilkan rujukan LANGSUNG saja. §92 menutupnya dengan
 * catatan yang jelas: jangan menjejali dokumen dengan seluruh rantainya;
 * rujukan langsung sudah cukup, sementara graf lengkapnya menjadi urusan layar
 * telusur tersendiri.
 *
 * @var array{root: array, upstream: list<array>, downstream: list<array>} $trace
 */

if (empty($trace['upstream']) && empty($trace['downstream'])) {
    return;
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title d-inline">Referensi Dokumen</h4>
                <span class="text-muted ml-2" style="font-size:12px;">
                    <?= esc($trace['root']['label']) ?>
                    <strong><?= esc($trace['root']['code'] ?? '(tanpa nomor)') ?></strong>
                </span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Berasal dari</h6>
                        <?php if (empty($trace['upstream'])): ?>
                            <p class="text-muted mb-0">&mdash;</p>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($trace['upstream'] as $node): ?>
                                    <li class="mb-1">
                                        <span class="badge badge-light"><?= esc($node['label']) ?></span>
                                        <strong><?= esc($node['code'] ?? '(tanpa nomor)') ?></strong>
                                    </li>
                                <?php endforeach ?>
                            </ul>
                        <?php endif ?>
                    </div>

                    <div class="col-md-6">
                        <h6 class="text-muted">Melahirkan</h6>
                        <?php if (empty($trace['downstream'])): ?>
                            <p class="text-muted mb-0">&mdash;</p>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($trace['downstream'] as $node): ?>
                                    <li class="mb-1">
                                        <span class="badge badge-light"><?= esc($node['label']) ?></span>
                                        <strong><?= esc($node['code'] ?? '(tanpa nomor)') ?></strong>
                                    </li>
                                <?php endforeach ?>
                            </ul>
                        <?php endif ?>
                    </div>
                </div>

                <?php if (count($trace['upstream']) > 1): ?>
                <p class="text-muted mb-0 mt-3" style="font-size:12px;">
                    Dokumen ini lahir dari <?= count($trace['upstream']) ?> dokumen hulu sekaligus.
                    Kolom rujukan tunggal tidak dapat menyatakannya, dan sebelumnya justru dikosongkan
                    dalam keadaan seperti ini.
                </p>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>
