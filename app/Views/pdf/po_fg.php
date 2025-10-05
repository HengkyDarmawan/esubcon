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
        width: 65%;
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
        <strong>PT. IRC INOAC INDONESIA</strong><br>
        Jl. Hayam Wuruk No.8 Wisma Hayam Wuruk Lt.7<br>
        Kebon Kelapa Gambir Jakarta Pusat DKI Jakarta 10120<br>
        Telepon : (021) 3500098, Factory: (021) 5903299
    </div>
    <div class="po-info">
        <strong>Vendor : PT.YONGAN INDOMAJU</strong><br>

    </div>
</div>
<div class="clearfix"></div>

<div class="title"><br>
  Purchase Order
</div>
<center class="font-weight-bold">
  <b>
        No. : 251004228<br>
        Tanggal/Date : 26/09/2025
        <br>
  </b>
</center>
<div class="font-weight-bold">
  <b>
        <br><br>
        PR No. : <?= esc($no_surat) ?>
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
            if (!empty($items) && is_array($items)): 
        ?>
            <?php 
                foreach ($items as $i => $row): 
                $total_qty = $row['quantity_ordered']*$row['total_price_per_pcs'];
                $grand_total_qty += $total_qty;
            ?>
                <tr>
                    <td><?= esc($row['material_code'] ?? '-') ?></td>
                    <td><?= esc($row['material_name'] ?? '-') ?></td>
                    <td class="center"><?= esc($row['unit_name'] ?? '-') ?></td>
                    <td class="left"><?= esc($row['quantity_ordered'] ?? '-') ?></td>
                    <td class="center"><?= date("d/m/Y",strtotime($row['order_date'])) ?></td>
                    <td class="left"><?= number_format($row['total_price_per_pcs'], 2, ',', '.') ?></td>
                    <td class="left"><?= number_format($total_qty, 2, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
        <tr>
          <td class="center">1</td>
          <td colspan="7">Tidak ada barang</td>
        </tr>
      <?php endif; ?>
    <!-- tambahkan baris barang lain di sini -->
</table>

<!-- bagian bawah -->
<table class="footer-table">
    <tr>
        <td class="left">
            Pengiriman ke/Delivery to : KOMPLEKS INDUSTRI GAJAH TUNGGAL
        </td>
        <td class="right">
            Total Harga/Total Price Before Tax
        </td>
        <td class="right">
            <?= number_format($grand_total_qty, 2, ',', '.') ?>
        </td>
    </tr>
</table>

</body>
</html>
