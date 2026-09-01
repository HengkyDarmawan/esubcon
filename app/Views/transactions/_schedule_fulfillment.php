<?php
/**
 * Dashboard pemenuhan schedule (AUDIT_AND_REFACTOR.md §56, §57, §121).
 *
 * §121 menutup pasalnya dengan satu larangan yang tegas:
 *
 *   > Jangan menghitung penyelesaian hanya dari kuantitas yang dikirim.
 *
 * Layar ini karena itu memisahkan keempatnya — dikirim, diterima fisik,
 * diterima baik, ditolak — dan menghitung sisa kewajiban HANYA dari yang
 * diterima baik (§56).
 *
 * Perbedaan antara "dikirim" dan "diterima baik" itulah yang paling sering
 * disamakan, dan justru itu yang menentukan apakah subcon masih berutang.
 *
 * @var list<array<string, mixed>>       $fulfillment
 * @var \App\Enums\ScheduleLifecycle|null $lifecycle
 */

if (empty($fulfillment)) {
    return;
}

$lifecycle = $lifecycle ?? null;

$fmt = static function (?string $value): string {
    if ($value === null) {
        return '-';
    }

    $trimmed = rtrim(rtrim($value, '0'), '.');

    return esc($trimmed === '' || $trimmed === '-' ? '0' : $trimmed);
};

$open = array_filter($fulfillment, static fn (array $r): bool => bccomp($r['outstanding'], '0', 6) > 0);
$rejectedAny = array_filter($fulfillment, static fn (array $r): bool => bccomp($r['rejected'], '0', 6) > 0);
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title d-inline">Pemenuhan Schedule</h4>
                <?php if ($lifecycle !== null): ?>
                    <span class="badge <?= $lifecycle->badgeClass() ?> ml-2"><?= esc($lifecycle->label()) ?></span>
                <?php endif ?>
                <?php if ($open !== []): ?>
                    <span class="badge badge-warning ml-2"><?= count($open) ?> belum terpenuhi</span>
                <?php else: ?>
                    <span class="badge badge-success ml-2">Terpenuhi</span>
                <?php endif ?>
                <?php if ($rejectedAny !== []): ?>
                    <span class="badge badge-danger ml-2"><?= count($rejectedAny) ?> ada penolakan</span>
                <?php endif ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-right">Target Schedule</th>
                                <th class="text-right">Dikirim</th>
                                <th class="text-right">Diterima Fisik</th>
                                <th class="text-right">Diterima Baik</th>
                                <th class="text-right">Ditolak</th>
                                <th class="text-right">Outstanding</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fulfillment as $row): ?>
                            <?php $isOpen = bccomp($row['outstanding'], '0', 6) > 0 ?>
                            <tr class="<?= $isOpen ? 'table-warning' : '' ?>">
                                <td><?= esc($row['product_code'] ?? '-') ?></td>
                                <td class="text-right"><?= $fmt($row['scheduled']) ?></td>
                                <td class="text-right text-muted"><?= $fmt($row['shipped']) ?></td>
                                <td class="text-right text-muted"><?= $fmt($row['received']) ?></td>
                                <td class="text-right"><strong><?= $fmt($row['accepted']) ?></strong></td>
                                <td class="text-right">
                                    <?php if (bccomp($row['rejected'], '0', 6) > 0): ?>
                                        <strong class="text-danger"><?= $fmt($row['rejected']) ?></strong>
                                    <?php else: ?>
                                        <?= $fmt($row['rejected']) ?>
                                    <?php endif ?>
                                </td>
                                <td class="text-right"><strong><?= $fmt($row['outstanding']) ?></strong></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

                <p class="text-muted mb-0" style="font-size:12px;">
                    Outstanding dihitung dari <strong>Diterima Baik</strong>, bukan dari yang dikirim maupun
                    yang diterima fisik. Barang yang ditolak tidak memenuhi schedule &mdash; kewajibannya
                    tetap ada.
                </p>
            </div>
        </div>
    </div>
</div>
