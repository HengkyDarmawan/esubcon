<?php
/**
 * Tabel persetujuan permintaan material (§33, §114).
 *
 * Dipisah sebagai partial supaya dapat dirender dan diuji berdiri sendiri —
 * halaman penuhnya meng-`extend` layout dashboard, yang tidak dapat dirender
 * di luar konteks request.
 *
 * Aturan terpenting di berkas ini: kolom "Diminta" TIDAK PERNAH menjadi isian.
 * Begitu ia dapat disunting, MOQ dapat menghapus jejak permintaan aslinya lewat
 * form — tanpa service tahu apa-apa (§33).
 *
 * @var array<string, mixed> $request
 * @var bool                 $canApprove
 */
$fmt = static function (string|null $value): string {
    if ($value === null) {
        return '-';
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
                    <th class="text-right">Saran Sistem</th>
                    <th class="text-right">Diminta</th>
                    <th class="text-right" style="width:150px;">Disetujui</th>
                    <th class="text-right">Selisih</th>
                    <th style="width:200px;">Alasan</th>
                    <th>Asal Schedule</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($request['items'] as $item): ?>
                <?php
                    $difference = $item['moq_difference'];
                    $hasDiff    = $difference !== null && bccomp($difference, '0', 6) !== 0;
                ?>
                <tr class="<?= $hasDiff ? 'table-warning' : '' ?>">
                    <td>
                        <?= esc($item['material_code'] ?? '-') ?>
                        <?php if (! empty($item['material_name'])): ?>
                            <span class="text-muted">&mdash; <?= esc($item['material_name']) ?></span>
                        <?php endif ?>
                        <?php if (db_bool($item['is_others_material'])): ?>
                            <span class="badge badge-light">Other Material</span>
                        <?php endif ?>
                    </td>

                    <td class="text-right text-muted"><?= $fmt($item['recommended_qty']) ?></td>

                    <!-- §33: yang diminta TIDAK PERNAH dapat disunting. -->
                    <td class="text-right"><strong><?= $fmt($item['requested_qty']) ?></strong></td>

                    <td class="text-right">
                        <?php if ($canApprove): ?>
                            <input type="number" step="0.000001" min="0"
                                   class="form-control form-control-sm text-right"
                                   name="approved_qty[<?= (int) $item['id'] ?>]"
                                   value="<?= esc($item['approved_qty'] ?? $item['requested_qty']) ?>">
                        <?php else: ?>
                            <?= $fmt($item['approved_qty']) ?>
                        <?php endif ?>
                    </td>

                    <td class="text-right">
                        <?php if ($hasDiff): ?>
                            <strong><?= $fmt($difference) ?></strong>
                        <?php else: ?>
                            <?= $fmt($difference) ?>
                        <?php endif ?>
                    </td>

                    <td>
                        <?php if ($canApprove): ?>
                            <input type="text" class="form-control form-control-sm"
                                   name="adjustment_reason[<?= (int) $item['id'] ?>]"
                                   value="<?= esc($item['adjustment_reason'] ?? '') ?>"
                                   placeholder="mis. MOQ">
                        <?php else: ?>
                            <?= esc($item['adjustment_reason'] ?? '-') ?>
                        <?php endif ?>
                    </td>

                    <td>
                        <?php if (empty($item['allocations'])): ?>
                            <span class="text-muted">&mdash;</span>
                        <?php else: ?>
                            <?php foreach ($item['allocations'] as $allocation): ?>
                                <div style="font-size:12px;">
                                    <?= esc($allocation['code'] ?? '-') ?>
                                    <span class="text-muted">(<?= $fmt($allocation['qty']) ?>)</span>
                                </div>
                            <?php endforeach ?>
                        <?php endif ?>
                    </td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <p class="text-muted mb-0" style="font-size:12px;">
        Kuantitas <strong>Diminta</strong> tidak pernah diubah oleh persetujuan &mdash; itulah
        satu-satunya bukti bahwa MOQ mengubah sesuatu. Perbedaan wajib disertai alasan.
        Asal schedule mencatat <em>kenapa</em> material diminta; ia tidak mengunci stoknya.
    </p>
