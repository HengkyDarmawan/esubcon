<?php
/**
 * Keadaan konfirmasi satu pengeluaran material (§42, §43, §117).
 *
 * Dipisah sebagai partial agar dapat dirender dan diuji berdiri sendiri —
 * halaman penuhnya meng-`extend` layout dashboard.
 *
 * Yang dinyatakan di sini bukan sekadar status, melainkan APA ARTINYA: selama
 * belum dikonfirmasi, angkanya adalah rencana, bukan kejadian. Dan bila ternyata
 * berbeda, koreksinya bukan menyunting angka itu.
 *
 * @var array<string, mixed> $issue
 */
?>

<?php if ($issue['confirmed_at'] === null): ?>
    <div class="alert alert-warning">
        <strong>Belum dikonfirmasi.</strong>
        <?php if (db_bool($issue['is_auto'] ?? false)): ?>
            Dokumen ini terbit otomatis dari BOM saat produksi dicatat, jadi
            angkanya masih <strong>rencana</strong>.
        <?php endif ?>
        Periksa jumlahnya, lalu nyatakan bahwa itu memang yang keluar.
        <br>
        <small>
            Bila jumlahnya ternyata berbeda, angkanya <strong>tidak disunting</strong>:
            catat pengembalian untuk kelebihannya, atau pengeluaran baru untuk
            kekurangannya &mdash; agar fakta bahwa material sempat keluar sebanyak
            itu tidak terhapus (§43).
        </small>

        <?php if (user_permission('material_issues.create')): ?>
            <form action="<?= base_url('dashboard/material-issues/' . (int) $issue['id'] . '/confirm') ?>"
                  method="post" class="form-inline mt-2">
                <?= csrf_field() ?>
                <input type="text" class="form-control form-control-sm mr-2"
                       name="note" placeholder="Catatan (opsional)" size="40">
                <button type="submit" class="btn btn-sm btn-success">
                    Ya, ini yang keluar
                </button>
            </form>
        <?php endif ?>
    </div>
<?php else: ?>
    <div class="alert alert-success">
        <strong>Dikonfirmasi</strong> pada <?= esc($issue['confirmed_at']) ?>.
        Angkanya sudah dinyatakan sebagai yang benar-benar keluar.
    </div>
<?php endif ?>
