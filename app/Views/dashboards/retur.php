<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
/**
 * Layar retur (AUDIT_AND_REFACTOR.md §34, §35, §37, §58, §64, §66).
 *
 * Disusun ulang mengikuti layar pengiriman FG, karena bentuk dokumennya kini
 * sama: satu retur memuat baris dari beberapa transaksi, punya surat jalan, lalu
 * dikonfirmasi dengan qty DITERIMA per baris.
 *
 * Bentuk lamanya meminta pengguna memilih SATU transaksi atau SATU delivery
 * lebih dulu, dan itulah yang membuat retur lintas transaksi tidak mungkin
 * dinyatakan sama sekali.
 *
 * @var list<array<string, mixed>> $returs
 * @var list<array<string, mixed>> $subcons
 * @var list<array<string, mixed>> $transactions
 */
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Retur</h2>
                <h5 class="text-white op-7 mb-2">
                    Pengembalian barang dua arah &mdash; material ke IRC, barang jadi ke subcon
                </h5>
            </div>
            <?php if (user_permission('retur.create')) { ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <button type="button" class="btn btn-white btn-border btn-round mr-2"
                            data-toggle="modal" data-target="#addReturModal">
                        <i class="fa fa-plus"></i> Buat Retur
                    </button>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Berhasil!</strong> <?= session()->getFlashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert"><span aria-hidden="true">&times;</span></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Gagal!</strong> <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert"><span aria-hidden="true">&times;</span></button>
        </div>
    <?php endif; ?>

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Daftar Retur</h4>
                    <form action="<?= base_url('dashboard/retur') ?>" class="row mt-2 ml-0">
                        <select class="form-control col-sm-3" name="direction">
                            <option value="">Semua Arah</option>
                            <option value="MATERIAL_TO_IRC" <?= service('request')->getGet('direction') === 'MATERIAL_TO_IRC' ? 'selected' : '' ?>>
                                Material &rarr; IRC
                            </option>
                            <option value="FG_TO_SUBCON" <?= service('request')->getGet('direction') === 'FG_TO_SUBCON' ? 'selected' : '' ?>>
                                Barang Jadi &rarr; Subcon
                            </option>
                        </select>
                        <select class="form-control col-sm-2 ml-2" name="status">
                            <option value="">Semua Status</option>
                            <option value="draft" <?= service('request')->getGet('status') === 'draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="confirm" <?= service('request')->getGet('status') === 'confirm' ? 'selected' : '' ?>>Dikonfirmasi</option>
                        </select>
                        <select class="form-control col-sm-3 ml-2 selectpicker" data-live-search="true" name="transaction_id">
                            <option value="">Semua Transaksi</option>
                            <?php foreach ($transactions as $transaction): ?>
                                <option value="<?= $transaction['id'] ?>" <?= service('request')->getGet('transaction_id') == $transaction['id'] ? 'selected' : '' ?>>
                                    <?= esc($transaction['code']) ?> &mdash; <?= esc($transaction['name_sj'] ?? '-') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-dark ml-2">Saring</button>
                        <a href="<?= base_url('dashboard/retur') ?>" class="btn btn-primary ml-2">Reset</a>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="returTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Kode</th>
                                    <th>Tanggal</th>
                                    <th>Arah</th>
                                    <th>Dari</th>
                                    <th>Ke</th>
                                    <th>Status</th>
                                    <th>Dibuat Oleh</th>
                                    <th style="width: 180px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($returs as $retur): ?>
                                <tr>
                                    <td class="text-center"><?= $counter++ ?></td>
                                    <td><?= esc($retur['code']) ?></td>
                                    <td><?= format_retur_date($retur['date']) ?></td>
                                    <td><?= get_retur_direction_badge($retur['direction']) ?></td>
                                    <td><?= esc($retur['from_subcon_name'] ?? '-') ?></td>
                                    <td><?= esc($retur['to_subcon_name'] ?? '-') ?></td>
                                    <td><?= get_retur_status_badge($retur['status']) ?></td>
                                    <td><?= esc($retur['created_by_name'] ?? '-') ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <button type="button" class="btn btn-link btn-info btn-sm"
                                                    onclick="viewRetur(<?= $retur['id'] ?>)" title="Lihat rincian">
                                                <i class="fa fa-eye"></i>
                                            </button>

                                            <!-- Surat jalan terbit bersama returnya, jadi selalu ada. -->
                                            <button type="button" class="btn btn-link btn-primary btn-sm"
                                                    onclick="window.open('<?= route_to('dashboard.transactions.retur-sj', $retur['direction'], $retur['id']) ?>')"
                                                    title="Surat Jalan">
                                                <i class="fa fa-file-invoice"></i>
                                            </button>

                                            <?php if ($retur['status'] === 'confirm'): ?>
                                                <!-- Bukti terima baru berarti setelah barangnya diperiksa (§37). -->
                                                <button type="button" class="btn btn-link btn-success btn-sm"
                                                        onclick="window.open('<?= route_to('dashboard.transactions.retur-po-gr', $retur['id']) ?>')"
                                                        title="Bukti Terima (GR)">
                                                    <i class="fas fa-file-download"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if (can_confirm_retur($retur)): ?>
                                                <button type="button" class="btn btn-link btn-success btn-sm"
                                                        onclick="openConfirm(<?= $retur['id'] ?>, '<?= esc($retur['code'], 'js') ?>')"
                                                        title="Konfirmasi penerimaan">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if (can_delete_retur($retur)): ?>
                                                <button type="button" class="btn btn-link btn-danger btn-sm"
                                                        onclick="deleteRetur(<?= $retur['id'] ?>, '<?= esc($retur['code'], 'js') ?>')"
                                                        title="Batalkan retur">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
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

<?php if (user_permission('retur.create')) { ?>
<!-- ============================================================ BUAT RETUR -->
<div class="modal fade" id="addReturModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buat Retur</h5>
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
            </div>
            <form action="<?= route_to('retur.create') ?>" method="post" id="addReturForm">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Arah <span class="text-danger">*</span></label>
                                <select class="form-control" name="direction" id="direction" required>
                                    <option value="MATERIAL_TO_IRC">Material &rarr; IRC</option>
                                    <option value="FG_TO_SUBCON">Barang Jadi &rarr; Subcon</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Dari <span class="text-danger">*</span></label>
                                <select class="form-control" name="from_subcon_id" id="fromSubcon" required>
                                    <option value="">Pilih pengirim</option>
                                    <?php foreach ($subcons as $subcon): ?>
                                        <option value="<?= $subcon['id'] ?>" data-main="<?= (int) ($subcon['main'] ?? 0) ?>">
                                            <?= esc($subcon['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Ke <span class="text-danger">*</span></label>
                                <select class="form-control" name="to_subcon_id" id="toSubcon" required>
                                    <option value="">Pilih penerima</option>
                                    <?php foreach ($subcons as $subcon): ?>
                                        <option value="<?= $subcon['id'] ?>" data-main="<?= (int) ($subcon['main'] ?? 0) ?>">
                                            <?= esc($subcon['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="date" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea class="form-control" name="notes" rows="2" maxlength="500"></textarea>
                    </div>

                    <hr>

                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kondisi stok yang diretur</label>
                                <select class="form-control" id="conditionOut">
                                    <option value="GOOD">Baik</option>
                                    <option value="QUARANTINE">Karantina</option>
                                    <option value="DAMAGED">Rusak</option>
                                    <option value="REWORK">Perbaikan</option>
                                </select>
                                <small class="form-text text-muted">
                                    Barang yang ditolak IRC berada di <b>Karantina</b>, bukan di stok baik.
                                </small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Transaksi asal baris berikutnya</label>
                                <select class="form-control selectpicker" data-live-search="true" id="lineTransaction">
                                    <option value="">Tanpa transaksi</option>
                                    <?php foreach ($transactions as $transaction): ?>
                                        <option value="<?= $transaction['id'] ?>"><?= esc($transaction['code']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">
                                    Setiap baris menyebut transaksinya sendiri, jadi satu retur boleh
                                    memuat barang dari beberapa transaksi.
                                </small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <button type="button" class="btn btn-secondary btn-block" id="loadStockBtn">
                                    <i class="fa fa-sync"></i> Muat stok pengirim
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered" id="stockTable">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 40px;"></th>
                                    <th>Kode</th>
                                    <th>Nama</th>
                                    <th class="text-right">Tersedia</th>
                                    <th>Satuan</th>
                                    <th style="width: 140px;">Qty Retur</th>
                                    <th>Alasan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="7" class="text-center text-muted">Pilih pengirim lalu muat stoknya.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <button type="button" class="btn btn-sm btn-info" id="addLinesBtn">
                        <i class="fa fa-plus"></i> Tambahkan ke retur
                    </button>

                    <hr>

                    <h6>Baris retur</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered" id="linesTable">
                            <thead class="thead-light">
                                <tr>
                                    <th>Transaksi</th>
                                    <th>Kode</th>
                                    <th>Nama</th>
                                    <th>Kondisi</th>
                                    <th class="text-right">Qty</th>
                                    <th>Alasan</th>
                                    <th style="width: 40px;"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <input type="hidden" name="details" id="detailsInput">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="submitReturBtn" disabled>
                        Terbitkan &amp; Cetak Surat Jalan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

<!-- ==================================================== KONFIRMASI (GR) -->
<div class="modal fade" id="confirmReturModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Penerimaan Retur <span id="confirmReturCode"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
            </div>
            <form method="post" id="confirmReturForm">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <p class="text-muted">
                        Yang menambah stok penerima adalah <b>qty diterima</b>, bukan qty dikirim.
                        Selisihnya dikembalikan ke stok pengirim, karena barang yang tidak sampai
                        belum keluar dari tanggungannya.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th>Transaksi</th>
                                    <th>Kode</th>
                                    <th>Nama</th>
                                    <th class="text-right">Dikirim</th>
                                    <th style="width: 160px;">Diterima</th>
                                </tr>
                            </thead>
                            <tbody id="confirmLines"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Konfirmasi &amp; Cetak Bukti Terima</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================== RINCIAN -->
<div class="modal fade" id="viewReturModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Rincian Retur</h5>
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="viewReturBody"></div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var lines = [];

    function esc(value) {
        return $('<div>').text(value === null || value === undefined ? '' : value).html();
    }

    function trimQty(value) {
        var n = parseFloat(value || 0);
        return isNaN(n) ? '0' : String(n);
    }

    // ------------------------------------------------------------ stok

    $('#loadStockBtn').on('click', function () {
        var subconId = $('#fromSubcon').val();

        if (!subconId) {
            alert('Pilih pengirim lebih dulu.');
            return;
        }

        $.get('<?= base_url('retur/getSubconStock') ?>', {
            subcon_id: subconId,
            condition: $('#conditionOut').val()
        }, function (res) {
            var body = $('#stockTable tbody').empty();

            if (!res.success || !res.data.length) {
                body.append('<tr><td colspan="7" class="text-center text-muted">Tidak ada stok pada kondisi ini.</td></tr>');
                return;
            }

            res.data.forEach(function (row) {
                body.append(
                    '<tr>' +
                    '<td class="text-center"><input type="checkbox" class="pick"' +
                        ' data-product="' + row.main_product_id + '"' +
                        ' data-code="' + esc(row.code) + '"' +
                        ' data-name="' + esc(row.name) + '"' +
                        ' data-unit="' + (row.unit_id || '') + '"></td>' +
                    '<td>' + esc(row.code) + '</td>' +
                    '<td>' + esc(row.name) + '</td>' +
                    '<td class="text-right">' + trimQty(row.qty) + '</td>' +
                    '<td>' + esc(row.unit_name || '-') + '</td>' +
                    '<td><input type="number" step="any" min="0" class="form-control form-control-sm qty"></td>' +
                    '<td><input type="text" class="form-control form-control-sm reason"></td>' +
                    '</tr>'
                );
            });
        });
    });

    // ------------------------------------------------------ baris retur

    $('#addLinesBtn').on('click', function () {
        var txId    = $('#lineTransaction').val();
        var txLabel = $('#lineTransaction option:selected').text().trim();
        var cond    = $('#conditionOut').val();
        var condLbl = $('#conditionOut option:selected').text();
        var added   = 0;

        $('#stockTable tbody tr').each(function () {
            var row = $(this);
            var pick = row.find('.pick');

            if (!pick.is(':checked')) {
                return;
            }

            var qty = parseFloat(row.find('.qty').val() || 0);

            if (!(qty > 0)) {
                return;
            }

            lines.push({
                main_product_id: parseInt(pick.data('product'), 10),
                transaction_id: txId ? parseInt(txId, 10) : null,
                transaction_label: txId ? txLabel : '-',
                unit_id: pick.data('unit') || null,
                code: pick.data('code'),
                name: pick.data('name'),
                qty: qty,
                condition_out: cond,
                condition_label: condLbl,
                reason: row.find('.reason').val() || null
            });
            added++;
        });

        if (!added) {
            alert('Centang barangnya dan isi qty retur lebih dulu.');
            return;
        }

        renderLines();
    });

    function renderLines() {
        var body = $('#linesTable tbody').empty();

        lines.forEach(function (line, i) {
            body.append(
                '<tr>' +
                '<td>' + esc(line.transaction_label) + '</td>' +
                '<td>' + esc(line.code) + '</td>' +
                '<td>' + esc(line.name) + '</td>' +
                '<td>' + esc(line.condition_label) + '</td>' +
                '<td class="text-right">' + line.qty + '</td>' +
                '<td>' + esc(line.reason || '-') + '</td>' +
                '<td class="text-center"><button type="button" class="btn btn-link btn-danger btn-sm drop" data-i="' + i + '">' +
                    '<i class="fa fa-times"></i></button></td>' +
                '</tr>'
            );
        });

        $('#detailsInput').val(JSON.stringify(lines));
        $('#submitReturBtn').prop('disabled', lines.length === 0);
    }

    $('#linesTable').on('click', '.drop', function () {
        lines.splice($(this).data('i'), 1);
        renderLines();
    });

    // Pengirim dan penerima tidak boleh pihak yang sama — ditolak service juga,
    // tetapi lebih baik terlihat sebelum halamannya dikirim.
    $('#toSubcon, #fromSubcon').on('change', function () {
        if ($('#fromSubcon').val() && $('#fromSubcon').val() === $('#toSubcon').val()) {
            alert('Pengirim dan penerima tidak boleh pihak yang sama.');
            $(this).val('');
        }
    });

    // ------------------------------------------------------ konfirmasi

    window.openConfirm = function (id, code) {
        $('#confirmReturCode').text(code);
        $('#confirmReturForm').attr('action', '<?= base_url('retur/confirm') ?>/' + id);

        $.get('<?= base_url('retur/getReturDetails') ?>', { retur_id: id }, function (res) {
            var body = $('#confirmLines').empty();

            if (!res.success) {
                return;
            }

            res.data.details.forEach(function (d) {
                body.append(
                    '<tr>' +
                    '<td>' + esc(d.transaction_code || '-') + '</td>' +
                    '<td>' + esc(d.product_code || '-') + '</td>' +
                    '<td>' + esc(d.product_name || '-') + '</td>' +
                    '<td class="text-right">' + trimQty(d.qty) + '</td>' +
                    '<td><input type="number" step="any" min="0" max="' + trimQty(d.qty) + '"' +
                        ' class="form-control form-control-sm" name="qty_received[' + d.id + ']"' +
                        ' value="' + trimQty(d.qty) + '"></td>' +
                    '</tr>'
                );
            });

            $('#confirmReturModal').modal('show');
        });
    };

    // ---------------------------------------------------------- rincian

    window.viewRetur = function (id) {
        $.get('<?= base_url('retur/getReturDetails') ?>', { retur_id: id }, function (res) {
            if (!res.success) {
                return;
            }

            var d = res.data;
            var html = '<table class="table table-sm table-borderless">' +
                '<tr><td width="140">Kode</td><td>: ' + esc(d.code) + '</td></tr>' +
                '<tr><td>Tanggal</td><td>: ' + esc(d.date) + '</td></tr>' +
                '<tr><td>Dari</td><td>: ' + esc(d.from_subcon_name || '-') + '</td></tr>' +
                '<tr><td>Ke</td><td>: ' + esc(d.to_subcon_name || '-') + '</td></tr>' +
                '<tr><td>Status</td><td>: ' + esc(d.status) + '</td></tr>' +
                '<tr><td>Catatan</td><td>: ' + esc(d.notes || '-') + '</td></tr>' +
                '</table>' +
                '<table class="table table-sm table-bordered"><thead class="thead-light"><tr>' +
                '<th>Transaksi</th><th>Kode</th><th>Nama</th><th class="text-right">Dikirim</th>' +
                '<th class="text-right">Diterima</th><th>Alasan</th></tr></thead><tbody>';

            d.details.forEach(function (row) {
                html += '<tr>' +
                    '<td>' + esc(row.transaction_code || '-') + '</td>' +
                    '<td>' + esc(row.product_code || '-') + '</td>' +
                    '<td>' + esc(row.product_name || '-') + '</td>' +
                    '<td class="text-right">' + trimQty(row.qty) + '</td>' +
                    // NULL berarti belum diperiksa — berbeda dari 0, yang berarti
                    // diperiksa dan tidak ada yang diterima.
                    '<td class="text-right">' + (row.qty_received === null ? '-' : trimQty(row.qty_received)) + '</td>' +
                    '<td>' + esc(row.reason || '-') + '</td>' +
                    '</tr>';
            });

            $('#viewReturBody').html(html + '</tbody></table>');
            $('#viewReturModal').modal('show');
        });
    };

    window.deleteRetur = function (id, code) {
        if (confirm('Batalkan retur ' + code + '? Stok pengirim akan dikembalikan.')) {
            window.location.href = '<?= base_url('retur/delete') ?>/' + id;
        }
    };
})();
</script>
<?= $this->endSection() ?>
