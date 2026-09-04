<?php
/**
 * Penyaring bulan yang dipakai beberapa kartu grafik.
 *
 * Dipisah karena bentuknya sama persis di empat tempat, dan salinan yang
 * berbeda-beda nama fieldnya pernah membuat satu grafik tidak ikut tersaring.
 *
 * @var string $monthYear
 */
?>
<form class="btn-group ml-3" role="group">
    <input type="month" name="month_year" class="form-control form-control-sm"
           value="<?= esc($monthYear) ?>"
           style="color:black;width:auto;display:inline-block;margin-right:5px;">
    <button class="btn btn-secondary btn-sm" type="submit">
        <i class="fa fa-refresh"></i> Filter
    </button>
</form>
