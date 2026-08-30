<?php
/**
 * Rantai dokumen sebagai pohon (AUDIT_AND_REFACTOR.md §65, §110).
 *
 * §65 menggambarkannya sebagai rantai yang bercabang dan bertemu kembali:
 * beberapa PO menuju satu surat jalan, lalu satu GR, lalu produksi. Karena itu
 * yang ditampilkan adalah pohon berjenjang, bukan daftar datar — kedalamannya
 * yang menunjukkan mana yang lahir dari mana.
 *
 * §110: yang ditampilkan NOMOR dokumen, bukan id internal. Dan tiap nomor dapat
 * diklik untuk menelusuri dari sana — §65 memintanya secara khusus.
 *
 * Dipisah sebagai partial karena ia memanggil dirinya sendiri untuk anak-anaknya.
 *
 * @var list<array<string, mixed>> $nodes
 * @var int                        $level
 */

$level = $level ?? 0;
?>

<ul class="list-unstyled mb-0" style="margin-left: <?= $level * 18 ?>px;">
    <?php foreach ($nodes as $node): ?>
        <li class="mb-1">
            <span class="text-muted">&#8627;</span>
            <span class="badge badge-light"><?= esc($node['label']) ?></span>
            <a href="<?= base_url('dashboard/audit-logs/trace') ?>?type=<?= esc($node['type']) ?>&id=<?= (int) $node['id'] ?>">
                <strong><?= esc($node['code'] ?? '(tanpa nomor)') ?></strong>
            </a>
            <span class="text-muted" style="font-size:11px;"><?= esc($node['relation']) ?></span>

            <?php if (! empty($node['children'])): ?>
                <?= $this->include('audit_logs/_trace_tree', ['nodes' => $node['children'], 'level' => $level + 1]) ?>
            <?php endif ?>
        </li>
    <?php endforeach ?>
</ul>
