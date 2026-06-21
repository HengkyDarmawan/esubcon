<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Surat Jalan</title>

  <style>
    body{
      font-family: Arial, Helvetica, sans-serif;
      font-size: 12px;
      color:#000;
      margin:0;
      padding:25px 35px;
    }

    table{
      border-collapse: collapse;
      width:100%;
    }

    .top-header td{
      vertical-align: top;
    }

    .company-name{
      font-size: 22px;
      font-weight: bold;
      letter-spacing: 1px;
      margin-bottom: 8px;
    }

    .company-address{
      line-height: 18px;
      font-size: 12px;
    }

    .sj-title{
      font-size: 20px;
      font-weight: bold;
      text-align: center;
      margin-top: 10px;
    }

    .sj-number{
      text-align:center;
      font-size: 18px;
      font-weight: bold;
      margin-top: 2px;
    }

    .header-right{
      font-size: 12px;
      line-height: 20px;
      margin-top: 10px;
    }

    .header-right td{
      padding: 1px 0;
    }

    .customer{
      margin-top: 18px;
      margin-bottom: 10px;
      line-height: 18px;
      font-size: 12px;
    }

    .customer b{
      font-size: 13px;
    }

    .items{
      margin-top: 10px;
    }

    .items th,
    .items td{
      border:1px solid #000;
      padding:8px 6px;
      font-size:12px;
    }

    .items th{
      text-align:center;
      font-weight:bold;
    }

    .items td{
      vertical-align: top;
    }

    .center{
      text-align:center;
    }

    .footer{
      margin-top: 25px;
      font-size:12px;
      line-height: 22px;
    }

    .signature{
      margin-top: 40px;
      width:100%;
    }

    .signature td{
      width:50%;
      vertical-align: top;
    }

    .sign-space{
      height:70px;
    }

    .sign-name{
      margin-top: 5px;
      display:inline-block;
      min-width:200px;
      border-top:1px dotted #000;
      text-align:center;
      padding-top:3px;
    }

    .small{
      font-size:11px;
    }
  </style>
</head>

<body>

<!-- HEADER -->
<table class="top-header">
  <tr>

    <!-- KIRI -->
    <td width="65%">
      <div class="company-name">
        <?= esc($irc['name'] ?? '-') ?>
      </div>

      <div class="company-address">
        <?= nl2br(esc($irc['address'] ?? '')) ?><br>
        <?php if (!empty($irc['phone'])): ?>PHONE : <?= esc($irc['phone']) ?><br><?php endif; ?>
        <?php if (!empty($irc['fax'])): ?>FAX : <?= esc($irc['fax']) ?><br><?php endif; ?>
        <?php if (!empty($irc['npwp'])): ?>N.P.W.P : <?= esc($irc['npwp']) ?><br><?php endif; ?>
        <?php if (!empty($irc['sk_pengukuhan'])): ?>S.K. Pengukuhan : <?= esc($irc['sk_pengukuhan']) ?><?php endif; ?>
      </div>
    </td>

    <!-- KANAN -->
    <td width="35%" valign="top">

      <table class="header-right">
        <tr>
          <td width="90">Tanggal</td>
          <td width="10">:</td>
          <td><?= date("d/m/Y", strtotime($deliveryProduct['created_at'])) ?></td>
        </tr>

        <tr>
          <td>PO No.</td>
          <td>:</td>
          <td><?= esc($po_no ?? '28050003') ?></td>
        </tr>

        <tr>
          <td>SO No.</td>
          <td>:</td>
          <td><?= esc($so_no ?? 'ARSO26282006483') ?></td>
        </tr>

        <tr>
          <td>Langganan No.</td>
          <td>:</td>
          <td><?= esc($langganan_no ?? 'C-AD157') ?></td>
        </tr>
      </table>

    </td>

  </tr>
</table>

<!-- JUDUL -->
<div class="sj-title">
  SURAT JALAN
</div>

<div class="sj-number">
  NO. <?= esc($transaction_no['sj'] ?? '260027579') ?>
</div>

<!-- CUSTOMER -->
<div class="customer">
  Kepada Yth<br>

  <b>
    <?= esc($customer_name ?? 'PT. ASTHA GUNA POLYGOMU') ?>
  </b><br>

  <?= esc($customer_address ?? 'JALAN MILLENIUM, KAWASAN INDUSTRI MILLENIUM') ?><br>
  <?= esc($customer_address2 ?? 'BLOK E2 NO.17 PEUSAR, PANONGAN KAB.') ?><br>
  <?= esc($customer_city ?? 'TANGERANG BANTEN') ?>
</div>

<!-- TABEL -->
<table class="items">

  <thead>
    <tr>
      <th width="5%">No.</th>
      <th width="16%">Kode Barang</th>
      <th width="16%">Kode Barang (Langganan)</th>
      <th width="28%">Nama Barang</th>
      <th width="12%">Kuantitas</th>
      <th width="23%">Keterangan</th>
    </tr>
  </thead>

  <tbody>

    <?php if (!empty($deliveryProduct['details']) && is_array($deliveryProduct['details'])): ?>

      <?php foreach ($deliveryProduct['details'] as $i => $row): ?>

        <tr>

          <td class="center">
            <?= $i + 1 ?>
          </td>

          <td>
            <?= isset($row['product_code']) ? $row['product_code'] : $row['material_code'] ?>
          </td>

          <td>
            <?= isset($row['product_code']) ? $row['product_code'] : $row['material_code'] ?>
          </td>

          <td>
            <?= isset($row['product_name']) ? $row['product_name'] : $row['material_name'] ?>
          </td>

          <td class="center">
            <?= esc($row['qty']) ?>
            <?= esc($row['unit_name']) ?>
          </td>

          <td>
            -
          </td>

        </tr>

      <?php endforeach; ?>

    <?php else: ?>

      <!-- DATA STATIS -->
      <tr>

        <td class="center">1</td>

        <td>
          AG-4615FMT-029.0
        </td>

        <td>
          AG-4615FMT-029.0
        </td>

        <td>
          COMPOUND
        </td>

        <td class="center">
          72.00 KILOGR.
        </td>

        <td>
          -
        </td>

      </tr>

    <?php endif; ?>

    <!-- ROW KOSONG BIAR MIRIP TEMPLATE -->
    <?php for($x = 0; $x < 3; $x++): ?>
      <tr>
        <td style="height:45px;"></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    <?php endfor; ?>

  </tbody>

</table>

<!-- FOOTER -->
<div class="footer">

  Dikirim dengan kendaraan No. :
  <?= esc($vehicle_no ?? '-') ?>
  <br>

  Barang tsb. diatas diterima dengan baik.

  <br><br>

  <div class="small">
    Kirim Ke :
    <?= esc($ship_to ?? 'KOMPLEK IPI PASAR KEMIS') ?>
    <br>

    <?= esc($ship_to_address ?? 'JL. AGARINDO RAYA, SUKAMANTRI, PASAR KEMIS TANGERANG') ?>
  </div>

</div>

<!-- SIGNATURE -->
<table class="signature">

  <tr>

    <td align="center">
      Tanda tangan penerima

      <div class="sign-space"></div>

      <div class="sign-name">
        <?= esc($receiver_name ?? '') ?>
      </div>
    </td>

    <td align="center">

      Hormat kami,<br>
      <b><?= esc($irc['name'] ?? '-') ?></b>

      <div class="sign-space"></div>

      <div class="sign-name">
        <?= esc($sender_name ?? 'NURYADI') ?>
      </div>

    </td>

  </tr>

</table>

</body>
</html>