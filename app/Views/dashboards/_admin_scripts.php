<?php
/**
 * Grafik dashboard SUPER_ADMIN dan PRINCIPAL.
 *
 * Keduanya memakai grafik yang sama — produksi, pengiriman, dan selisihnya per
 * perusahaan — hanya dengan himpunan perusahaan yang berbeda: admin melihat
 * semuanya, principal melihat yang boleh dilihatnya. Perbedaan itu sudah
 * diselesaikan di controller lewat `visibleSubcons()`, jadi tidak perlu ada dua
 * salinan skrip yang berbeda beberapa baris.
 *
 * @var array<int, array<string, mixed>> $adminChart
 */
?>
<script>
(function () {
    var el = document.getElementById('adminChart');
    if (!el) { return; }

    var production = [], delivery = [], ots = [], labels = [];

    <?php foreach ($adminChart as $value): ?>
        production.push(<?= (float) $value['production'] ?>);
        delivery.push(<?= (float) $value['delivery'] ?>);
        ots.push(<?= (float) $value['ots'] ?>);
        labels.push(<?= json_encode((string) $value['month']) ?>);
    <?php endforeach ?>

    new Chart(el.getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Production',  data: production, backgroundColor: 'rgba(75, 192, 192, 0.7)' },
                { label: 'Delivery',    data: delivery,   backgroundColor: 'rgba(54, 162, 235, 0.7)' },
                { label: 'Outstanding', data: ots,        backgroundColor: 'rgba(255, 99, 132, 0.7)' }
            ]
        },
        options: {
            responsive: true,
            interaction: { intersect: false },
            scales: {
                y: { beginAtZero: true, title: { display: true, text: 'Quantity' } },
                x: { title: { display: true, text: 'Company' } }
            },
            plugins: {
                title: { display: true, text: 'Qty per Company' },
                legend: { position: 'top' }
            }
        }
    });

    if ($.fn.DataTable && $('#table-product2').length) {
        $('#table-product2').DataTable({ order: [], columnDefs: [] });
    }
})();
</script>
