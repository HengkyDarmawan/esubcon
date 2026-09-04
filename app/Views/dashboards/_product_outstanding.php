<?php
/**
 * Tabel produksi vs NG per produk.
 *
 * Dipakai dashboard SUPER_ADMIN dan PRINCIPAL. Kolom NG-nya masih tiga
 * (`total_ng1..3`) karena sumbernya kolom lama pada `checkups` — alur lebih dari
 * tiga tahap menyimpan hasilnya di `checkup_stages` dan belum terwakili di sini
 * (§96, §142). Dinyatakan apa adanya daripada tampak lengkap padahal tidak.
 *
 * @var list<array<string, mixed>> $product_ots
 */
?>
<table class="table" id="table-product2">
    <thead>
        <tr>
            <th>No</th>
            <th>Name</th>
            <th>Total Production</th>
            <th>Total NG 1</th>
            <th>Total NG 2</th>
            <th>Total NG 3</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($product_ots as $key => $value): ?>
        <tr>
            <td><?= $key + 1 ?></td>
            <td><?= esc($value['name']) ?></td>
            <td><?= number_format((float) $value['total_production']) ?></td>
            <td><?= number_format((float) $value['total_ng1']) ?></td>
            <td><?= number_format((float) $value['total_ng2']) ?></td>
            <td><?= number_format((float) $value['total_ng3']) ?></td>
        </tr>
        <?php endforeach ?>
    </tbody>
</table>
