<?php
/**
 * Bukti terima barang retur / GR-PO (AUDIT_AND_REFACTOR.md §37, §67).
 *
 * Yang dicetak adalah qty DITERIMA, bukan qty dikirim — §37 menetapkan dasarnya
 * adalah penerimaan. Keduanya ditampilkan berdampingan justru supaya selisihnya
 * terlihat: selisih yang hanya tersimpan di ledger tidak pernah dibaca siapa pun.
 *
 * @var array<string, mixed>      $retur
 * @var array<string, mixed>|null $pengirim
 * @var array<string, mixed>|null $penerima
 * @var string                    $judul_arah
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>TANDA PENERIMAAN BARANG RETUR (GRPO)</title>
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
      margin-top: 10px;
      font-size: 11px;
    }
    .right { text-align: right; }
    .left  { text-align: left; }
  </style>
</head>
<body>
  <!-- HEADER: yang menerbitkan bukti terima adalah PENERIMA -->
  <div class="header">
    <h2><?= esc($penerima['name'] ?? '-') ?></h2>
  </div>

  <div class="title">TANDA PENERIMAAN BARANG RETUR (GRPO)</div>

  <table class="info-table">
    <tr>
      <td><strong>No. Retur</strong> : <?= esc($retur['code'] ?? '-') ?></td>
      <td><strong>Tanggal</strong> : <?= esc($retur['date'] ?? date('Y-m-d')) ?></td>
    </tr>
    <tr>
      <td><strong>Arah</strong> : <?= esc($judul_arah ?? '-') ?></td>
      <td><strong>Status</strong> : <?= esc($retur['status'] ?? '-') ?></td>
    </tr>
  </table>

  <table class="border-table">
    <thead>
      <tr>
        <th>TRANSAKSI ASAL</th>
        <th>KODE BARANG</th>
        <th>NAMA BARANG</th>
        <th>SATUAN</th>
        <th>DIKIRIM</th>
        <th>DITERIMA</th>
        <th>KETERANGAN</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($retur['details']) && is_array($retur['details'])): ?>
        <?php foreach ($retur['details'] as $row): ?>
          <tr>
            <td><?= esc($row['transaction_code'] ?? '-') ?></td>
            <td><?= esc($row['product_code'] ?? '-') ?></td>
            <td><?= esc($row['product_name'] ?? '-') ?></td>
            <td><?= esc($row['unit_name'] ?? '-') ?></td>
            <td class="right"><?= number_format((float) ($row['qty'] ?? 0), 2, ',', '.') ?></td>
            <td class="right">
              <?php // NULL berarti belum diperiksa — berbeda dari 0, yang berarti
                    // diperiksa dan tidak ada yang diterima. ?>
              <?= $row['qty_received'] === null
                    ? '-'
                    : number_format((float) $row['qty_received'], 2, ',', '.') ?>
            </td>
            <td><?= esc($row['reason'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7">Tidak ada barang</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <table class="footer-table">
    <tr>
      <td><strong>Pengirim</strong> : <?= esc($pengirim['name'] ?? '-') ?></td>
    </tr>
    <tr>
      <td><strong>Catatan</strong> : <?= esc($retur['notes'] ?? '-') ?></td>
    </tr>
  </table>

  <table class="footer-table">
    <tr>
      <td>
        Barang di atas diterima sesuai surat jalan retur <?= esc($retur['code'] ?? '-') ?>.<br><br>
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
