<?php

/**
 * Perilaku bilah aksi massal.
 *
 * Disertakan di section `scripts`, SETELAH layar itu memanggil `.DataTable()`
 * atas tabelnya sendiri. Tidak menerima variabel PHP apa pun — seluruh
 * keterangan dibaca dari atribut `data-` pada `#bulkBar`, sehingga satu berkas
 * ini melayani seluruh layar master data.
 */
?>
<script>
(function () {
    var bar = document.getElementById('bulkBar');
    if (!bar) { return; }

    var $bar     = $(bar);
    var table    = $($bar.data('table')).DataTable();
    var csrfName = $bar.data('csrf-name');
    var csrfHash = $bar.data('csrf-hash');
    var fields   = [];

    // `table.$()` mencari ke SELURUH baris, termasuk yang sedang tidak ada di
    // DOM karena paginasi. Selector jQuery biasa hanya mengenai halaman aktif,
    // sehingga "Pilih Semua" di halaman 2 diam-diam hanya memilih 10 baris.
    function checkedBoxes() {
        return table.$('input.bulk-check:checked');
    }

    function selectedIds() {
        return checkedBoxes().map(function () { return this.value; }).get();
    }

    function refreshState() {
        // Yang dikirim ke server adalah SELURUH yang tercentang, termasuk baris
        // yang sedang tersaring keluar — pilihan bertahan saat operator mengetik
        // di kotak cari. Tetapi keadaan kotak induk dihitung hanya dari baris
        // yang tampak, karena itulah yang dikenai "Pilih Semua".
        var $visible      = table.rows({ search: 'applied' }).nodes().to$().find('input.bulk-check');
        var visibleTotal  = $visible.length;
        var visibleChecked = $visible.filter(':checked').length;
        var checked        = checkedBoxes().length;

        $('#bulkCount')
            .text(checked + ' dipilih')
            .toggleClass('d-none', checked === 0);
        $('#bulkEditBtn').prop('disabled', checked === 0);

        var master = document.getElementById('bulkSelectAll');
        if (master) {
            master.checked = visibleTotal > 0 && visibleChecked === visibleTotal;
            master.indeterminate = visibleChecked > 0 && visibleChecked < visibleTotal;
        }
    }

    $(document).on('change', '#bulkSelectAll', function () {
        var checked = this.checked;
        table.rows({ search: 'applied' }).nodes().to$()
            .find('input.bulk-check').prop('checked', checked);
        refreshState();
    });

    $($bar.data('table')).on('change', 'input.bulk-check', refreshState);

    // Baris yang tersaring keluar tetap tercentang di memori DataTables; hitungan
    // disegarkan tiap gambar ulang supaya angkanya selalu jujur.
    table.on('draw', refreshState);
    refreshState();

    function renderValueControl(field) {
        var $wrap = $('#bulkValueControl').empty();

        if (!field) { return; }

        var $control;

        if (field.type === 'select' || field.type === 'enum') {
            $control = $('<select class="form-control" id="bulkValue" name="value" required></select>');
            if (field.nullable) {
                $control.append($('<option></option>').val('').text('— Kosongkan —'));
            } else {
                $control.append($('<option></option>').val('').text('Pilih ' + field.label));
            }
            (field.options || []).forEach(function (option) {
                $control.append($('<option></option>').val(option.value).text(option.label));
            });
        } else if (field.type === 'date') {
            $control = $('<input type="date" class="form-control" id="bulkValue" name="value">');
            $control.prop('required', !field.nullable);
        } else {
            $control = $('<input type="text" class="form-control" id="bulkValue" name="value" maxlength="255">');
            $control.prop('required', !field.nullable);
        }

        $wrap.append($control);
    }

    function showError(message) {
        $('#bulkAlert').removeClass('d-none').text(message);
    }

    function clearError() {
        $('#bulkAlert').addClass('d-none').text('');
    }

    $('#bulkEditBtn').on('click', function () {
        clearError();
        $('#bulkSelectedCount').text(selectedIds().length);
        $('#bulkField').html('<option value="">Memuat…</option>');
        $('#bulkValueControl').empty();
        $('#bulkEditModal').modal('show');

        $.getJSON($bar.data('fields-url'))
            .done(function (response) {
                if (response.csrf) { csrfHash = response.csrf.hash; }

                if (!response.ok || !response.fields.length) {
                    showError('Tidak ada kolom yang boleh Anda ubah massal di layar ini.');
                    $('#bulkField').html('');
                    $('#bulkSubmit').prop('disabled', true);
                    return;
                }

                fields = response.fields;
                $('#bulkSubmit').prop('disabled', false);

                var $select = $('#bulkField').empty()
                    .append($('<option></option>').val('').text('Pilih kolom'));

                fields.forEach(function (field) {
                    $select.append($('<option></option>').val(field.name).text(field.label));
                });
            })
            .fail(function (xhr) {
                var payload = xhr.responseJSON || {};
                showError(payload.message || 'Gagal memuat daftar kolom.');
                $('#bulkSubmit').prop('disabled', true);
            });
    });

    $('#bulkField').on('change', function () {
        var name = this.value;
        renderValueControl(fields.filter(function (field) { return field.name === name; })[0]);
    });

    $('#bulkEditForm').on('submit', function (event) {
        event.preventDefault();
        clearError();

        var ids = selectedIds();
        if (!ids.length) {
            showError('Tidak ada baris yang dipilih.');
            return;
        }

        var payload = {
            ids: ids,
            field: $('#bulkField').val(),
            value: $('#bulkValue').val(),
            reason: $('#bulkReason').val()
        };

        // Token dikirim sebagai field biasa, sama seperti `csrf_field()` pada
        // form. Karena `tokenRandomize` dan `regenerate` keduanya menyala, hash
        // hanya sah sekali — nilai baru dari respons dipakai untuk permintaan
        // berikutnya, supaya ubah-massal kedua tanpa memuat ulang halaman tidak
        // ditolak tanpa sebab yang terlihat.
        payload[csrfName] = csrfHash;

        $('#bulkSubmit').prop('disabled', true).text('Menyimpan…');

        $.ajax({
            url: $bar.data('apply-url'),
            method: 'POST',
            data: payload,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            dataType: 'json'
        })
            .done(function (response) {
                if (response.csrf) { csrfHash = response.csrf.hash; }

                if (!response.ok) {
                    showError(response.message || 'Perubahan massal gagal.');
                    return;
                }

                sessionStorage.setItem('bulkFlash', response.message);
                window.location.reload();
            })
            .fail(function (xhr) {
                var payload = xhr.responseJSON || {};
                if (payload.csrf) { csrfHash = payload.csrf.hash; }
                showError(payload.message || 'Perubahan massal gagal dijalankan.');
            })
            .always(function () {
                $('#bulkSubmit').prop('disabled', false).text('Terapkan');
            });
    });

    // Hasilnya diumumkan setelah halaman dimuat ulang, memakai `bootstrap-notify`
    // yang sudah dimuat layout sejak lama tetapi belum pernah dipanggil.
    var flash = sessionStorage.getItem('bulkFlash');
    if (flash) {
        sessionStorage.removeItem('bulkFlash');
        if ($.notify) {
            $.notify({ message: flash }, { type: 'success', placement: { from: 'top', align: 'right' } });
        } else {
            $('.page-inner').first().prepend(
                '<div class="alert alert-success alert-dismissible fade show">' + flash +
                '<button type="button" class="close" data-dismiss="alert">&times;</button></div>'
            );
        }
    }
})();
</script>
