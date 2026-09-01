<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Buku Besar</h2>
                <h5 class="text-white op-7 mb-2">Lihat saldo dan mutasi per akun</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <?php if (!$isClosed_bb && user_permission('jurnal_penutup.generate')): ?>
                    <button class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#generateModal">
                        <i class="fa fa-magic"></i> Generate Jurnal Penutup
                    </button>
                <?php endif ?>
                <?php if (user_permission('jurnal_penutup.view')): ?>
                    <a href="<?= route('dashboard.jurnal_penutup') ?>" class="btn btn-white btn-border btn-round">
                        <i class="fa fa-list"></i> Daftar Jurnal Penutup
                    </a>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if ($isClosed_jp): ?>
        <div class="alert alert-danger"><i class="fa fa-lock"></i> <strong>Buku besar telah ditutup (Jurnal Penutup dikonfirmasi).</strong></div>
    <?php elseif ($isClosed_bb): ?>
        <div class="alert alert-warning"><i class="fa fa-lock"></i> <strong>Buku Besar telah ditutup (entri Umum dikunci).</strong> Entri AJP masih bisa diedit.</div>
    <?php endif ?>

    <!-- Filter -->
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body py-2">
                    <form method="GET" class="d-flex flex-wrap align-items-end gap-2">
                        <div class="mr-2">
                            <label class="small mb-0">Dari Tanggal</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" value="<?= $dateFrom ?>">
                        </div>
                        <div class="mr-2">
                            <label class="small mb-0">Sampai Tanggal</label>
                            <input type="date" name="date_to" class="form-control form-control-sm" value="<?= $dateTo ?>">
                        </div>
                        <div class="mr-2">
                            <label class="small mb-0">Akun</label>
                            <select name="no_akun" class="form-control form-control-sm" style="min-width:220px">
                                <option value="">-- Semua Akun --</option>
                                <?php foreach ($coa as $akun): ?>
                                    <option value="<?= esc($akun['kode_akun']) ?>" <?= $noAkun === $akun['kode_akun'] ? 'selected' : '' ?>>
                                        <?= esc($akun['kode_akun']) ?> - <?= esc($akun['nama_akun']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-sm btn-secondary"><i class="fa fa-filter"></i> Filter</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if ($noAkun === ''): ?>
        <!-- Ringkasan semua akun -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header"><h4 class="card-title">Ringkasan Saldo Semua Akun</h4></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="bbTable" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>No. Akun</th>
                                        <th>Nama Akun</th>
                                        <th class="text-right">Total Debet</th>
                                        <th class="text-right">Total Kredit</th>
                                        <th class="text-right">Saldo</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($akunList as $akun): ?>
                                        <?php
                                            $coaRow   = null;
                                            foreach ($coa as $c) {
                                                if ($c['kode_akun'] === $akun['no_akun']) { $coaRow = $c; break; }
                                            }
                                            $salNorm  = $coaRow ? $coaRow['saldo_normal'] : 'D';
                                            $saldo    = $salNorm === 'D'
                                                ? (float)$akun['total_debet'] - (float)$akun['total_kredit']
                                                : (float)$akun['total_kredit'] - (float)$akun['total_debet'];
                                        ?>
                                        <tr>
                                            <td><?= esc($akun['no_akun']) ?></td>
                                            <td><?= esc($akun['nama_akun']) ?></td>
                                            <td class="text-right"><?= number_format($akun['total_debet'], 2, ',', '.') ?></td>
                                            <td class="text-right"><?= number_format($akun['total_kredit'], 2, ',', '.') ?></td>
                                            <td class="text-right <?= $saldo < 0 ? 'text-danger' : '' ?>">
                                                <?= number_format(abs($saldo), 2, ',', '.') ?>
                                                <?= $saldo < 0 ? ' (-)' : '' ?>
                                            </td>
                                            <td>
                                                <a href="?date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>&no_akun=<?= urlencode($akun['no_akun']) ?>"
                                                   class="btn btn-sm btn-info">
                                                    <i class="fa fa-eye"></i> Detail
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-secondary font-weight-bold">
                                        <td colspan="2">Total</td>
                                        <td class="text-right"><?= number_format(array_sum(array_column($akunList, 'total_debet')), 2, ',', '.') ?></td>
                                        <td class="text-right"><?= number_format(array_sum(array_column($akunList, 'total_kredit')), 2, ',', '.') ?></td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Detail satu akun -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">
                            Buku Besar:
                            <?= esc($selectedAkun ? $selectedAkun['kode_akun'] . ' - ' . $selectedAkun['nama_akun'] : $noAkun) ?>
                        </h4>
                        <?php if ($selectedAkun): ?>
                            <small class="text-muted">
                                Tipe: <?= esc(ucfirst($selectedAkun['tipe_akun'])) ?> &nbsp;|&nbsp;
                                Saldo Normal: <?= $selectedAkun['saldo_normal'] === 'D' ? 'Debet' : 'Kredit' ?>
                            </small>
                        <?php endif ?>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>No. Jurnal</th>
                                        <th>Keterangan</th>
                                        <th>Tipe</th>
                                        <th class="text-right">Debet</th>
                                        <th class="text-right">Kredit</th>
                                        <th class="text-right">Saldo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($ledgerEntries)): ?>
                                        <tr><td colspan="7" class="text-center text-muted">Tidak ada transaksi</td></tr>
                                    <?php endif ?>
                                    <?php foreach ($ledgerEntries as $row): ?>
                                        <tr>
                                            <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                            <td><?= esc($row['no_jurnal']) ?></td>
                                            <td><?= esc($row['detail_ket'] ?: $row['jurnal_ket']) ?></td>
                                            <td>
                                                <?php
                                                    $bm = ['umum'=>'primary','AJP'=>'info','penutup_bb'=>'warning','penutup_jp'=>'danger'];
                                                    $lm = ['umum'=>'Umum','AJP'=>'AJP','penutup_bb'=>'Ptup. BB','penutup_jp'=>'Ptup. JP'];
                                                ?>
                                                <span class="badge badge-<?= $bm[$row['tipe']] ?? 'secondary' ?>">
                                                    <?= $lm[$row['tipe']] ?? $row['tipe'] ?>
                                                </span>
                                            </td>
                                            <td class="text-right"><?= $row['debet'] > 0 ? number_format($row['debet'], 2, ',', '.') : '-' ?></td>
                                            <td class="text-right"><?= $row['kredit'] > 0 ? number_format($row['kredit'], 2, ',', '.') : '-' ?></td>
                                            <td class="text-right font-weight-bold <?= $row['saldo'] < 0 ? 'text-danger' : '' ?>">
                                                <?= number_format(abs($row['saldo']), 2, ',', '.') ?>
                                                <?= $row['saldo'] < 0 ? ' (-)' : '' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach ?>
                                </tbody>
                                <?php if (!empty($ledgerEntries)): ?>
                                <tfoot>
                                    <tr class="table-secondary font-weight-bold">
                                        <td colspan="4">Total</td>
                                        <td class="text-right"><?= number_format(array_sum(array_column($ledgerEntries, 'debet')), 2, ',', '.') ?></td>
                                        <td class="text-right"><?= number_format(array_sum(array_column($ledgerEntries, 'kredit')), 2, ',', '.') ?></td>
                                        <td class="text-right"><?= number_format(end($ledgerEntries)['saldo'] ?? 0, 2, ',', '.') ?></td>
                                    </tr>
                                </tfoot>
                                <?php endif ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif ?>
</div>

<!-- Modal Generate Jurnal Penutup -->
<?php if (!$isClosed_bb && user_permission('jurnal_penutup.generate')): ?>
<div class="modal fade" id="generateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= route('jurnal_penutup.generate') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-magic"></i> Generate Jurnal Penutup</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        Sistem akan generate entri penutup dari saldo akun Pendapatan dan Beban
                        dalam periode yang dipilih. Setelah generate, Anda bisa review sebelum konfirmasi.
                    </div>
                    <div class="form-group">
                        <label>Periode <span class="text-danger">*</span></label>
                        <input type="month" name="periode" class="form-control" value="<?= date('Y-m') ?>" required>
                        <small class="form-text text-muted">Format: YYYY-MM (contoh: <?= date('Y-m') ?>)</small>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Jurnal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-t') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <input type="text" name="keterangan" class="form-control"
                               placeholder="Opsional — otomatis diisi jika kosong">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-magic"></i> Generate
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$('#bbTable').DataTable({ pageLength: 25, order: [[0, 'asc']], columnDefs: [{ orderable: false, targets: 5 }] });
</script>
<?= $this->endSection() ?>
