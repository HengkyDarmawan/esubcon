<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold"><?= esc($pivot['label']) ?></h2>
                <h5 class="text-white op-7 mb-2">
                    Pilih beberapa <?= esc(strtolower($pivot['left']['label'])) ?> dan beberapa
                    <?= esc(strtolower($pivot['right']['label'])) ?>, lalu hubungkan sekaligus.
                </h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route_to($pivot['listRoute']) ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-list"></i> Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?= $this->include('material_requests/_flash') ?>

    <form method="post" action="<?= route_to('bulk_edit.link', $pivotKey) ?>" id="linkForm">
        <?= csrf_field() ?>

        <div class="row mt--2">
            <?php
            $panels = [
                ['side' => 'left',  'name' => 'left_ids[]',  'items' => $left,  'meta' => $pivot['left']],
                ['side' => 'right', 'name' => 'right_ids[]', 'items' => $right, 'meta' => $pivot['right']],
            ];
            ?>
            <?php foreach ($panels as $panel): ?>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title mb-0"><?= esc($panel['meta']['label']) ?></h4>
                                <span class="badge badge-primary ml-auto" id="count-<?= $panel['side'] ?>">0</span>
                            </div>
                            <div class="mt-2 d-flex">
                                <input type="text"
                                       class="form-control panel-search"
                                       data-side="<?= $panel['side'] ?>"
                                       placeholder="Cari <?= esc(strtolower($panel['meta']['label']), 'attr') ?>…">
                                <button type="button"
                                        class="btn btn-dark ml-2 panel-toggle"
                                        data-side="<?= $panel['side'] ?>">Pilih Semua</button>
                            </div>
                        </div>
                        <div class="card-body" style="max-height: 420px; overflow-y: auto;">
                            <?php if ($panel['items'] === []): ?>
                                <p class="text-muted mb-0">Tidak ada data yang dapat dipilih.</p>
                            <?php else: ?>
                                <?php foreach ($panel['items'] as $id => $label): ?>
                                    <div class="custom-control custom-checkbox mb-2 panel-row" data-side="<?= $panel['side'] ?>">
                                        <input type="checkbox"
                                               class="custom-control-input panel-check"
                                               data-side="<?= $panel['side'] ?>"
                                               id="<?= $panel['side'] ?>-<?= (int) $id ?>"
                                               name="<?= $panel['name'] ?>"
                                               value="<?= (int) $id ?>">
                                        <label class="custom-control-label" for="<?= $panel['side'] ?>-<?= (int) $id ?>">
                                            <?= esc($label) ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-body d-flex align-items-center flex-wrap">
                <div class="mr-auto">
                    <h4 class="mb-1" id="summary">Belum ada yang dipilih.</h4>
                    <p class="text-muted mb-0" id="summaryDetail">
                        Hubungan yang sudah ada akan dilewati, jadi mengulang perintah ini aman.
                    </p>
                </div>
                <div class="d-flex align-items-center">
                    <input type="text"
                           class="form-control mr-2"
                           name="reason"
                           maxlength="255"
                           placeholder="Alasan (opsional)">
                    <button type="submit" class="btn btn-primary" id="linkSubmit" disabled>
                        <i class="fa fa-link"></i> Hubungkan
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    // Pasangan yang sudah terhubung, supaya ringkasannya menyebut berapa yang
    // benar-benar baru — bukan sekadar hasil kali dua angka.
    var existing = new Set(<?= json_encode($existing, JSON_UNESCAPED_UNICODE) ?>);

    function idsOf(side) {
        return $('.panel-check[data-side="' + side + '"]:checked').map(function () {
            return this.value;
        }).get();
    }

    function refresh() {
        var left  = idsOf('left');
        var right = idsOf('right');

        $('#count-left').text(left.length);
        $('#count-right').text(right.length);

        var total = left.length * right.length;
        var already = 0;

        left.forEach(function (l) {
            right.forEach(function (r) {
                if (existing.has(l + ':' + r)) { already++; }
            });
        });

        var fresh = total - already;

        if (total === 0) {
            $('#summary').text('Belum ada yang dipilih.');
            $('#summaryDetail').text('Hubungan yang sudah ada akan dilewati, jadi mengulang perintah ini aman.');
        } else {
            $('#summary').text(
                left.length + ' × ' + right.length + ' = ' + total + ' kombinasi, ' + fresh + ' hubungan baru.'
            );
            $('#summaryDetail').text(
                already > 0 ? already + ' di antaranya sudah terhubung dan akan dilewati.'
                            : 'Belum ada yang terhubung sebelumnya.'
            );
        }

        $('#linkSubmit').prop('disabled', fresh === 0);
    }

    $(document).on('change', '.panel-check', refresh);

    $('.panel-search').on('input', function () {
        var side  = $(this).data('side');
        var query = this.value.toLowerCase();

        $('.panel-row[data-side="' + side + '"]').each(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(query) !== -1);
        });
    });

    // "Pilih Semua" hanya mengenai baris yang sedang tampak — kalau tidak,
    // mengetik pencarian lalu menekannya akan diam-diam memilih ribuan baris
    // yang tidak dilihat operator.
    $('.panel-toggle').on('click', function () {
        var side    = $(this).data('side');
        var $rows   = $('.panel-row[data-side="' + side + '"]:visible').find('.panel-check');
        var turnOn  = $rows.filter(':checked').length < $rows.length;

        $rows.prop('checked', turnOn);
        refresh();
    });

    refresh();
});
</script>
<?= $this->endSection() ?>
