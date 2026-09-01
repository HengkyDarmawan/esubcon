<?php
/**
 * Surat jalan retur (AUDIT_AND_REFACTOR.md §37, §67).
 *
 * Bentuk lamanya bercabang pada `$type` ('transaction'/'delivery') dan menebak
 * siapa pengirim dan siapa penerima dari cabang itu — sehingga retur barang jadi
 * dan retur material membaca kolom subcon yang berbeda untuk maksud yang sama.
 *
 * Retur kini menyimpan `from_subcon_id` dan `to_subcon_id` secara langsung, jadi
 * halaman ini cukup menerima `pengirim` dan `penerima` apa adanya. Tidak ada
 * lagi yang perlu ditebak, dan kedua arah memakai satu jalan yang sama.
 *
 * @var array<string, mixed>      $retur
 * @var array<string, mixed>|null $pengirim
 * @var array<string, mixed>|null $penerima
 * @var string                    $judul_arah
 */
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Surat Jalan Retur</title>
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
        <h2><?= esc($pengirim['name'] ?? '-') ?></h2>
        <p style="margin:2px 0; font-size:11px;">
          <?= esc($pengirim['address'] ?? '-') ?>
        </p>
        <p style="margin:2px 0; font-size:11px;">
          Telp: <?= esc($pengirim['phone'] ?? '-') ?>
        </p>
      </td>
      <td width="40%" align="right" valign="top">
        <div style="font-size:16px; font-weight:bold;">SURAT JALAN RETUR</div>
        <div style="font-size:12px;">No : <b><?= esc($retur['code'] ?? '-') ?></b></div>
        <div style="font-size:12px;">Tanggal: <?= esc($retur['date'] ?? date('Y-m-d')) ?></div>
        <div style="font-size:12px;"><?= esc($judul_arah ?? '-') ?></div>
      </td>
    </tr>
  </table>

  <!-- INFO PENGIRIM / PENERIMA -->
  <table width="100%" border="1" cellspacing="0" cellpadding="4" style="margin-bottom:10px;">
    <tr>
      <td width="50%" valign="top">
        <b>Pengirim</b><br>
        <?= esc($pengirim['name'] ?? '-') ?><br>
        Alamat: <?= esc($pengirim['address'] ?? '-') ?><br>
        Telp: <?= esc($pengirim['phone'] ?? '-') ?>
      </td>
      <td width="50%" valign="top">
        <b>Penerima</b><br>
        <?= esc($penerima['name'] ?? '-') ?><br>
        Alamat: <?= esc($penerima['address'] ?? '-') ?><br>
        Telp: <?= esc($penerima['phone'] ?? '-') ?>
      </td>
    </tr>
  </table>

  <!-- TABEL BARANG -->
  <table width="100%" border="1" cellspacing="0" cellpadding="6" class="bordered">
    <thead style="background:#f3f3f3;">
      <tr>
        <th>No</th>
        <th>Transaksi Asal</th>
        <th>Kode</th>
        <th>Nama Barang</th>
        <th>Qty</th>
        <th>Satuan</th>
        <th>Alasan</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($retur['details']) && is_array($retur['details'])): ?>
        <?php foreach ($retur['details'] as $i => $row): ?>
          <tr>
            <td class="center"><?= $i + 1 ?></td>
            <!-- §64: transaksi asal ada pada BARIS, karena satu retur dapat
                 memuat barang dari beberapa transaksi sekaligus. -->
            <td><?= esc($row['transaction_code'] ?? '-') ?></td>
            <td><?= esc($row['product_code'] ?? '-') ?></td>
            <td><?= esc($row['product_name'] ?? '-') ?></td>
            <td class="right"><?= esc(rtrim(rtrim((string) ($row['qty'] ?? '0'), '0'), '.')) ?></td>
            <td><?= esc($row['unit_name'] ?? '-') ?></td>
            <td><?= esc($row['reason'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td class="center">1</td>
          <td colspan="6">Tidak ada barang</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- CATATAN -->
  <p style="font-size:11px; margin-top:8px;">
    <b>Catatan:</b>
    <?= esc($retur['notes'] ?? 'Pastikan barang sesuai dengan surat jalan ini saat diterima.') ?>
  </p>

  <!-- TANDA TANGAN -->
  <table width="100%" style="margin-top:40px; font-size:12px; text-align:center;">
    <tr>
      <td width="33%">
        Pengirim<br><br><br><br>( _________________ )
      </td>
      <td width="33%">
        Kurir<br><br><br><br>( _________________ )
      </td>
      <td width="33%">
        Penerima<br><br><br><br>( _________________ )
      </td>
    </tr>
  </table>

</body>
</html>
