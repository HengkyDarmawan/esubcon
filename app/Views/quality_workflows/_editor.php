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
 * @var list<array<string, mixed>> $workflows
 */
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
                    tahapnya karena itu tetap terbaca apa adanya.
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
                                        <span class="badge <?= db_bool($step['is_final']) ? 'badge-success' : 'badge-light' ?>">
                                            <?= (int) $step['sequence'] ?>. <?= esc($step['stage_name']) ?><?= db_bool($step['is_final']) ? ' (akhir)' : '' ?>
                                        </span>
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

    function render(steps) {
        var body = $('#wfSteps tbody').empty();

        steps.forEach(function (step, i) {
            body.append(
                '<tr>' +
                '<td class="align-middle">' + (i + 1) + '</td>' +
                '<td><input type="text" class="form-control form-control-sm" name="stage_name[]"' +
                    ' value="' + $('<div>').text(step.stage_name || '').html() + '" required></td>' +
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

        $('#wfSteps tbody tr').each(function (i) {
            steps.push({
                stage_name: $(this).find('input[name="stage_name[]"]').val(),
                is_final: $(this).find('input[name="final_index"]').is(':checked')
            });
        });

        return steps;
    }

    window.editWorkflow = function (row) {
        $('#wfSubconId').val(row.subcon_id === null ? '' : row.subcon_id);
        $('#wfSubconName').text(row.subcon_name);
        $('#wfName').val(row.name);

        render(row.steps.length ? row.steps : [{ stage_name: '', is_final: true }]);
        $('#workflowModal').modal('show');
    };

    $('#wfAddStep').on('click', function () {
        var steps = collect();
        steps.push({ stage_name: '', is_final: false });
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
