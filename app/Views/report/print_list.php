<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Print Report List') ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; margin: 20px; }
        h2 { text-align: center; margin-bottom: 4px; }
        h4 { text-align: center; margin-top: 0; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ccc; padding: 5px 7px; }
        th { background: #f0f0f0; text-align: center; }
        .text-center { text-align: center; }
        .text-right  { text-align: right; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <h2>LAPORAN DAFTAR NG3</h2>
    <?php if (!empty($filters['date_from']) || !empty($filters['date_to'])): ?>
    <h4>Periode: <?= esc($filters['date_from'] ?? '-') ?> s/d <?= esc($filters['date_to'] ?? '-') ?></h4>
    <?php endif; ?>
    <p class="text-center">Dicetak: <?= date('d/m/Y H:i') ?></p>

    <button onclick="window.print()" style="margin-bottom:12px;padding:6px 14px;cursor:pointer;">Print</button>

    <?php if (!empty($stats)): ?>
    <table style="width:auto;margin-bottom:10px;">
        <tr><th>Total Record</th><td><?= $stats['total'] ?? 0 ?></td></tr>
        <tr><th>Total Produksi</th><td><?= number_format($stats['total_production'] ?? 0) ?></td></tr>
        <tr><th>Total NG3</th><td><?= number_format($stats['total_ng3'] ?? 0) ?></td></tr>
    </table>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Tanggal</th>
                <th>Transaksi</th>
                <th>Produk</th>
                <th>Mesin</th>
                <th>Total Produksi</th>
                <th>OK</th>
                <th>NG</th>
                <th>Lot Produksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 0; foreach ($reports as $row): $no++; ?>
            <tr>
                <td class="text-center"><?= $no ?></td>
                <td><?= $row['date_fix'] ? date('d/m/Y', strtotime($row['date_fix'])) : '-' ?></td>
                <td><?= esc($row['transaction_code'] ?? '-') ?></td>
                <td><?= esc($row['product_name'] ?? '-') ?></td>
                <td><?= esc($row['machine_name'] ?? '-') ?></td>
                <td class="text-right"><?= number_format((int)($row['total_production'] ?? 0)) ?></td>
                <td class="text-right"><?= number_format((int)($row['total_ok3'] ?? $row['total_ok1'] ?? 0)) ?></td>
                <td class="text-right"><?= number_format((int)($row['total_ng3'] ?? $row['total_ng1'] ?? 0)) ?></td>
                <td><?= esc($row['lot_produksi'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($reports)): ?>
            <tr><td colspan="9" class="text-center">Tidak ada data.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
