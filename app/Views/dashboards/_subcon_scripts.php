<?php
/**
 * Grafik dashboard SUBCON: produksi vs pengiriman harian, dan sebaran stok
 * produk perusahaan ini.
 *
 * @var array<int, array<string, mixed>>  $penjahitChart
 * @var list<array<string, mixed>>        $allProducts
 */
?>
<script>
(function () {
    var trend = document.getElementById('penjahitChart');

    if (trend) {
        var production = [], delivery = [], labels = [];

        <?php foreach ($penjahitChart as $value): ?>
            labels.push(<?= json_encode('Tanggal ' . $value['days']) ?>);
            production.push(<?= (float) $value['production'] ?>);
            delivery.push(<?= (float) $value['delivery'] ?>);
        <?php endforeach ?>

        new Chart(trend.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Production', data: production, backgroundColor: 'rgba(75, 192, 192, 0.7)' },
                    { label: 'Delivery',   data: delivery,   backgroundColor: 'rgba(54, 162, 235, 0.7)' }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' } },
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: 'Total' } },
                    x: { title: { display: true, text: 'Date' } }
                }
            }
        });
    }

    var donut = document.getElementById('penjahit2Chart');

    if (donut) {
        var qty = [], names = [];

        <?php foreach ($allProducts as $value): ?>
            names.push(<?= json_encode($value['name'] . ' (' . ($value['unit_name'] ?? '-') . ')') ?>);
            qty.push(<?= (float) $value['quantity'] ?>);
        <?php endforeach ?>

        new Chart(donut.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: names,
                datasets: [{
                    label: 'Product',
                    data: qty,
                    backgroundColor: [
                        'rgb(255, 99, 132)', 'rgb(54, 162, 235)', 'rgb(255, 205, 86)',
                        'rgb(255, 99, 100)', 'rgb(54, 162, 200)', 'rgb(255, 205, 50)'
                    ]
                }]
            },
            // Doughnut tidak punya sumbu. Opsi `scales` pada versi sebelumnya
            // hanya diabaikan diam-diam, dan menyalinnya ke sini akan
            // meneruskan kesan bahwa ia berpengaruh.
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' } }
            }
        });
    }

    if ($.fn.DataTable && $('#table-product').length) {
        $('#table-product').DataTable({ order: [], columnDefs: [] });
    }
})();
</script>
