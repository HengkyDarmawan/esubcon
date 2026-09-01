<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>TANDA PENERIMAAN BARANG (GRPO)</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      font-size: 11px;
      margin: 20px;
    }
    .header {
      text-align: left;
      font-weight: bold;
      margin-bottom: 10px;
    }
    .header h2 {
      margin: 0;
      font-size: 16px;
    }
    .title {
      text-align: center;
      font-weight: bold;
      font-size: 14px;
      text-decoration: underline;
      margin: 10px 0;
    }
    .info-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 10px;
    }
    .info-table td {
      padding: 3px;
      vertical-align: top;
    }
    .border-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 10px;
    }
    .border-table th, .border-table td {
      border: 1px solid #000;
      padding: 6px;
    }
    .border-table th {
      background-color: #f2f2f2;
    }
    .footer-table {
      width: 100%;
      margin-top: 15px;
    }
    .footer-table td {
      padding: 3px;
      vertical-align: top;
    }
    .signature {
      width: 100%;
      text-align: center;
      margin-top: 40px;
      font-size: 12px;
    }
    .signature td {
      width: 33%;
      vertical-align: top;
    }
    .approved {
      text-align: center;
      font-weight: bold;
      font-size: 14px;
      margin-top: 10px;
    }
  </style>
</head>
<body>
  <!-- HEADER -->
  <div class="header">
    <h2><?= $transaction['subcons_name'] ?></h2>
  </div>

<!-- TITLE -->
<div class="title">TANDA PENERIMAAN BARANG (GRPO)</div>

<!-- INFO -->
<table class="info-table">
  <tr>
    <td><strong>BOB/PR No.</strong> : <?= $transaction_no['bob'] ?></td>
    <td><strong>No.</strong> : <?= $transaction_no['grs'] ?></td>
  </tr>
  <tr>
    <td><strong>PO No.</strong> : <?= $transaction_no['po'] ?></td>
    <td><strong>Tanggal</strong> : <?= isset($transaction['date']) ? date('d/m/Y', strtotime($transaction['date'])) : date('d/m/Y') ?></td>
  </tr>
</table>

<!-- TABLE BARANG -->
<table class="border-table">
  <thead>
    <tr>
      <th>KODE BARANG</th>
      <th>NAMA BARANG</th>
      <th>SATUAN</th>
      <th>KWANTUM</th>
      <th>KETERANGAN</th>
    </tr>
  </thead>
  <tbody>
        <?php 
            if (!empty($items) && is_array($items)): 
        ?>
            <?php 
                foreach ($items as $i => $row): 
            ?>
              <tr>
                <td><?= esc($row['material_code'] ?? '-') ?></td>
                <td><?= esc($row['material_name'] ?? '-') ?></td>
                <td><?= esc($row['unit2'] != null ? $row['unit2'] : $row['unit1'] ?? '-') ?></td>
                <td class="left"><?= number_format($row['quantity_received'], 2, ',', '.') ?></td>
                <td><?= esc($row['notes_received'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
        <?php else: ?>
        <tr>
          <td colspan="5">Tidak ada barang</td>
        </tr>
      <?php endif; ?>
  </tbody>
</table>

<!-- FOOTER INFO -->
<table class="footer-table">
  <tr>
    <td><strong>Pemasok</strong> : <?= $irc['name'] ?></td>
  </tr>
  <tr>
    <td><strong>SJ/LC No.</strong> : <?= $transaction_no['sjlc'] ?></td>
  </tr>
</table>

<table class="footer-table">
  <tr>
    <td>
      <table>
        <tr>
          <td>
            Based On Purchase Request <?= $transaction_no['bob'] ?>. Based On Purchase Orders <?= $transaction_no['po'] ?>. <br><br>
          </td>
        </tr>
        <tr>
          <td><strong>Purchaser</strong> : <?= $items[0]['username'] ?></td>
        </tr>
      </table>
    </td>
    <td>
      <table>
        <tr>
          <td align="center">Menyetujui</td>
          <td align="center">Pemeriksa,</td>
          <td align="center">Penerima,</td>
        </tr>
        <tr>
          <td align="center">
            <div style="padding:50px 10px 0 10px">
              (__________________)<br>Departemen Manager
            </div>
          </td>
          <td align="center">
            <div style="padding:50px 10px 0 10px">
              (__________________)
            </div>
          </td>
          <td align="center">
            <div style="padding:50px 10px 0 10px">
              (__________________)
            </div>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>

</body>
</html>
