<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Preview Import Transaksi Service</h2>
                <h5 class="text-white op-7 mb-2">Review & edit data sebelum disimpan</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route_to('transaction_service.cancelImport') ?>" class="btn btn-warning btn-border btn-round mr-2">
                    <i class="fa fa-times"></i> Batalkan Import
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif ?>

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Informasi Transaksi</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="130"><strong>Kode</strong></td>
                                    <td><?= esc($data['header']['code'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal</strong></td>
                                    <td><?= esc($data['header']['date'] ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor</strong></td>
                                    <td><?= esc($data['header']['vendor'] ?? '-') ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form action="<?= route_to('transaction_service.save') ?>" method="post" id="form-preview">
        <?= csrf_field() ?>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <h4 class="card-title mb-0">Detail Produk <small class="text-muted">(Qty & Harga dapat diedit)</small></h4>
                        <button type="button" class="btn btn-sm btn-outline-secondary ml-auto"
                                data-toggle="modal" data-target="#modal-referensi">
                            <i class="fa fa-history mr-1"></i> Data Referensi
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="display table table-striped table-hover table-bordered" id="tbl-editable">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Kode Produk</th>
                                        <th>Nama Produk</th>
                                        <?php
                                            /*
                                             * Satuannya dinyatakan, bukan disimpulkan.
                                             *
                                             * `transaction_service_details` tidak punya kolom
                                             * satuan sama sekali: harga jasa memang selalu per
                                             * pcs. Selama itu tidak tertulis, "Harga Finishing"
                                             * bisa dibaca sebagai harga per lot — dan §11
                                             * justru memisahkan satuan harga dari satuan
                                             * transaksi karena keduanya sering berbeda.
                                             */
                                        ?>
                                        <th class="text-right" style="min-width:100px">Qty (pcs)</th>
                                        <th class="text-right" style="min-width:130px">Harga Finishing / pcs</th>
                                        <th class="text-right" style="min-width:140px">Total (qty &times; harga/pcs)</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data['details'] as $i => $row): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td><strong><?= esc($row['product_code']) ?></strong></td>
                                            <td><?= esc($row['product_name']) ?></td>
                                            <td class="text-right">
                                                <input type="number"
                                                       name="qty[<?= $i ?>]"
                                                       class="form-control form-control-sm text-right input-qty"
                                                       value="<?= $row['qty'] ?>"
                                                       min="0" step="1"
                                                       data-index="<?= $i ?>">
                                            </td>
                                            <td class="text-right">
                                                <input type="number"
                                                       name="price[<?= $i ?>]"
                                                       class="form-control form-control-sm text-right input-price"
                                                       value="<?= $row['price'] ?>"
                                                       min="0" step="0.01"
                                                       data-index="<?= $i ?>">
                                            </td>
                                            <td class="text-right">
                                                <?php
                                                    /*
                                                     * BCMath, bukan `*` float (§13).
                                                     *
                                                     * Angka ini dibandingkan mata dengan yang
                                                     * dihitung ulang server saat simpan
                                                     * (`TransactionService::store()`), jadi
                                                     * keduanya harus memakai aritmetika yang
                                                     * sama — kalau tidak, selisih pembulatan
                                                     * membuat layar dan dokumen berbeda tanpa
                                                     * ada yang salah ketik.
                                                     */
                                                ?>
                                                <span class="total-price" id="total-<?= $i ?>">
                                                    <?= number_format((float) bcmul((string) $row['qty'], (string) $row['price'], 2), 0, ',', '.') ?>
                                                </span>
                                            </td>
                                            <td><?= esc($row['keterangan']) ?></td>
                                        </tr>
                                    <?php endforeach ?>
                                </tbody>
                                <tfoot>
                                    <tr class="font-weight-bold">
                                        <td colspan="5" class="text-right">Grand Total</td>
                                        <td class="text-right" id="grand-total">
                                            <?php
                                            $grandTotal = array_reduce(
                                                $data['details'],
                                                static fn (string $carry, array $r): string => bcadd(
                                                    $carry,
                                                    bcmul((string) $r['qty'], (string) $r['price'], 2),
                                                    2,
                                                ),
                                                '0',
                                            );
                                            echo number_format((float) $grandTotal, 0, ',', '.');
                                            ?>
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body text-center">
                        <a href="<?= route_to('transaction_service.cancelImport') ?>" class="btn btn-secondary btn-lg mr-3">
                            <i class="fa fa-times"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-info btn-lg"
                                onclick="return confirm('Simpan transaksi service ini? Pastikan semua data sudah benar.')">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Modal Data Referensi -->
<div class="modal fade" id="modal-referensi" tabindex="-1" role="dialog" aria-labelledby="modal-referensi-label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document" style="max-width:92%;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-referensi-label">
                    <i class="fa fa-history mr-1"></i> Data Referensi — Harga & Qty Asli (Pricelist / Excel)
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-striped">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Kode Produk</th>
                                <th>Nama Produk</th>
                                <th class="text-right">Qty (Excel)</th>
                                <th class="text-right">Harga Finishing (Pricelist)</th>
                                <th class="text-right">Total Harga</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['details'] as $i => $row): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><strong><?= esc($row['product_code']) ?></strong></td>
                                    <td><?= esc($row['product_name']) ?></td>
                                    <td class="text-right"><?= number_format($row['qty'], 0, ',', '.') ?></td>
                                    <td class="text-right"><?= number_format($row['price'], 0, ',', '.') ?></td>
                                    <td class="text-right"><?= number_format((float) bcmul((string) $row['qty'], (string) $row['price'], 2), 0, ',', '.') ?></td>
                                    <td><?= esc($row['keterangan']) ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                        <tfoot>
                            <tr class="font-weight-bold">
                                <td colspan="5" class="text-right">Grand Total</td>
                                <td class="text-right">
                                    <?= number_format((float) array_reduce(
                                        $data['details'],
                                        static fn (string $carry, array $r): string => bcadd(
                                            $carry,
                                            bcmul((string) $r['qty'], (string) $r['price'], 2),
                                            2,
                                        ),
                                        '0',
                                    ), 0, ',', '.') ?>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function recalcRow(index) {
        var qty   = parseFloat(document.querySelector('.input-qty[data-index="' + index + '"]').value)   || 0;
        var price = parseFloat(document.querySelector('.input-price[data-index="' + index + '"]').value) || 0;
        var total = qty * price;
        document.getElementById('total-' + index).textContent = total.toLocaleString('id-ID', {maximumFractionDigits: 0});
        recalcGrand();
    }

    function recalcGrand() {
        var totals = document.querySelectorAll('#tbl-editable .total-price');
        var grand  = 0;
        totals.forEach(function (el) {
            grand += parseFloat(el.textContent.replace(/\./g, '').replace(',', '.')) || 0;
        });
        document.getElementById('grand-total').textContent = grand.toLocaleString('id-ID', {maximumFractionDigits: 0});
    }

    document.querySelectorAll('.input-qty, .input-price').forEach(function (el) {
        el.addEventListener('input', function () {
            recalcRow(this.dataset.index);
        });
    });
})();
</script>
<?= $this->endSection() ?>
