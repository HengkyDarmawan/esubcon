<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Print Report') ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        h2 { text-align: center; margin-bottom: 4px; }
        h4 { text-align: center; margin-top: 0; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; }
        th { background: #f0f0f0; text-align: left; }
        .text-center { text-align: center; }
        .badge { padding: 2px 6px; border-radius: 4px; font-size: 11px; color: #fff; }
        .badge-success { background: #28a745; }
        .badge-warning { background: #ffc107; color: #000; }
        .badge-danger  { background: #dc3545; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <h2>LAPORAN DETAIL NG3</h2>
    <h4><?= esc($report['product_name'] ?? '') ?></h4>
    <p class="text-center">Dicetak: <?= date('d/m/Y H:i') ?></p>

    <button onclick="window.print()" style="margin-bottom:12px;padding:6px 14px;cursor:pointer;">Print</button>

    <table>
        <tr><th width="35%">Tanggal</th><td><?= $report['date_fix'] ? date('d/m/Y', strtotime($report['date_fix'])) : '-' ?></td></tr>
        <tr><th>Transaksi</th><td><?= esc($report['transaction_code'] ?? '-') ?></td></tr>
        <tr><th>Produk</th><td><?= esc($report['product_name'] ?? '-') ?></td></tr>
        <tr><th>Mesin</th><td><?= esc($report['machine_name'] ?? '-') ?></td></tr>
        <tr><th>Total Produksi</th><td><?= number_format((int)($report['total_production'] ?? 0)) ?></td></tr>
        <tr><th>Total OK</th><td><?= number_format((int)($report['total_ok3'] ?? $report['total_ok1'] ?? 0)) ?></td></tr>
        <tr><th>Total NG</th><td><?= number_format((int)($report['total_ng3'] ?? $report['total_ng1'] ?? 0)) ?></td></tr>
        <tr><th>Lot Produksi</th><td><?= esc($report['lot_produksi'] ?? '-') ?></td></tr>
        <tr><th>Lot Compound</th><td><?= esc($report['lot_compound'] ?? '-') ?></td></tr>
        <tr><th>Catatan</th><td><?= esc($report['note3'] ?? $report['note1'] ?? '-') ?></td></tr>
    </table>
</body>
</html>
