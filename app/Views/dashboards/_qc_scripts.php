<?php
/**
 * Grafik dashboard QC: produksi harian perusahaannya.
 *
 * Versi sebelumnya menggambar DUA grafik. Yang kedua (`checkup2Chart`) menunjuk
 * canvas yang markup-nya sudah dikomentari, sehingga `getElementById()`
 * mengembalikan null dan `.getContext()` melempar — mematikan sisa skrip pada
 * halaman itu tanpa pesan apa pun di layar. Grafik yang tidak punya tempat
 * tampil tidak dipindahkan ke sini.
 *
 * @var array<int, array<string, mixed>> $penjahitChart
 */
?>
<script>
(function () {
    var el = document.getElementById('penjahitChart');
    if (!el) { return; }

    var production = [], labels = [];

    <?php foreach ($penjahitChart as $value): ?>
        labels.push(<?= json_encode('Tanggal ' . $value['days']) ?>);
        production.push(<?= (float) $value['production'] ?>);
    <?php endforeach ?>

    new Chart(el.getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Total Lot Produksi', data: production, backgroundColor: 'rgba(75, 192, 192, 0.5)' }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { beginAtZero: true, title: { display: true, text: 'Total Lot' } },
                x: { title: { display: true, text: 'Day' } }
            }
        }
    });
})();
</script>
