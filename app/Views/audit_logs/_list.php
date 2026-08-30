<?php
/**
 * Daftar jejak audit (AUDIT_AND_REFACTOR.md §69).
 *
 * Kolom "Berubah" menampilkan NAMA kolom yang berubah, bukan seluruh potretnya.
 * §69 menyimpan `changed_fields` terpisah justru untuk itu: jejak yang menuntut
 * pembacanya membandingkan dua dokumen JSON akan berhenti dibaca.
 *
 * Dipisah sebagai partial agar dapat dirender dan diuji berdiri sendiri.
 *
 * @var list<array<string, mixed>> $rows
 * @var int                        $total
 */
?>

<div class="card">
    <div class="card-header">
        <h4 class="card-title d-inline">Jejak Perubahan</h4>
        <span class="badge badge-secondary ml-2"><?= (int) $total ?></span>
    </div>
    <div class="card-body">
        <?php if (empty($rows)): ?>
            <p class="text-muted mb-0">
                Tidak ada jejak yang cocok dengan penyaringnya. Kosong di sini berarti tidak ada
                yang tercatat &mdash; bukan bahwa perubahannya tidak terjadi.
            </p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pelaku</th>
                        <th>Aksi</th>
                        <th>Objek</th>
                        <th>Dokumen</th>
                        <th>Berubah</th>
                        <th>Alasan</th>
                        <th style="width:90px;"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= esc($row['created_at']) ?></td>
                        <td><?= esc($row['user_name'] ?? '(sistem)') ?></td>
                        <td><span class="badge badge-light"><?= esc($row['action']) ?></span></td>
                        <td>
                            <?= esc($row['entity_type']) ?>
                            <?php if ($row['entity_id'] !== null): ?>
                                <span class="text-muted">#<?= (int) $row['entity_id'] ?></span>
                            <?php endif ?>
                        </td>
                        <td><?= esc($row['document_code'] ?? '-') ?></td>
                        <td>
                            <?php if (empty($row['changed_fields'])): ?>
                                <span class="text-muted">&mdash;</span>
                            <?php else: ?>
                                <?php foreach (array_keys($row['changed_fields']) as $field): ?>
                                    <span class="badge badge-warning"><?= esc($field) ?></span>
                                <?php endforeach ?>
                            <?php endif ?>
                        </td>
                        <td><?= esc($row['reason'] ?? '-') ?></td>
                        <td>
                            <a class="btn btn-sm btn-info"
                               href="<?= base_url('dashboard/audit-logs/' . (int) $row['id']) ?>">
                                Rincian
                            </a>
                        </td>
                    </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php endif ?>
    </div>
</div>
