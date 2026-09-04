<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Schdule Details</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($transaction['code']) ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.transaction_material') ?>" class="btn btn-sm btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to List
                </a>
                <?php if (user_permission('transaction_material.view')): ?>
                <!-- <a href="<?= route('transaction_material.edit', $transaction['id']) ?>" class="btn btn-sm btn-white btn-border btn-round">
                    <i class="fa fa-edit"></i> Edit
                </a> -->
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?= session()->getFlashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Schedule Information</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Code:</strong></td>
                                    <td><?= esc($transaction['code'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?= esc($transaction['date'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor:</strong></td>
                                    <td><?= esc($transaction['vendor'] ?? 'Not specified') ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
$globalStock = [];
// echo json_encode($transaction);die;
foreach ($transaction['details'] as $detail) {
    foreach ($detail['boms'] as $idx => $mat) {
        if (!isset($globalStock[$idx])) {
            $globalStock[$idx] = $mat['material_quantity_real'];
        } else {
            $globalStock[$idx] += $mat['material_quantity_real'];
        }
    }
}
?>

<?php
// Kalkulasi FG per transaksi (bukan global live stock) untuk menghindari
// cross-transaction bleed yang menyebabkan under-order material.
$needs_material  = false;
$fgStatusRows    = [];

foreach ($transaction['details'] as $_detail) {
    $_productId   = (int) ($_detail['product_id'] ?? 0);
    $fgSnapshot   = (float) ($_detail['qty_available'] ?? 0);    // snapshot saat import
    $fgCheckup    = (float) ($checkupFgByProduct[$_productId] ?? 0); // QC-passed tx ini
    $fgDelivered  = (float) ($deliveryFgByProduct[$_productId] ?? 0); // terkirim & confirmed
    $fgAvailable  = $fgSnapshot + $fgCheckup;                    // selaras dengan generate logic
    $fgOrdered    = (float) $_detail['qty'];
    $fgShortage   = max($fgOrdered - $fgAvailable, 0);

    $fgStatusRows[] = [
        'code'      => $_detail['product_code'] ?? $_detail['code'] ?? '-',
        'ordered'   => $fgOrdered,
        'snapshot'  => $fgSnapshot,
        'checkup'   => $fgCheckup,
        'delivered' => $fgDelivered,
        'available' => $fgAvailable,
        'shortage'  => $fgShortage,
    ];

    if ($fgShortage > 0) {
        $needs_material = true;
    }
}
$shortage_total = $needs_material ? 99 : 0;
?>

    <?php if (!empty($isStale)): ?>
    <div class="alert alert-warning alert-sm py-2 mb-2">
        <i class="fa fa-exclamation-triangle"></i>
        <strong>Data mungkin sudah berubah</strong> — ada checkup baru setelah generate terakhir.
        Klik <strong>Hitung Ulang</strong> untuk memperbarui PO Material.
    </div>
    <?php endif ?>

    <div class="row mb-2">
        <div class="col-md-12">
            <div class="card border-info">
                <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 text-info"><i class="fa fa-info-circle"></i> Status FG per Produk</h6>
                    <?php if ($transaction['generate_po_material_subcon_at']): ?>
                        <small class="text-muted">Terakhir dihitung: <?= esc($transaction['generate_po_material_subcon_at']) ?></small>
                    <?php endif ?>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-borderless mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Kode Produk</th>
                                <th class="text-right">Qty Order</th>
                                <th class="text-right">FG saat Import</th>
                                <th class="text-right">FG dari Checkup</th>
                                <th class="text-right">Terkirim (confirmed)</th>
                                <th class="text-right">Total Tersedia</th>
                                <th class="text-right">Shortage</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($fgStatusRows as $_row): ?>
                            <tr class="<?= $_row['shortage'] > 0 ? 'table-warning' : 'table-success' ?>">
                                <td><strong><?= esc($_row['code']) ?></strong></td>
                                <td class="text-right"><?= number_format($_row['ordered'], 0) ?></td>
                                <td class="text-right text-muted"><?= number_format($_row['snapshot'], 0) ?></td>
                                <td class="text-right text-primary"><?= number_format($_row['checkup'], 0) ?></td>
                                <td class="text-right text-muted"><?= number_format($_row['delivered'], 0) ?></td>
                                <td class="text-right"><strong><?= number_format($_row['available'], 0) ?></strong></td>
                                <td class="text-right">
                                    <?php if ($_row['shortage'] > 0): ?>
                                        <span class="badge badge-warning"><?= number_format($_row['shortage'], 0) ?> pcs</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Cukup</span>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Material Orders</h4>
                        <div>
                            <?php if ($materialOrders != null && user_permission('transaction_material.material') && $transaction['status_sj'] != 3): ?>
                                <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#addOthersModal">
                                    <i class="fa fa-plus"></i> Tambah Others Material
                                </button>
                            <?php endif ?>

                            <?php if ($shortage_total == 99 && user_permission('transaction_material.approve') && $transaction['status_sj'] == 0): ?>
                                <form action="<?= route('dashboard.transaction_material.createMaterialOrder', $transaction['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <?php $hasGenerated = !empty($transaction['generate_po_material_subcon_at']); ?>
                                    <button type="submit" class="btn btn-sm <?= $hasGenerated ? 'btn-warning' : 'btn-info' ?>"
                                        onclick="return confirm('<?= $hasGenerated ? 'Hitung ulang PO Material? Data lama akan diganti.' : 'Generate PO Material untuk transaksi ini?' ?>')">
                                        <i class="fa fa-<?= $hasGenerated ? 'refresh' : 'plus' ?>"></i>
                                        <?= $hasGenerated ? 'Hitung Ulang PO Material' : 'Generate PO Material' ?>
                                    </button>
                                </form>
                            <?php endif ?>

                            <?php if ($shortage_total == 99 && !empty($transaction['generate_po_material_subcon_at']) && ($transaction['status_sj'] == 0) && user_permission('transaction_material.approve')): ?>
                                <form action="<?= route('transaction_material.material_save', $transaction['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Simpan &amp; selesaikan PO Material untuk transaksi ini?')">
                                        <i class="fa fa-check"></i> Save PO Material
                                    </button>
                                </form>
                            <?php endif ?>
                            
                            <?php if ($transaction['status_sj'] == 3): ?>
                                <a href="<?= route_to('dashboard.transactions.download_po_material', $transaction['id']) ?>" target="_blank" class="btn btn-sm m-1 btn-info"><i class="fa fa-download"></i> PDF PO Material</a>
                                <span class="badge badge-success">PO Material Terkirim</span>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Order Number</th>
                                    <th>Produk FG</th>
                                    <th>Material</th>
                                    <th>Qty Order</th>
                                    <?php
                                        /*
                                         * Kolom harga sebelumnya tidak ada sama sekali di layar ini —
                                         * nilai komersial baris hanya terlihat setelah PO tercetak.
                                         * Padahal justru di sinilah baris Others Material menunggu
                                         * harganya, dan menunggu tanpa terlihat adalah cara paling
                                         * mudah membuat sebuah PO tertahan tanpa ada yang tahu.
                                         */
                                    ?>
                                    <th>Harga</th>
                                    <th>Catatan</th>
                                    <th>Opsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($materialOrders as $index => $materialOrder): ?>
                                <?php
                                    $bomPerFg     = (float) ($materialOrder['bom_per_fg']     ?? 0);
                                    $fgOrderedQty = (float) ($materialOrder['fg_ordered_qty'] ?? 0);
                                    $qtyNeeded    = (float) ($materialOrder['quantity_needed'] ?? 0);
                                    $unitName     = esc($materialOrder['unit1'] ?? $materialOrder['unit_name'] ?? '');
                                ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <strong><?= esc($materialOrder['order_number']) ?></strong>
                                        <br>
                                        <?= date('d/m/Y', strtotime($materialOrder['order_date'])) ?>
                                    </td>
                                    <td><?= esc($materialOrder['product_name']) ?></td>
                                    <td><?= esc($materialOrder['material_name']) ?></td>
                                    <td>
                                        <?php if ($materialOrder['quantity_ordered2'] != 0): ?>
                                            <strong><?= number_format($materialOrder['quantity_ordered'] ?? 0, 2) ?></strong> <?= esc($materialOrder['unit1'] ?? '') ?>
                                            <i class="fa fa-arrow-right text-muted mx-1"></i>
                                            <?= number_format($materialOrder['quantity_ordered2'] ?? 0, 2) ?> <?= esc($materialOrder['unit2'] ?? '') ?>
                                        <?php else: ?>
                                            <strong><?= number_format($materialOrder['quantity_ordered'] ?? 0, 2) ?></strong> <?= esc($materialOrder['unit1'] ?? '') ?>
                                        <?php endif ?>
                                    </td>
                                    <td>
                                        <?php
                                            $isOthers   = db_bool($materialOrder['is_others_material'] ?? null);
                                            $unpriced   = ($materialOrder['unit_price_snapshot'] ?? null) === null;
                                            $canPrice   = user_permission('transaction_material.approve');
                                        ?>
                                        <?php if ($isOthers && $unpriced): ?>
                                            <span class="badge badge-warning">menunggu harga</span>
                                            <?php if ($canPrice): ?>
                                                <br>
                                                <button type="button" class="btn btn-sm btn-primary mt-1"
                                                        onclick="priceOthers(<?= (int) $materialOrder['mod_id'] ?>, '<?= esc($materialOrder['material_name'] ?? '', 'js') ?>', '<?= esc($materialOrder['unit1'] ?? '', 'js') ?>')">
                                                    <i class="fa fa-tag"></i> Isi Harga
                                                </button>
                                            <?php else: ?>
                                                <br><small class="text-muted">ditetapkan PT IRC</small>
                                            <?php endif ?>
                                        <?php else: ?>
                                            <strong>Rp <?= number_format((float) ($materialOrder['unit_price'] ?? 0), 0, ',', '.') ?></strong>
                                            <?php if (($materialOrder['pricing_unit_name'] ?? null) !== null): ?>
                                                <small class="text-muted">/ <?= esc($materialOrder['pricing_unit_name']) ?></small>
                                            <?php endif ?>
                                            <br>
                                            <small class="text-muted">Total Rp <?= number_format((float) ($materialOrder['total_price'] ?? 0), 0, ',', '.') ?></small>
                                        <?php endif ?>
                                    </td>
                                    <td>
                                        <?= esc($materialOrder['notes'] ?? '') ?>
                                    </td>
                                    <td>
                                        <?php if (db_bool($materialOrder['is_manual'] ?? null)): ?>
                                            <span class="badge badge-warning">Others (manual)</span>
                                            <?php if ($transaction['status_sj'] == 0 && user_permission('transaction_material.material')): ?>
                                                <button type="button" class="btn btn-sm btn-warning"
                                                        onclick="editMaterial(
                                                            <?= $materialOrder['mod_id'] ?>,
                                                            <?= $materialOrder['unit_price'] ?>,
                                                            <?= $materialOrder['total_price'] ?>,
                                                            <?= esc($materialOrder['quantity_ordered']) ?>,
                                                            <?= esc($materialOrder['quantity_ordered2']) ?>,
                                                            '<?= esc($materialOrder['unit1']) ?>',
                                                            '<?= esc($materialOrder['unit2']) ?>',
                                                            '<?= $materialOrder['notes'] ?>'
                                                        )"
                                                        title="Edit Qty & Catatan">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                                <a href="#" class="btn btn-sm btn-link btn-danger" title="Hapus Others Material"
                                                   onclick="if(confirm('Hapus baris Others Material ini?')){document.getElementById('delOthers<?= $materialOrder['mod_id'] ?>').submit();} return false;">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                                <form id="delOthers<?= $materialOrder['mod_id'] ?>" action="<?= route('transaction_material.deleteOthersLine', $materialOrder['mod_id']) ?>" method="post" class="d-none">
                                                    <?= csrf_field() ?></form>
                                            <?php endif ?>
                                        <?php endif ?>
                                        <?php if (! db_bool($materialOrder['is_manual'] ?? null) && $transaction['status_sj'] == 0 && (user_permission('transaction_material.approve') || user_permission('transaction_material.create') || user_permission('transaction_material.material'))): ?>
                                            <button type="button" class="btn btn-sm btn-warning"
                                                    onclick="editMaterial(
                                                        <?= $materialOrder['mod_id'] ?>,
                                                        <?= $materialOrder['unit_price'] ?>,
                                                        <?= $materialOrder['total_price'] ?>,
                                                        <?= esc($materialOrder['quantity_ordered']) ?>,
                                                        <?= esc($materialOrder['quantity_ordered2']) ?>,
                                                        '<?= esc($materialOrder['unit1']) ?>',
                                                        '<?= esc($materialOrder['unit2']) ?>',
                                                        '<?= $materialOrder['notes'] ?>'
                                                    )"
                                                    title="Edit Qty, Unit & Catatan">
                                                <i class="fa fa-edit"></i> Edit
                                            </button>
                                        <?php endif ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="addOthersModal" tabindex="-1" role="dialog" aria-labelledby="addOthersModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addOthersModalLabel"><i class="fa fa-star text-warning"></i> Tambah Others Material</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= route('transaction_material.addOthersLine', $transaction['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="alert alert-info py-2">
                        <small>Baris Others Material tampil di dokumen &amp; PO Material dan <strong>ikut mengurangi stok</strong> (via reservasi) saat <strong>Generate PO Material</strong>, sesuai quantity yang diinput.</small>
                    </div>
                    <?php
                        /*
                         * Satuan dan harga TIDAK ditanyakan lagi.
                         *
                         * Keduanya dulu diketik pengguna, termasuk oleh penjahit — sehingga
                         * harga yang sudah disepakati di pricelist diabaikan, dan pihak yang
                         * mengerjakan menetapkan nilai yang dibayar pihak yang memesan (§4).
                         *
                         * Yang tampil di bawah hanya KETERANGAN; nilainya tetap ditentukan
                         * ulang server (`TransactionMaterial::addOthersLine()`), karena field
                         * readonly di HTML tidak menghalangi siapa pun mengirim form sendiri.
                         */
                    ?>
                    <div class="form-group">
                        <label for="others_main_product_id">Produk (Others Material)</label>
                        <select class="form-control" id="others_main_product_id" name="main_product_id" required>
                            <option value="">Pilih produk Others Material</option>
                            <?php foreach (($othersMaterials ?? []) as $om): ?>
                                <option value="<?= $om['id'] ?>"
                                        data-unit="<?= esc($om['unit_name'] ?? '') ?>"
                                        data-price="<?= $om['active_price'] ?? '' ?>"
                                        data-price-unit="<?= esc($om['active_price_unit'] ?? '') ?>"
                                        data-pricelist="<?= esc($om['pricelist_number'] ?? '') ?>">
                                    <?= esc($om['code']) ?> - <?= esc($om['name']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="others_quantity">Quantity</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="others_quantity" name="quantity_ordered" required
                                   oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');">
                            <div class="input-group-append">
                                <span class="input-group-text" id="others_unit_label">&mdash;</span>
                            </div>
                        </div>
                        <small class="text-muted">Satuan mengikuti satuan stok produk dan tidak dapat diubah.</small>
                    </div>
                    <div class="form-group">
                        <label>Harga</label>
                        <div id="others_price_known" class="d-none">
                            <input type="text" class="form-control" id="others_price_display" readonly>
                            <small class="text-muted">
                                Dari pricelist <strong id="others_pricelist_number"></strong> &mdash; terkunci.
                                Untuk mengubahnya, sunting di layar Main Pricelist.
                            </small>
                        </div>
                        <div id="others_price_unknown" class="d-none">
                            <div class="alert alert-warning py-2 mb-0">
                                <small>
                                    Produk ini <strong>belum punya harga</strong> di pricelist perusahaan ini.
                                    Barisnya tetap dapat dicatat, tetapi <strong>PO Material belum dapat
                                    diterbitkan</strong> sampai PT IRC menetapkan harganya.
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="others_notes">Note</label>
                        <textarea class="form-control" id="others_notes" name="notes"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-warning">Tambah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (user_permission('transaction_material.approve')): ?>
<?php
    /*
     * Menetapkan harga Others Material yang belum bertarif (§4).
     *
     * Hanya muncul bagi pemegang `transaction_material.approve`, dan izin itu
     * juga terdaftar `principalOnly` — jadi kedudukan perusahaannya ikut
     * diperiksa saat aksinya dijalankan, bukan hanya perannya (§141).
     */
?>
<div class="modal fade" id="priceOthersModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa fa-tag text-primary"></i> Isi Harga Others Material</h5>
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
            </div>
            <form id="priceOthersForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="alert alert-info py-2">
                        <small>
                            Produk <strong id="price_others_name"></strong> belum punya harga di pricelist
                            perusahaan ini. Harga yang Anda isi berlaku <strong>untuk baris ini saja</strong>.
                            Agar berlaku seterusnya, tambahkan ke <strong>Main Pricelist</strong>.
                        </small>
                    </div>
                    <div class="form-group">
                        <label for="price_others_value">Harga per <span id="price_others_unit"></span> (Rp)</label>
                        <input type="text" class="form-control" id="price_others_value" name="unit_price" required
                               oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');">
                    </div>
                    <div class="form-group">
                        <label for="price_others_reason">Alasan / catatan (opsional)</label>
                        <textarea class="form-control" id="price_others_reason" name="reason" rows="2"></textarea>
                        <small class="text-muted">Ikut tercatat di jejak audit bersama siapa dan kapan.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Harga</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif ?>

<div class="modal fade" id="editMaterialModal" tabindex="-1" role="dialog" aria-labelledby="editMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editMaterialModalLabel">Edit Material</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editMaterialForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_quantity_ordered">Quantity Order</label>
                        <input type="text" class="form-control" id="edit_quantity_ordered" name="quantity_ordered" required oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');">
                    </div>
                    <!-- <div class="form-group">
                        <label for="edit_unit_price">Unit Price</label>
                        <input type="number" class="form-control" id="edit_unit_price" name="unit_price" readonly>
                    </div>
                    <div class="form-group">
                        <label for="edit_total_price">Total Price</label>
                        <input type="number" class="form-control" id="edit_total_price" name="total_price" required>
                    </div> -->
                    <div class="form-group">
                        <label for="edit_unit1">Unit</label>
                        <input type="text" class="form-control" id="edit_unit1" name="unit1" readonly>
                    </div>
                    <div class="form-group">
                        <label for="edit_unit2">Konversi ke Satuan</label>
                        <select class="form-control" id="edit_unit2" name="unit2">
                            <option value="">-- Pilih Konversi (opsional) --</option>
                        </select>
                        <small class="text-muted" id="edit_unit2_loading" style="display:none"><i class="fa fa-spinner fa-spin"></i> Memuat data konversi...</small>
                    </div>
                    <div class="form-group">
                        <label for="edit_quantity_ordered2">Hasil Konversi</label>
                        <input type="text" class="form-control" id="edit_quantity_ordered2" name="quantity_ordered2" readonly placeholder="Pilih satuan konversi di atas">
                        <small id="edit_conversion_desc" class="text-info"></small>
                    </div>
                    <div class="form-group">
                        <label for="edit_notes">Note</label>
                        <textarea class="form-control" id="edit_notes" name="notes" ></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update Material</button>
                </div>
            </form>
        </div>
    </div>
</div>


<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.15.2/css/selectize.default.min.css"
        integrity="sha512-pTaEn+6gF1IeWv3W1+7X7eM60TFu/agjgoHmYhAfLEU8Phuf6JKiiE8YmsNC0aCgQv4192s4Vai8YZ6VNM6vyQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
    .modal-xl{
        max-width:1140px
    }
    .selectize-control.single .selectize-input,
    .selectize-dropdown.single {
        border: none;
    }

    .selectize-control.single .selectize-input {
        box-shadow: none;
        background-color: white;
        background-image: none;
        background-repeat: repeat-x;
        font-family: "ubuntu-regular", sans-serif;
        font-size: 14px;
    }

    .selectize-dropdown .selectize-dropdown-content .option {
        font-size: 14px;   /* samain dengan input */
        padding: 8px 12px;   /* biar nyaman */
    }
    .selectize-control {
        position: relative;
        padding: 3px;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.15.2/js/selectize.min.js"
        integrity="sha512-IOebNkvA/HZjMM7MxL0NYeLYEalloZ8ckak+NDtOViP7oiYzG5vn6WVXyrJDiJPhl4yRdmNAG49iuLmhkUdVsQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
$(document).ready(function() {
        var table = $('#materialsTable').DataTable({
            order: [],
            columnDefs: [
                {
                    targets: 0,
                    orderable: false
                }
            ]
        });

        table.on('order.dt search.dt draw.dt', function() {
            let i = 1;
            table.column(0, {search:'applied', order:'applied', page:'current'})
                 .nodes()
                 .each(function(cell) {
                     cell.innerHTML = i++;
                 });
        }).draw();
    });

    /*
     * Menampilkan satuan dan harga yang BERLAKU untuk produk yang dipilih.
     *
     * Ini semata keterangan. Nilainya tidak dikirim ke server dan tidak perlu:
     * `addOthersLine()` mencari sendiri satuan produk dan harga pricelistnya.
     * Kalau blok ini kelak rusak, yang tersimpan tetap benar — layarnya saja
     * yang berhenti menjelaskan.
     */
    function priceOthers(detailId, name, unitName) {
        $('#priceOthersForm').attr('action', '<?= route('transaction_material.priceOthersLine', 0) ?>/' + detailId);
        $('#price_others_name').text(name);
        $('#price_others_unit').text(unitName || 'satuan');
        $('#price_others_value').val('');
        $('#price_others_reason').val('');
        $('#priceOthersModal').modal('show');
    }

    $('#others_main_product_id').on('change', function () {
        var opt        = $(this).find(':selected');
        var unitName   = opt.data('unit') || '';
        var price      = opt.data('price');
        var priceUnit  = opt.data('price-unit') || unitName;
        var pricelist  = opt.data('pricelist') || '';

        $('#others_unit_label').text(unitName || '—');

        var hasPrice = price !== undefined && price !== null && String(price) !== '';

        $('#others_price_known').toggleClass('d-none', !hasPrice);
        $('#others_price_unknown').toggleClass('d-none', hasPrice);

        if (hasPrice) {
            var rupiah = Number(price).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            $('#others_price_display').val('Rp ' + rupiah + ' / ' + priceUnit);
            $('#others_pricelist_number').text(pricelist);
        }
    });

    var _conversionData = {}; // ponytail: per-open cache of unit conversions keyed by target unit name

    function _calcQty2() {
        var qty = parseFloat($('#edit_quantity_ordered').val()) || 0;
        var unit2val = $('#edit_unit2').val();
        var c = _conversionData[unit2val];
        if (!c || !qty || !unit2val) {
            $('#edit_quantity_ordered2').val('');
            $('#edit_conversion_desc').text('');
            return;
        }
        var qty2 = qty / c.ratio_from * c.ratio_to;
        $('#edit_quantity_ordered2').val(parseFloat(qty2.toFixed(2)));
        $('#edit_conversion_desc').text('1 ' + $('#edit_unit1').val() + ' = ' + (c.ratio_to / c.ratio_from) + ' ' + unit2val);
    }

    $('#edit_quantity_ordered').on('input', _calcQty2);

    function editMaterial(id, unit_price, total_price, quantity_ordered, quantity_ordered2, unit1, unit2, notes) {
        _conversionData = {};

        $('#edit_quantity_ordered').val(quantity_ordered);
        $('#edit_unit1').val(unit1);
        $('#edit_notes').val(notes);
        $('#edit_quantity_ordered2').val('');
        $('#edit_conversion_desc').text('');
        $('#editMaterialForm').attr('action', '<?= route('dashboard.material_orders.update', 0) ?>/' + id);

        // Destroy existing selectize and reset options
        var si = $('#edit_unit2')[0].selectize;
        if (si) si.destroy();
        $('#edit_unit2').html('<option value="">-- Pilih Konversi (opsional) --</option>');

        $('#edit_unit2_loading').show();
        $.getJSON('<?= route('dashboard.material_orders.get_unit_conversions') ?>', { unit_name: unit1 }, function(res) {
            $('#edit_unit2_loading').hide();
            if (res.success && res.data.length) {
                $.each(res.data, function(i, c) {
                    _conversionData[c.target_unit_name] = c;
                    $('#edit_unit2').append($('<option>', {
                        value: c.target_unit_name,
                        text: c.target_unit_name + ' (' + c.description + ')'
                    }));
                });
            }
            $('#edit_unit2').selectize({
                onChange: function(value) { _calcQty2(); }
            });
            if (unit2) {
                $('#edit_unit2')[0].selectize.setValue(unit2, true);
                $('#edit_quantity_ordered2').val(quantity_ordered2);
                if (_conversionData[unit2]) {
                    $('#edit_conversion_desc').text('1 ' + unit1 + ' = ' + (_conversionData[unit2].ratio_to / _conversionData[unit2].ratio_from) + ' ' + unit2);
                }
            }
        });

        $('#editMaterialModal').modal('show');
    }

    function receiveMaterial(id, unit_price, total_price, quantity_ordered, quantity_ordered2, unit1, unit2, quantity_received, notes, notes_received) {

        $('#receive_id').val(id);
        $('#receive_unit_price').val(unit_price);
        $('#receive_total_price').val(total_price);
        $('#receive_quantity_ordered').val(quantity_ordered2 ? quantity_ordered2 : quantity_ordered);
        $('#receive_quantity_ordered2').val(quantity_ordered2);
        $('#receive_quantity_received').val(quantity_received);
        $('#receive_unit').html(unit2 ? unit2 : unit1);
        $('#receive_unit2').html(unit2 ? unit2 : unit1);

        $('#receive_notes_received').val(notes_received);
        $('#receiveMaterialForm').attr('action', '<?= route('dashboard.material_orders.update_receive', 0) ?>/' + id);
        $('#receiveMaterialModal').modal('show');
    }

    function checkAction() {
        setInterval(() => {
            const button = $('.form-button-action').find('button');
            if (button.length <= 0) {
                $('.form-button-action').html('~');
            }
        }, 1000);
    }
    checkAction();
</script>
<?= $this->endSection() ?>