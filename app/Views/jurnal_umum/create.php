<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Tambah Jurnal Umum</h2>
                <h5 class="text-white op-7 mb-2">Input entri jurnal baru</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.jurnal_umum') ?>" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if (session()->getFlashdata('errors') || session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?php foreach ((array)(session()->getFlashdata('errors') ?: [session()->getFlashdata('error')]) as $err): ?>
                <div><?= esc($err) ?></div>
            <?php endforeach ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <form action="<?= route('jurnal_umum.store') ?>" method="POST" id="formJurnal">
                        <?= csrf_field() ?>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label>Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control" value="<?= old('tanggal', date('Y-m-d')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label>Tipe Jurnal <span class="text-danger">*</span></label>
                                <select name="tipe" class="form-control" required>
                                    <option value="umum" <?= old('tipe') === 'umum' ? 'selected' : '' ?>>Umum</option>
                                    <option value="AJP" <?= old('tipe') === 'AJP' ? 'selected' : '' ?>>AJP (Ayat Jurnal Penyesuaian)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label>Keterangan</label>
                                <input type="text" name="keterangan" class="form-control" value="<?= old('keterangan') ?>" placeholder="Opsional">
                            </div>
                        </div>

                        <hr>
                        <h5>Detail Jurnal</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="detailTable">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:200px">No. Akun</th>
                                        <th>Nama Akun</th>
                                        <th>Keterangan</th>
                                        <th style="width:160px">Debet</th>
                                        <th style="width:160px">Kredit</th>
                                        <th style="width:50px"></th>
                                    </tr>
                                </thead>
                                <tbody id="detailBody">
                                    <tr class="detail-row">
                                        <td>
                                            <select name="no_akun[]" class="form-control form-control-sm coa-select" onchange="fillNama(this)">
                                                <option value="">-- Pilih Akun --</option>
                                                <?php foreach ($coa as $akun): ?>
                                                    <option value="<?= esc($akun['kode_akun']) ?>"
                                                            data-nama="<?= esc($akun['nama_akun']) ?>">
                                                        <?= esc($akun['kode_akun']) ?> - <?= esc($akun['nama_akun']) ?>
                                                    </option>
                                                <?php endforeach ?>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="nama_akun[]" class="form-control form-control-sm" readonly>
                                        </td>
                                        <td><input type="text" name="ket_detail[]" class="form-control form-control-sm"></td>
                                        <td><input type="number" name="debet[]" class="form-control form-control-sm amount" value="0" min="0" step="0.01" onchange="updateTotals()"></td>
                                        <td><input type="number" name="kredit[]" class="form-control form-control-sm amount" value="0" min="0" step="0.01" onchange="updateTotals()"></td>
                                        <td><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fa fa-minus"></i></button></td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-right font-weight-bold">Total</td>
                                        <td><span id="totalDebet" class="font-weight-bold text-success">0</span></td>
                                        <td><span id="totalKredit" class="font-weight-bold text-success">0</span></td>
                                        <td></td>
                                    </tr>
                                    <tr id="balanceRow" class="d-none">
                                        <td colspan="6" class="text-danger text-center font-weight-bold" id="balanceMsg"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <button type="button" class="btn btn-sm btn-secondary mb-3" id="addRow">
                            <i class="fa fa-plus"></i> Tambah Baris
                        </button>

                        <div class="d-flex justify-content-end mt-3">
                            <a href="<?= route('dashboard.jurnal_umum') ?>" class="btn btn-default mr-2">Batal</a>
                            <button type="submit" class="btn btn-primary" id="btnSave">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const coaOptions = <?= json_encode(array_map(fn($a) => ['kode' => $a['kode_akun'], 'nama' => $a['nama_akun']], $coa)) ?>;

function fillNama(sel) {
    const row   = sel.closest('tr');
    const nama  = sel.options[sel.selectedIndex]?.dataset?.nama ?? '';
    row.querySelector('input[name="nama_akun[]"]').value = nama;
}

function updateTotals() {
    let debet  = 0;
    let kredit = 0;
    document.querySelectorAll('#detailBody input[name="debet[]"]').forEach(el => debet += parseFloat(el.value) || 0);
    document.querySelectorAll('#detailBody input[name="kredit[]"]').forEach(el => kredit += parseFloat(el.value) || 0);

    const fmt = v => new Intl.NumberFormat('id-ID').format(v);
    document.getElementById('totalDebet').textContent  = fmt(debet);
    document.getElementById('totalKredit').textContent = fmt(kredit);

    const balRow = document.getElementById('balanceRow');
    const balMsg = document.getElementById('balanceMsg');
    if (Math.abs(debet - kredit) > 0.01) {
        balRow.classList.remove('d-none');
        balMsg.textContent = `⚠ Tidak balance! Selisih: ${fmt(Math.abs(debet - kredit))}`;
    } else {
        balRow.classList.add('d-none');
    }
}

function buildRowHtml() {
    const opts = coaOptions.map(a =>
        `<option value="${a.kode}" data-nama="${a.nama}">${a.kode} - ${a.nama}</option>`
    ).join('');
    return `<tr class="detail-row">
        <td><select name="no_akun[]" class="form-control form-control-sm coa-select" onchange="fillNama(this)">
            <option value="">-- Pilih Akun --</option>${opts}</select></td>
        <td><input type="text" name="nama_akun[]" class="form-control form-control-sm" readonly></td>
        <td><input type="text" name="ket_detail[]" class="form-control form-control-sm"></td>
        <td><input type="number" name="debet[]" class="form-control form-control-sm amount" value="0" min="0" step="0.01" onchange="updateTotals()"></td>
        <td><input type="number" name="kredit[]" class="form-control form-control-sm amount" value="0" min="0" step="0.01" onchange="updateTotals()"></td>
        <td><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fa fa-minus"></i></button></td>
    </tr>`;
}

document.getElementById('addRow').addEventListener('click', () => {
    document.getElementById('detailBody').insertAdjacentHTML('beforeend', buildRowHtml());
});

document.getElementById('detailBody').addEventListener('click', e => {
    if (e.target.closest('.remove-row')) {
        const rows = document.querySelectorAll('#detailBody .detail-row');
        if (rows.length > 1) {
            e.target.closest('tr').remove();
            updateTotals();
        }
    }
});

document.getElementById('formJurnal').addEventListener('submit', e => {
    let debet  = 0;
    let kredit = 0;
    document.querySelectorAll('#detailBody input[name="debet[]"]').forEach(el => debet += parseFloat(el.value) || 0);
    document.querySelectorAll('#detailBody input[name="kredit[]"]').forEach(el => kredit += parseFloat(el.value) || 0);
    if (Math.abs(debet - kredit) > 0.01) {
        e.preventDefault();
        alert('Total Debet dan Kredit harus sama sebelum menyimpan!');
    }
});
</script>
<?= $this->endSection() ?>
