<?php

/**
 * Bilah aksi massal + kerangka modalnya.
 *
 * Dipakai dengan menetapkan dua variabel sebelum menyertakannya:
 *
 *     <?php $bulkModule = 'products'; $bulkTable = '#productsTable'; ?>
 *     <?= $this->include('partials/_bulk_toolbar') ?>
 *
 * Seluruh keterangan dititipkan sebagai atribut `data-` pada satu elemen, supaya
 * `partials/_bulk_scripts` dapat dipakai apa adanya tanpa menerima variabel PHP
 * mana pun — tiga puluh layar `dashboards/` selama ini menyalin JS-nya
 * masing-masing, dan itulah yang membuat perbaikan di satu layar tidak pernah
 * sampai ke layar lain.
 *
 * @var string $bulkModule kunci modul di Config\BulkEditMap
 * @var string $bulkTable  selector tabel DataTables pada layar ini
 */

$bulkModule = $bulkModule ?? null;
$bulkTable  = $bulkTable  ?? null;

if ($bulkModule === null || $bulkTable === null) {
    return;
}

$bulkMap   = config(\Config\BulkEditMap::class);
$bulkEntry = $bulkMap->module($bulkModule);

// Tombolnya tidak ditampilkan kepada yang tidak berhak. Penolakan sesungguhnya
// tetap di sisi server (`BulkUpdateService::assertPermitted`); yang di sini
// hanya supaya layarnya tidak menawarkan pekerjaan yang pasti ditolak.
if ($bulkEntry === null || ! user_permission($bulkMap->permissionFor($bulkEntry))) {
    return;
}
?>

<div id="bulkBar"
     class="d-inline-flex align-items-center"
     data-module="<?= esc($bulkModule, 'attr') ?>"
     data-table="<?= esc($bulkTable, 'attr') ?>"
     data-label="<?= esc($bulkEntry['label'], 'attr') ?>"
     data-fields-url="<?= esc(route_to('bulk_edit.fields', $bulkModule), 'attr') ?>"
     data-apply-url="<?= esc(route_to('bulk_edit.apply', $bulkModule), 'attr') ?>"
     data-csrf-name="<?= esc(csrf_token(), 'attr') ?>"
     data-csrf-hash="<?= esc(csrf_hash(), 'attr') ?>">
    <span id="bulkCount" class="text-white op-7 mr-2 d-none">0 dipilih</span>
    <button type="button" id="bulkEditBtn" class="btn btn-white btn-border btn-round mr-2" disabled>
        <i class="fa fa-layer-group"></i> Ubah Massal
    </button>
</div>

<div class="modal fade" id="bulkEditModal" tabindex="-1" role="dialog" aria-labelledby="bulkEditModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bulkEditModalLabel">Ubah Massal</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="bulkEditForm" autocomplete="off">
                <div class="modal-body">
                    <div id="bulkAlert" class="alert alert-danger d-none" role="alert"></div>

                    <p class="mb-3">
                        <strong id="bulkSelectedCount">0</strong> baris terpilih akan diubah.
                    </p>

                    <div class="form-group">
                        <label for="bulkField">Kolom yang diubah</label>
                        <select class="form-control" id="bulkField" name="field" required>
                            <option value="">Memuat…</option>
                        </select>
                    </div>

                    <div class="form-group" id="bulkValueGroup">
                        <label for="bulkValue">Nilai baru</label>
                        <div id="bulkValueControl"></div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="bulkReason">Alasan <span class="text-muted">(opsional, tercatat di jejak audit)</span></label>
                        <input type="text" class="form-control" id="bulkReason" name="reason" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="bulkSubmit">Terapkan</button>
                </div>
            </form>
        </div>
    </div>
</div>
