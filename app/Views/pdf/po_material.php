<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<title>Document Purchase Order Material</title>
<style>
  /* Ukuran cocok untuk A4 PDF */
  @page { size: A4; margin: 10mm; }
  body {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11px;
    color: #000;
    margin: 0;
  }

  .page {
    width: 100%;
    padding: 8px;
    box-sizing: border-box;
  }

  /* TOP: logo - title - PO No */
  .top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 6px;
  }
  .logo {
    width: 12%;
  }
  .logo img { max-width: 100%; height: auto; display: block; }
  .title {
    width: 100%;
    text-align: center;
    font-weight: 700;
  }
  .title .company-name { font-size: 18px; letter-spacing: 0.5px; }
  .title .doc-name { font-size: 16px; margin-top: 2px; }
  .pono {
    width: 100%;
    text-align: right;
    font-size: 12px;
    font-weight: bold;
    margin-top: 20px;
    margin-bottom: 20px;
  }
  .pono .label { display:inline-block; margin-right:6px; }
  .pono .value { font-weight:700; }

  /* Info box Company & Supplier */
  .info-wrap {
    width: 100%;
    margin-top: 6px;
    border: 1px solid #000; /* outer thick border */
    border-collapse: collapse;
  }
  .info-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
  }
  .info-table td {
    border: 1px solid #000;
    padding: 6px 6px;
    vertical-align: top;
    font-size: 11px;
  }
  /* Kolom lebar disesuaikan agar mirip contoh */
  .col-no { width: 4%; text-align:center; font-weight:700; }
  .col-label { width: 18%; font-weight:700; }
  .col-value { width: 38%; }
  .col-supp-label { width: 12%; font-weight:700; }
  .col-supp-value { width: 28%; }

  /* Tabel items (utama) */
  .items {
    width: 100%;
    border-collapse: collapse;
  }
  .items th, .items td {
    border: 1px solid #000;
    padding: 6px 6px;
    font-size: 11px;
  }
  .items th {
    background: #f5f5f5;
    text-align: center;
    font-weight:700;
  }
  /*.items td.center { text-align: center; }*/
  .items td.right { text-align: right; }

  /* Area total di kanan bawah: dibuat sebagai tabel terpisah agar pas layout seperti contoh */
  .totals {
    width: 40%;
    float: right;
    border-collapse: collapse;
    margin-top: 6px;
  }
  .totals td {
    border: 1px solid #000;
    padding: 6px;
    font-size: 11px;
  }
  .totals td.label { text-align: right; font-weight:700; width: 60%; background:#fff; }
  .totals td.value { text-align: left; width: 40%; }

  /* Note & signature */
  .note {
    clear: both;
    margin-top: 14px;
    font-size: 11px;
  }
  .sign {
    margin-top: 12px;
    width: 100%;
    border-collapse: collapse;
  }
  .sign th, .sign td {
    border: 1px solid #000;
    padding: 6px;
    text-align: center;
    font-size: 11px;
  }
  .sign .names { padding-top: 30px; } /* ruang untuk tanda tangan/stamp */
  
  .bottom {
    padding-top: 0;
  }
</style>
</head>
<body>
  <div class="page">

    <!-- TOP -->
    <div class="top">
      <div class="logo">
        <!-- ganti path logo sesuai kebutuhan -->
        <img src="logo.png" alt="Logo">
      </div>

      <div class="title">
        <div class="company-name"><?= $transaction['subcons_name'] ?></div>
        <div class="doc-name">PURCHASE ORDER</div>
      </div>

      <div class="pono">
        Po No : <?= $transaction_no['pos'] ?>
      </div>
    </div>

    <!-- COMPANY & SUPPLIER BOX -->
    <table class="info-wrap">
      <tr>
        <td style="padding:0;">
          <table class="info-table">
            <!-- baris pertama: header labels dan values -->
            <tr>
              <td class="col-no">No</td>
              <td class="col-label">Company Name</td>
              <td class="col-value">: <?= $transaction['subcons_name'] ?></td>
              <td class="col-supp-label">Supplier Name</td>
              <td class="col-supp-value">: <?= $irc['name'] ?></td>
            </tr>

            <!-- baris 1 (Address) -->
            <tr>
              <td style="border-top:none;border-bottom:none" class="col-no">1</td>
              <td style="border-top:none;border-bottom:none" class="col-label">Address</td>
              <td style="border-top:none;border-bottom:none" class="col-value">
                : <?= $transaction['subcons_address'] ?>
              </td>
              <td style="border-top:none;border-bottom:none" class="col-supp-label">Address</td>
              <td style="border-top:none;border-bottom:none" class="col-supp-value">
                : <?= $irc['address'] ?>
              </td>
            </tr>

            <!-- baris 2 (NPWP) -->
            <tr>
              <td style="border-top:none;border-bottom:none" class="col-no">2</td>
              <td style="border-top:none;border-bottom:none" class="col-label">NPWP</td>
              <td style="border-top:none;border-bottom:none" class="col-value">: </td>
              <td style="border-top:none;border-bottom:none" class="col-supp-label">NPWP</td>
              <td style="border-top:none;border-bottom:none" class="col-supp-value">: </td>
            </tr>

            <!-- baris 3 (Telp/Fax / Attention) -->
            <tr>
              <td style="border-top:none;border-bottom:none" class="col-no">3</td>
              <td style="border-top:none;border-bottom:none" class="col-label">Telp/Fax</td>
              <td style="border-top:none;border-bottom:none" class="col-value">: <?= $transaction['subcons_phone'] ?></td>
              <td style="border-top:none;border-bottom:none" class="col-supp-label">Telp/Fax</td>
              <td style="border-top:none;border-bottom:none" class="col-supp-value">: <?= $irc['phone'] ?></td>
            </tr>

            <tr>
              <td style="border-top:none"></td>
              <td style="border-top:none" class="col-label">Attention</td>
              <td style="border-top:none" class="col-value">: <?= esc($attention_kiri ?? '-') ?></td>
              <td style="border-top:none" class="col-supp-label">Attention</td>
              <td style="border-top:none" class="col-supp-value">: <?= esc($attention_kanan ?? '-') ?></td>
            </tr>

            <!-- baris Payment / Currency / Delivery (menjajah kedua kolom) -->
            <tr>
              <td style="border:none"></td>
              <td style="border:none" class="">Payment</td>
              <td style="border:none" class="">: </td>
              <td style="border:none" class=""></td>
              <td style="border:none" class=""></td>
            </tr>

            <tr>
              <td style="border:none"></td>
              <td style="border:none" class="">Currency</td>
              <td style="border:none" class="">: IDR</td>
              <td style="border:none" class=""></td>
              <td style="border:none" class=""></td>
            </tr>

            <tr>
              <td style="border:none"></td>
              <td style="border:none" class="">Delivery Date</td>
              <td style="border:none" class="">: <?= date("t-m-y",strtotime($items[0]['created_at'])) ?></td>
              <td style="border:none" class=""></td>
              <td style="border:none" class=""></td>
            </tr>

          </table>
        </td>
      </tr>
    </table>

    <!-- ITEMS TABLE -->
    <table class="items">
      <thead>
        <tr>
          <th style="width:5%;">NO</th>
          <th style="width:60%;">ITEM NAME</th>
          <th style="width:8%;">QTY</th>
          <th style="width:7%;">SATUAN</th>
          <th style="width:10%;">UNIT PRICE</th>
          <th style="width:10%;">AMOUNT</th>
        </tr>
      </thead>
      <tbody>
        <?php 
            $grand_total_qty = 0;
            if (!empty($items) && is_array($items)): 
        ?>
            <?php
                foreach ($items as $i => $row):
                $quantity_ordered = ($row['quantity_ordered2'] == 0) ? $row['quantity_ordered'] : $row['quantity_ordered2'];

                // AUDIT_AND_REFACTOR.md §14, §67, §91, §143.
                //
                // `grand_total_price_per_pcs` berasal dari subquery ke master
                // harga yang BERLAKU SAAT INI, dan `quantity_ordered` berada
                // dalam satuan transaksi. Jadi dokumen yang sudah terbit ikut
                // berubah nilainya setiap master harga diperbarui, dan
                // subtotalnya dihitung tanpa konversi ke satuan harga.
                //
                // Bila baris ini punya snapshot komersial, ITU yang dipakai:
                // kuantitas sudah dalam satuan harga dan harganya adalah harga
                // yang berlaku saat dokumen diterbitkan. Master tidak disentuh
                // sama sekali.
                $has_snapshot = ($row['pricing_qty'] ?? null) !== null
                             && ($row['unit_price_snapshot'] ?? null) !== null;

                if ($has_snapshot) {
                    $pricing_qty  = (string) $row['pricing_qty'];
                    $pricing_unit = $row['pricing_unit_name'] ?? '';
                    $grand_total_price_per_pcs = (float) $row['unit_price_snapshot'];
                    $total_qty = (float) \App\Support\ServiceFactory::pricingService()->subtotalFromSnapshot([
                        'pricing_qty'         => $pricing_qty,
                        'unit_price_snapshot' => $row['unit_price_snapshot'],
                    ]);
                } else {
                    // Dokumen legacy: belum bersnapshot, perilaku lama dipertahankan (§146).
                    $pricing_qty  = null;
                    $pricing_unit = '';
                    $price_from_pricelist = $row['price2'] != 0 ? $row['price2'] : $row['grand_total_price_per_pcs'];
                    $grand_total_price_per_pcs = $price_from_pricelist != 0 ? $price_from_pricelist : (float)($row['unit_price'] ?? 0);
                    $total_qty = $quantity_ordered*$grand_total_price_per_pcs;
                }

                // Harga satuan dinyatakan dalam satuan yang BENAR-BENAR tampil
                // di kolom SATUAN, bukan dalam satuan harga.
                //
                // Sebelumnya keduanya bisa berbeda: QTY tampil 12 kg sementara
                // UNIT PRICE tertulis Rp20/gram, sehingga barisnya tidak pernah
                // cocok — 12 x 20 bukan 240.000. Angkanya diturunkan dari
                // AMOUNT dan QTY yang sudah tersimpan, bukan dikonversi ulang
                // lewat master, supaya nilai dokumen tidak berubah ketika
                // `unit_conversions` kelak disunting (§14, §67).
                $display_unit  = ($row['quantity_ordered2'] != 0 && $row['unit2'] != null)
                    ? $row['unit2']
                    : ($row['unit1'] ?? $row['unit_name'] ?? '');
                $display_price = $grand_total_price_per_pcs;

                if ((float) $quantity_ordered > 0) {
                    $display_price = $total_qty / (float) $quantity_ordered;
                } else {
                    // Qty nol tidak dapat dibagi; harga snapshot ditampilkan apa
                    // adanya beserta satuan harganya sendiri.
                    $display_unit = $pricing_unit !== '' ? $pricing_unit : $display_unit;
                }

                $grand_total_qty += $total_qty;
            ?>
            <tr>
              <td class="center"><?= $i+1 ?></td>
              <td>
                <?php if (!empty($row['material_code'])): ?>
                    <?= esc($row['material_code']) ?> - <?= esc($row['material_name'] ?? '-') ?>
                <?php else: ?>
                    <?= esc($row['material_name'] ?? '-') ?>
                <?php endif ?>
              </td>
              <td class="center"><?= esc($quantity_ordered ?? '-') ?></td>
              <td class="center"><?= esc(($row['quantity_ordered2'] != 0 && $row['unit2'] != null) ? $row['unit2'] : ($row['unit1'] ?? '-')) ?></td>
              <td class="left">
                Rp <?= number_format($display_price, 2, ',', '.') ?><?php if ($display_unit !== ''): ?> / <?= esc($display_unit) ?><?php endif ?>
              </td>
              <td class="left">Rp <?= number_format($total_qty, 2, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
        <tr>
          <td colspan="6">Tidak ada barang</td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>

    <!-- Bagian bawah -->
  <div class="bottom">

    <!-- NOTE -->
    <div class="left-side" style="float: left;width:60%"><br>
      <strong>NOTE :</strong><br><br>
        - Semua material yang di kirimkan harus sesuai dengan standar RoHS <br><br>
        - Untuk setiap delivery agar di lampirkan Check Sheet atau COA untuk <?= $transaction['subcons_name'] ?>
    </div>

    <!-- TOTAL + SIGN -->
    <div class="right-side" style="float: right;width:100%">
      <table class="totals">
        <tr>
          <td class="label">TOTAL</td>
          <td class="label"></td>
          <td class="value">Rp <?= number_format($grand_total_qty, 0, ',', '.') ?></td>
        </tr>
        <tr>
          <td style="border-top:none;border-bottom:none" class="label">PPN 11%</td>
          <td style="border-top:none;border-bottom:none" class="label"></td>
          <td style="border-top:none;border-bottom:none" class="value">Rp <?= number_format($grand_total_qty *11/100, 0, ',', '.') ?></td>
        </tr>
        <tr>
          <td class="label"><strong>GRAND TOTAL</strong></td>
          <td class="label"></td>
          <td class="value"><strong>Rp <?= number_format($grand_total_qty + ($grand_total_qty *11/100), 0, ',', '.') ?></strong></td>
        </tr>
        <tr>
          <td class="label" style="text-align:center">Prepared</td>
          <td class="label" style="text-align:center">Checked</td>
          <td class="label" style="text-align:center">Approved</td>
        </tr>
        <tr>
          <th style="border-left:1px solid black;border-right:1px solid black;">
              <br><br><br>
          </th>
          <th style="border-left:1px solid black;border-right:1px solid black;">
              <br><br><br>
          </th>
          <th style="border-left:1px solid black;border-right:1px solid black;">
              <br><br><br>
          </th>
        </tr>
        <tr>
          <td class="names" style="text-align:center"><?= esc($sign_prepared ?? '') ?></td>
          <td class="names" style="text-align:center"><?= esc($sign_checked ?? '') ?></td>
          <td class="names" style="text-align:center"><?= esc($sign_approved ?? '') ?></td>
        </tr>
      </table>
    </div>
  </div>

  </div>
</body>
</html>
