<?php
/**
 * Satu jejak audit, dengan nilai lama dan barunya berdampingan (§69).
 *
 * `changed_fields` ditampilkan lebih dulu karena itulah jawabannya; potret
 * lengkapnya menyusul untuk yang perlu memeriksa sendiri. Urutan sebaliknya
 * membuat orang harus membaca dua dokumen JSON sebelum sampai ke inti — dan
 * kebanyakan berhenti sebelum itu.
 *
 * Dipisah sebagai partial agar dapat dirender dan diuji berdiri sendiri.
 *
 * @var array<string, mixed> $entry
 */

$render = static function ($value): string {
    if ($value === null) {
        // NULL berarti kolomnya memang kosong saat itu — berbeda dari string
        // kosong, dan dibedakan supaya tidak terbaca sebagai "dihapus" (§149).
        return '<em class="text-muted">(kosong)</em>';
    }

    if (is_scalar($value)) {
        return esc((string) $value);
    }

    return '<code>' . esc(json_encode($value, JSON_UNESCAPED_UNICODE)) . '</code>';
};
?>

<div class="card">
    <div class="card-header">
        <h4 class="card-title d-inline"><?= esc($entry['action']) ?></h4>
        <span class="text-muted ml-2" style="font-size:12px;">
            <?= esc($entry['entity_type']) ?>
            <?php if ($entry['entity_id'] !== null): ?>#<?= (int) $entry['entity_id'] ?><?php endif ?>
            <?php if (! empty($entry['document_code'])): ?>
                &mdash; <strong><?= esc($entry['document_code']) ?></strong>
            <?php endif ?>
        </span>
    </div>
    <div class="card-body">
        <table class="table table-sm table-borderless mb-3" style="max-width:600px;">
            <tr><td width="160">Waktu</td><td>: <?= esc($entry['created_at']) ?></td></tr>
            <tr><td>Pelaku</td><td>: <?= esc($entry['user_name'] ?? '(sistem)') ?></td></tr>
            <tr><td>Perusahaan</td><td>: <?= esc($entry['subcon_name'] ?? '-') ?></td></tr>
            <tr><td>Alasan</td><td>: <?= esc($entry['reason'] ?? '-') ?></td></tr>
            <tr><td>Alamat IP</td><td>: <?= esc($entry['ip_address'] ?? '-') ?></td></tr>
        </table>

        <h6>Yang Berubah</h6>
        <?php if (empty($entry['changed_fields'])): ?>
            <p class="text-muted">
                Tidak ada kolom yang tercatat berubah &mdash; jejak ini mencatat kejadiannya,
                bukan perbandingan dua nilai.
            </p>
        <?php else: ?>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>Kolom</th>
                            <th>Dari</th>
                            <th>Menjadi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entry['changed_fields'] as $field => $change): ?>
                        <tr>
                            <td><strong><?= esc((string) $field) ?></strong></td>
                            <td><?= $render($change['from'] ?? null) ?></td>
                            <td><?= $render($change['to'] ?? null) ?></td>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>

        <div class="row">
            <div class="col-md-6">
                <h6>Potret Sebelum</h6>
                <pre class="bg-light p-2" style="font-size:11px; max-height:320px; overflow:auto;"><?= $entry['before_data'] === null
                    ? '(tidak ada)'
                    : esc(json_encode($entry['before_data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
            </div>
            <div class="col-md-6">
                <h6>Potret Sesudah</h6>
                <pre class="bg-light p-2" style="font-size:11px; max-height:320px; overflow:auto;"><?= $entry['after_data'] === null
                    ? '(tidak ada)'
                    : esc(json_encode($entry['after_data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
            </div>
        </div>
    </div>
</div>
