<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Document Purchase Order FG</title>
<style>
    body {
        font-family: Arial, sans-serif;
        font-size: 12px;
        margin: 20px;
    }
    .header {
        width: 100%;
        /*border-bottom: 2px solid #000;*/
        padding-bottom: 10px;
        margin-bottom: 10px;
    }
    .header .company {
        float: left;
        width: 50%;
    }
    .header .po-info {
        float: right;
        width: 35%;
        text-align: right;
    }
    .clearfix { clear: both; }

    .title {
        text-align: center;
        font-size: 16px;
        font-weight: bold;
        margin: 10px 0;
        text-transform: uppercase;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 0;
    }
    table th, table td {
        border: 1px solid #000;
        padding: 4px 6px;
        font-size: 11px;
    }
    table th {
        background: #f2f2f2;
        text-align: center;
    }
    .right { text-align: right; }
    .center { text-align: center; }

    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 0;
    }
    .footer-table td {
        border: 1px solid #000;
        padding: 6px;
        font-size: 11px;
    }
    .footer-table .left {
        width: 70%;
    }
    .footer-table .right {
        text-align: right;
        font-weight: bold;
        width: 30%;
    }
</style>
</head>
<body>

<div class="header">
    <div class="company">
        <strong><?= $irc['name'] ?></strong><br>
        <?= $irc['address'] ?> <br>
        Telepon : <?= $irc['phone'] ?>
    </div>
    <div class="po-info">
        <strong>Vendor : <?= $transaction['subcons_name'] ?></strong><br>

    </div>
</div>
<div class="clearfix"></div>

<div class="title"><br>
  Purchase Order
</div>
<center class="font-weight-bold">
  <b>
        No. : <?= $transaction_no['poi'] ?><br>
        Tanggal/Date : <?= date("d/m/Y",strtotime($transaction['created_at'])) ?>
        <br>
  </b>
</center>
<div class="font-weight-bold">
  <b>
        <br><br>
        PR No. : <?= $transaction_no['pr'] ?>
        <br><br><br>
  </b>
</div>

<table>
    <tr>
        <th>KODE BARANG / CODE ITEMS</th>
        <th>NAMA BARANG / DESCRIPTION</th>
        <th>SATUAN / UNIT</th>
        <th>KWANTUM / QUANTITY</th>
        <th>SCHEDULE PENGIRIMAN / DELIVERY</th>
        <th>HARGA SATUAN / PRICE UNIT</th>
        <th>JUMLAH / TOTAL PRICE</th>
    </tr>
        <?php 
            $grand_total_qty = 0;
            foreach ($transaction['details'] as $i => $row):
            $total_qty = $row['qty']*$row['product']['grand_total_price_per_pcs'];
            $grand_total_qty += $total_qty;

            // AUDIT_AND_REFACTOR.md §11, §149 — satuan harga dinyatakan hanya
            // bila BENAR-BENAR diketahui.
            //
            // Kolom "HARGA SATUAN / PRICE UNIT" bersebelahan dengan kolom
            // "SATUAN / UNIT" yang berisi satuan STOK produk, sehingga
            // susunannya menyiratkan harga itu per satuan tersebut. Sirat itu
            // tidak pernah dibuktikan: harganya bisa per pcs sementara stoknya
            // dalam kg.
            //
            // Satuan hanya boleh ditulis bila harga efektifnya datang dari
            // pricelist master (`price_snapshot` kosong, sehingga COALESCE di
            // `Transactions::getWithDetails()` memakai `total_price`) DAN
            // pricelist itu bersatuan. Harga snapshot `product_transactions`
            // tidak menyimpan satuannya di mana pun, jadi melabelinya berarti
            // menebak — dan ini dokumen yang dikirim ke subcon.
            $pricing_unit = (($row['product']['price_snapshot'] ?? null) === null)
                ? ($row['product']['pricing_unit_name'] ?? null)
                : null;
        ?>
            <tr>
                <td><?= esc($row['product_code'] ?? '-') ?></td>
                <td><?= esc($row['product_name'] ?? '-') ?></td>
                <td class="center"><?= esc($row['product']['unit_name'] ?? '-') ?></td>
                <td class="left"><?= number_format($row['qty'], 2, ',', '.') ?></td>
                <td class="center"><?php
                    $ts = strtotime((string) $tanggal);
                    if (!$ts) {
                        $id = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                        $en = ['January','February','March','April','May','June','Juli','August','September','October','November','December'];
                        $ts = strtotime(str_replace($id, $en, (string) $tanggal));
                    }
                    if (!$ts) {
                        $ts = strtotime($transaction['created_at'] ?? 'now');
                    }
                    echo date('t/m/Y', $ts);
                ?></td>
                <td class="left">Rp <?= number_format($row['product']['grand_total_price_per_pcs'], 0, ',', '.') ?><?php if ($pricing_unit !== null && $pricing_unit !== ''): ?> / <?= esc($pricing_unit) ?><?php endif ?></td>
                <td class="left">Rp <?= number_format($total_qty, 0, ',', '.') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (false): ?>
            <?php 
                foreach ($materials as $i => $row): 
                $total_qty = $row['qty']*$row['material']['grand_total_price_per_pcs'];
                $grand_total_qty += $total_qty;
            ?>
                <tr>
                    <td><?= esc($row['material']['material_code'] ?? '-') ?></td>
                    <td><?= esc($row['material']['material_name'] ?? '-') ?></td>
                    <td class="center"><?= esc($row['material']['unit_name'] ?? '-') ?></td>
                    <td class="left"><?= number_format($row['qty'], 2, ',', '.') ?></td>
                    <td class="center"><?= date("d/m/Y",strtotime($tanggal)) ?></td>
                    <td class="left">Rp <?= number_format($row['material']['grand_total_price_per_pcs'], 0, ',', '.') ?></td>
                    <td class="left">Rp <?= number_format($total_qty, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif ?>
    <!-- tambahkan baris barang lain di sini -->
</table>

<!-- bagian bawah -->
<table class="footer-table">
    <tr>
        <td class="left">
            Pengiriman ke/Delivery to : <?= $transaction['subcons_address'] ?>
        </td>
        <td class="right">
            Total Harga/Total Price Before Tax
        </td>
        <td class="right">
            Rp <?= number_format($grand_total_qty, 0, ',', '.') ?>
        </td>
    </tr>
</table>

</body>
</html>
