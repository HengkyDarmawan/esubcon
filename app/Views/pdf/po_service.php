<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Purchase Order Service</title>
<style>
    body {
        font-family: Arial, sans-serif;
        font-size: 12px;
        margin: 20px;
    }
    .header { width: 100%; padding-bottom: 10px; margin-bottom: 10px; }
    .header .company { float: left; width: 55%; }
    .header .po-info  { float: right; width: 40%; text-align: right; }
    .clearfix { clear: both; }
    .title {
        text-align: center;
        font-size: 15px;
        font-weight: bold;
        margin: 12px 0;
        text-transform: uppercase;
        border-bottom: 2px solid #000;
        padding-bottom: 6px;
    }
    table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
    table th, table td { border: 1px solid #000; padding: 5px 7px; font-size: 11px; }
    table th { background: #f0f0f0; text-align: center; font-weight: bold; }
    .text-right  { text-align: right; }
    .text-center { text-align: center; }
    .info-table td { border: none; padding: 3px 6px; font-size: 11px; }
    .info-label { font-weight: bold; width: 130px; }
    .footer-section { margin-top: 30px; width: 100%; }
    .sign-box {
        display: inline-block;
        width: 180px;
        text-align: center;
        border-top: 1px solid #000;
        padding-top: 4px;
        font-size: 11px;
    }
</style>
</head>
<body>

<div class="header">
    <div class="company">
        <strong style="font-size:14px;"><?= esc($irc['name'] ?? '-') ?></strong><br>
        <?= esc($irc['address'] ?? '') ?><br>
        Telepon : <?= esc($irc['phone'] ?? '') ?>
    </div>
    <div class="po-info">
        <strong>No. Dokumen:</strong> <?= esc($transaction['code'] ?? '-') ?><br>
        <strong>Tanggal:</strong> <?= esc($transaction['date'] ?? '-') ?>
    </div>
    <div class="clearfix"></div>
</div>

<div class="title">Purchase Order - Service</div>

<table class="info-table" style="margin-bottom: 14px; border: none;">
    <tr>
        <td class="info-label">Vendor</td>
        <td>: <?= esc($transaction['vendor'] ?? '-') ?></td>
    </tr>
    <tr>
        <td class="info-label">Tanggal</td>
        <td>: <?= esc($transaction['date'] ?? '-') ?></td>
    </tr>
    <tr>
        <td class="info-label">Kode Transaksi</td>
        <td>: <?= esc($transaction['code'] ?? '-') ?></td>
    </tr>
</table>

<table>
    <thead>
        <tr>
            <th style="width:4%">No.</th>
            <th style="width:14%">Kode Produk</th>
            <th style="width:26%">Nama Produk</th>
            <th style="width:7%">Qty</th>
            <th style="width:13%" class="text-right">Harga Finishing</th>
            <th style="width:13%" class="text-right">Total Harga</th>
            <th>Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $grandTotal = 0;
        foreach ($transaction['details'] as $i => $row):
            $grandTotal += (float) ($row['total_price'] ?? 0);
        ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td><?= esc($row['product_code']) ?></td>
                <td><?= esc($row['product_name']) ?></td>
                <td class="text-right"><?= number_format((float) $row['qty'], 0) ?></td>
                <td class="text-right"><?= number_format((float) ($row['price'] ?? 0), 0, ',', '.') ?></td>
                <td class="text-right"><?= number_format((float) ($row['total_price'] ?? 0), 0, ',', '.') ?></td>
                <td><?= esc($row['keterangan']) ?></td>
            </tr>
        <?php endforeach ?>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5" class="text-right" style="font-weight:bold;">Grand Total</td>
            <td class="text-right" style="font-weight:bold;"><?= number_format($grandTotal, 0, ',', '.') ?></td>
            <td></td>
        </tr>
    </tfoot>
</table>

<div class="footer-section">
    <table style="border: none; width: 100%;">
        <tr>
            <td style="border:none; width:50%; padding-top:60px; text-align:center;">
                <div class="sign-box">Dibuat Oleh</div>
            </td>
            <td style="border:none; width:50%; padding-top:60px; text-align:center;">
                <div class="sign-box">Disetujui Oleh</div>
            </td>
        </tr>
    </table>
</div>

</body>
</html>
