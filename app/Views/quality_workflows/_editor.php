<?php
/**
 * Penyunting alur QC (AUDIT_AND_REFACTOR.md §45, §51, §68, §90).
 *
 * Dipisah sebagai partial agar dapat dirender dan diuji berdiri sendiri —
 * halaman penuhnya meng-`extend` layout dashboard.
 *
 * Dua hal sengaja dinyatakan di layar, bukan hanya dijaga di belakang:
 *
 *   - menyimpan berarti menerbitkan REVISI. Alur yang lama tidak hilang, dan
 *     catatan QC yang menunjuk tahapnya tetap terbaca (§90);
 *   - tahap akhir menentukan kapan hasil produksi masuk persediaan FG (§51).
 *     Tanpa itu, orang akan menandainya sembarangan.
 *
 * Ditambahkan pada port ini: kolom **Petugas** per tahap. Inilah tempat "QC ini
 * pegang tahap berapa" ditetapkan (§4) — sebelumnya jawabannya dipahat pada nama
 * role `admin_checkup2`/`admin_checkup3`, yang tidak dapat menyatakan tahap
 * keempat dan tidak dapat berbeda antar perusahaan.
 *
 * @var list<array<string, mixed>>                          $workflows
 * @var array<string, list<array{id:int, username:string}>> $candidates
 */

// Partial ini dirender berdiri sendiri oleh `QualityWorkflowViewTest`, yang
// menyuapkan `$workflows` saja. Kandidat petugas bersifat tambahan — tanpanya
// layar tetap menampilkan alurnya, hanya tanpa pilihan penugasan. Yang TIDAK
// boleh terjadi adalah partial ini melempar dan menyembunyikan seluruh layar
// hanya karena satu daftar pelengkap tidak dikirim.
$candidates ??= [];

/** Nama pengguna per id, untuk menampilkan petugas tanpa query tambahan. */
$usernameById = [];

foreach ($candidates as $list) {
    foreach ($list as $candidate) {
        $usernameById[$candidate['id']] = $candidate['username'];
    }
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title d-inline">Alur QC yang Berlaku</h4>
            </div>
            <div class="card-body">
                <p class="text-muted" style="font-size:12px;">
                    Tiap subcon boleh punya alur pemeriksaan sendiri. Yang belum punya memakai
                    <strong>alur bawaan</strong> &mdash; dinyatakan apa adanya di bawah, bukan
                    dibiarkan kosong seolah tidak punya alur.
                    <br>
                    Tahap yang ditandai <strong>akhir</strong> menentukan kapan hasil produksi masuk
                    persediaan FG. Tiga tahap pertama tetap terisi ke kolom lama; tahap keempat dan
                    seterusnya hanya tersimpan pada catatan tahap &mdash; dan itu cukup.
                    <br>
                    Mengubah alur menerbitkan <strong>revisi baru</strong>; yang lama
                    <strong>tidak dihapus</strong>, hanya berhenti berlaku. Catatan QC yang menunjuk
                    tahapnya karena itu tetap terbaca apa adanya. Penugasan petugas ikut terbawa ke
                    revisi baru, dicocokkan lewat urutan tahapnya.
                    <br>
                    <strong>Petugas</strong> menentukan siapa yang boleh menutup tahap itu. Yang
                    dipilih adalah <strong>karyawan perusahaan itu yang punya akun login</strong>
                    &mdash; daftarnya berasal dari layar <em>Employees</em>, tempat karyawan dan
                    akunnya dibuat sekaligus.
                    <br>
                    Tahap <strong>tanpa petugas tidak dapat dijalankan siapa pun</strong>, dan lot
                    akan berhenti di sana. Kecuali <strong>tahap pertama</strong>: ia dicatat
                    pelaksana produksi saat membuat lot, bukan oleh QC, jadi memang dibiarkan
                    kosong.
                </p>

                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Subcon</th>
                                <th>Alur</th>
                                <th style="width:110px;">Revisi</th>
                                <th>Tahap</th>
                                <th style="width:170px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($workflows as $row): ?>
                            <tr>
                                <td>
                                    <?= esc($row['subcon_name']) ?>
                                    <?php if ($row['inherited']): ?>
                                        <span class="badge badge-secondary">memakai alur bawaan</span>
                                    <?php endif ?>
                                </td>
                                <td><?= esc($row['workflow']['name'] ?? '-') ?></td>
                                <td>
                                    <?php if ($row['workflow'] === null): ?>
                                        <span class="text-danger">belum ada</span>
                                    <?php else: ?>
                                        Rev <?= (int) $row['workflow']['revision'] ?>
                                    <?php endif ?>
                                </td>
                                <td>
                                    <?php foreach (($row['workflow']['steps'] ?? []) as $step): ?>
                                        <?php
                                        $names = array_values(array_filter(array_map(
                                            static fn (int $id): ?string => $usernameById[$id] ?? null,
                                            $step['assignees'] ?? [],
                                        )));
                                        ?>
                                        <div class="mb-1">
                                            <span class="badge <?= db_bool($step['is_final']) ? 'badge-success' : 'badge-light' ?>">
                                                <?= (int) $step['sequence'] ?>. <?= esc($step['stage_name']) ?><?= db_bool($step['is_final']) ? ' (akhir)' : '' ?>
                                            </span>
                                            <?php if ($names !== []): ?>
                                                <small class="text-muted"><?= esc(implode(', ', $names)) ?></small>
                                            <?php elseif ((int) $step['sequence'] === 1): ?>
                                                <small class="text-muted">dicatat pelaksana produksi</small>
                                            <?php else: ?>
                                                <small class="text-danger">
                                                    <i class="fa fa-exclamation-triangle"></i>
                                                    belum ada petugas &mdash; lot akan berhenti di sini
                                                </small>
                                            <?php endif ?>
                                        </div>
                                    <?php endforeach ?>
                                </td>
                                <td>
                                    <?php if (user_permission('quality_workflows.edit')): ?>
                                        <button type="button" class="btn btn-sm btn-primary"
                                                onclick='editWorkflow(<?= json_encode([
                                                    "subcon_id"   => $row["subcon_id"],
                                                    "subcon_name" => $row["subcon_name"],
                                                    "name"        => $row["workflow"]["name"] ?? "Alur QC",
                                                    "steps"       => array_map(static fn (array $s): array => [
                                                        "stage_name" => $s["stage_name"],
                                                        "is_final"   => db_bool($s["is_final"]),
                                                        "assignees"  => array_map("intval", $s["assignees"] ?? []),
                                                    ], $row["workflow"]["steps"] ?? []),
                                                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            Susun Revisi
                                        </button>
                                    <?php endif ?>
                                    <a class="btn btn-sm btn-link"
                                       href="<?= base_url("dashboard/quality-workflow/revisions") ?>?subcon_id=<?= $row['subcon_id'] ?>">
                                        Riwayat
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (user_permission('quality_workflows.edit')): ?>
<div class="modal fade" id="workflowModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Susun Revisi Alur QC &mdash; <span id="wfSubconName"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
            </div>
            <form action="<?= route_to('quality_workflows.save') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="subcon_id" id="wfSubconId">

                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        Menyimpan akan menerbitkan <strong>revisi baru</strong>. Alur yang berlaku
                        sekarang tidak dihapus &mdash; ia berhenti berlaku, sehingga catatan QC yang
                        menunjuk tahapnya tetap terbaca apa adanya.
                    </div>

                    <div class="form-group">
                        <label>Nama alur</label>
                        <input type="text" class="form-control" name="name" id="wfName" required>
                    </div>

                    <div class="form-group">
                        <label>Berlaku mulai</label>
                        <input type="date" class="form-control" name="effective_from" value="<?= date('Y-m-d') ?>">
                    </div>

                    <label>Tahap</label>
                    <table class="table table-sm" id="wfSteps">
                        <thead>
                            <tr>
                                <th style="width:40px;">#</th>
                                <th>Nama tahap</th>
                                <th style="width:38%;" title="Kosong berarti terbuka untuk semua QC perusahaan ini">Petugas</th>
                                <th style="width:70px;" title="Tahap yang menentukan kapan FG masuk persediaan">Akhir</th>
                                <th style="width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>

                    <button type="button" class="btn btn-sm btn-info" id="wfAddStep">
                        <i class="fa fa-plus"></i> Tambah tahap
                    </button>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Terbitkan Revisi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    // Kandidat petugas per perusahaan. Sudah disaring di sisi server: hanya
    // pengguna berkedudukan QC yang menjadi anggota AKTIF perusahaan itu (§5).
    var CANDIDATES = <?= json_encode($candidates, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG) ?>;
    var currentCandidates = [];

    function escapeHtml(text) {
        return $('<div>').text(text == null ? '' : text).html();
    }

    function assigneeCell(step, i) {
        if (!currentCandidates.length) {
            // Perusahaan tanpa karyawan QC berakun, atau alur bawaan yang memang
            // tidak boleh punya petugas. Dikatakan apa adanya, beserta jalan
            // keluarnya — kotak kosong tanpa keterangan hanya tampak rusak.
            return '<td class="align-middle"><small class="text-danger">' +
                'Belum ada karyawan QC berakun di perusahaan ini. Buat dulu di layar ' +
                '<b>Employees</b>, lalu tahap ini dapat ditugaskan.' +
                '</small></td>';
        }

        var selected = step.assignees || [];
        var options = currentCandidates.map(function (c) {
            var isOn = selected.indexOf(c.id) !== -1;
            return '<option value="' + c.id + '"' + (isOn ? ' selected' : '') + '>' +
                escapeHtml(c.username) + '</option>';
        }).join('');

        // Ukuran kotak mengikuti jumlah kandidat supaya seluruh pilihan
        // terlihat sekaligus; menggulir daftar tiga nama tidak masuk akal.
        var size = Math.min(Math.max(currentCandidates.length, 2), 5);

        return '<td>' +
            '<select multiple class="form-control form-control-sm" name="assignees[' + i + '][]"' +
            ' size="' + size + '">' + options + '</select>' +
            (i === 0
                ? '<small class="text-muted">tahap pertama dicatat pelaksana produksi</small>'
                : '<small class="text-danger">kosong = tahap ini tidak dapat dijalankan siapa pun</small>') +
            '</td>';
    }

    function render(steps) {
        var body = $('#wfSteps tbody').empty();

        steps.forEach(function (step, i) {
            body.append(
                '<tr>' +
                '<td class="align-middle">' + (i + 1) + '</td>' +
                '<td><input type="text" class="form-control form-control-sm" name="stage_name[]"' +
                    ' value="' + escapeHtml(step.stage_name) + '" required></td>' +
                assigneeCell(step, i) +
                // Tepat satu tahap boleh menjadi akhir — radio, bukan checkbox,
                // supaya bentuknya sendiri yang mencegah dua tahap akhir.
                '<td class="text-center align-middle">' +
                    '<input type="radio" name="final_index" value="' + i + '"' +
                    (step.is_final ? ' checked' : '') + '></td>' +
                '<td class="text-center align-middle">' +
                    '<button type="button" class="btn btn-link btn-danger btn-sm wf-drop"><i class="fa fa-times"></i></button>' +
                '</td>' +
                '</tr>'
            );
        });
    }

    function collect() {
        var steps = [];

        $('#wfSteps tbody tr').each(function () {
            var row = $(this);

            steps.push({
                stage_name: row.find('input[name="stage_name[]"]').val(),
                is_final: row.find('input[name="final_index"]').is(':checked'),
                // Dipungut ulang setiap kali baris disusun ulang. Tanpa ini,
                // menambah satu tahap akan menghapus petugas yang sudah dipilih
                // pada tahap-tahap sebelumnya — indeks nama fieldnya bergeser
                // dan pilihannya ikut hilang bersama HTML lama.
                assignees: (row.find('select').val() || []).map(Number)
            });
        });

        return steps;
    }

    window.editWorkflow = function (row) {
        $('#wfSubconId').val(row.subcon_id === null ? '' : row.subcon_id);
        $('#wfSubconName').text(row.subcon_name);
        $('#wfName').val(row.name);

        currentCandidates = CANDIDATES[String(row.subcon_id)] || [];

        render(row.steps.length ? row.steps : [{ stage_name: '', is_final: true, assignees: [] }]);
        $('#workflowModal').modal('show');
    };

    $('#wfAddStep').on('click', function () {
        var steps = collect();
        steps.push({ stage_name: '', is_final: false, assignees: [] });
        render(steps);
    });

    $('#wfSteps').on('click', '.wf-drop', function () {
        var steps = collect();
        steps.splice($(this).closest('tr').index(), 1);

        if (!steps.length) {
            alert('Alur QC harus punya sekurang-kurangnya satu tahap.');
            return;
        }

        // Kalau tahap akhir yang dihapus, yang terakhir menggantikannya —
        // membiarkannya tanpa tahap akhir akan membuat produksi mandek (§51).
        if (!steps.some(function (s) { return s.is_final; })) {
            steps[steps.length - 1].is_final = true;
        }

        render(steps);
    });
})();
</script>
<?php endif ?>
