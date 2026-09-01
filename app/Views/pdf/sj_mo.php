<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Surat Jalan</title>
  <style>
    body {
      font-family: Arial, Helvetica, sans-serif;
      font-size: 12px;
      color: #111;
      margin: 0;
      padding: 20px;
    }
    h2 { margin: 0; }
    table { border-collapse: collapse; }
    th, td { font-size: 12px; }
    .bordered td, .bordered th { border: 1px solid #000; }
    .center { text-align: center; }
    .right { text-align: right; }
    .bold { font-weight: bold; }
  </style>
</head>
<body>

  <!-- HEADER -->
  <table width="100%" style="margin-bottom:10px;">
    <tr>
      <td width="60%">
        <h2><?= esc($transaction['subcons_name']) ?></h2>
        <p style="margin:2px 0; font-size:11px;">
          <?= esc($transaction['subcons_address']) ?>
        </p>
        <p style="margin:2px 0; font-size:11px;">
          Telp: <?= esc($transaction['subcons_phone']) ?> | Email: <?= esc($transaction['subcons_email']) ?>
        </p>
      </td>
      <td width="40%" align="right" valign="top">
        <div style="font-size:16px; font-weight:bold;">SURAT JALAN</div>
        <div style="font-size:12px;">No : <b><?= $transaction_no['sji'] ?></b></div>
        <div style="font-size:12px;">Tanggal: <?= esc($tanggal ?? date('Y-m-d')) ?></div>
        <div style="font-size:12px;">Ref: <?= esc($ref ?? '-') ?></div>
      </td>
    </tr>
  </table>

  <!-- INFO PENGIRIM / PENERIMA -->
  <table width="100%" border="1" cellspacing="0" cellpadding="4" style="margin-bottom:10px;">
    <tr>
      <td width="50%" valign="top">
        <b>Pengirim</b><br>
        <?= esc($irc['name'] ?? '-') ?><br>
        Alamat: <?= esc($irc['address'] ?? '-') ?><br>
        Telp: <?= esc($irc['phone'] ?? '-') ?>
      </td>
      <td width="50%" valign="top">
        <b>Penerima</b><br>
        <?= esc($transaction['subcons_name'] ?? '-') ?><br>
        Alamat: <?= esc($transaction['subcons_address'] ?? '-') ?><br>
        Telp: <?= esc($transaction['subcons_phone'] ?? '-') ?>
      </td>
    </tr>
  </table>

  <!-- TABEL BARANG -->
  <table width="100%" border="1" cellspacing="0" cellpadding="6" class="bordered">
    <thead style="background:#f3f3f3;">
      <tr>
        <th>No</th>
        <th>Order Number</th>
        <th>Nama Barang Material</th>
        <th>Kode</th>
        <th>Qty</th>
        <th>Satuan</th>
        <th>Keterangan</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($items) && is_array($items)): ?>
        <?php foreach ($items as $i => $row): ?>
          <tr>
            <td class="center"><?= $i+1 ?></td>
            <td><?= esc($row['order_number'] ?? '-') ?></td>
            <td><?= esc($row['material_name'] ?? '-') ?></td>
            <td><?= esc($row['material_code'] ?? '-') ?></td>
            <td><?= !empty($row['unit2']) ? esc(number_format((float)($row['quantity_ordered2'] ?? 0), 2)) : esc(number_format((float)($row['quantity_ordered'] ?? 0), 2)) ?></td>
            <td><?= !empty($row['unit2']) ? esc($row['unit2']) : esc($row['unit1'] ?? $row['unit_name'] ?? '-') ?></td>
            <td><?= esc($row['notes'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td class="center">1</td>
          <td colspan="5">Tidak ada barang</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- CATATAN -->
  <p style="font-size:11px; margin-top:8px;">
    <b>Catatan:</b> <?= esc($catatan ?? 'Pastikan barang sesuai dengan surat jalan ini saat diterima.') ?>
  </p>

  <!-- TANDA TANGAN -->
  <table width="100%" style="margin-top:40px; font-size:12px; text-align:center;">
    <tr>
      <td width="33%">
        Pengirim<br><br><br><br>( <?= esc($sign_pengirim ?? '_________________') ?> )
      </td>
      <td width="33%">
        Kurir<br><br><br><br>( <?= esc($sign_kurir ?? '_________________') ?> )
      </td>
      <td width="33%">
        Penerima<br><br><br><br>( <?= esc($sign_penerima ?? '_________________') ?> )
      </td>
    </tr>
  </table>

</body>
</html>
