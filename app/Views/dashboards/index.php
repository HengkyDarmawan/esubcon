<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<!-- Dashboard Admin  -->
<?php if (session()->get('role') == 'admin'): ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Dashboard</h2>
                <h5 class="text-white op-7 mb-2">Welcome to your dashboard, <b><?php echo session()->get('username'); ?>!</b></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <div class="btn-group" role="group">
                    <input type="date" id="dateFrom" class="form-control form-control-sm" value="<?= $dateFrom ?>" style="width: auto; display: inline-block; margin-right: 5px;">
                    <input type="date" id="dateTo" class="form-control form-control-sm" value="<?= $dateTo ?>" style="width: auto; display: inline-block; margin-right: 10px;">
                    <button class="btn btn-secondary btn-sm" onclick="updateDashboard()">
                        <i class="fa fa-refresh"></i> Update
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <div class="row mt--2">
        <div class="col-md-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <div class="h1 fw-bold float-right" id="poChange">
                        <?php echo $totalPO > $totalDelivery ? '+' . number_format((($totalPO - $totalDelivery) / max($totalDelivery, 1)) * 100, 1) . '%' : '0%'; ?>
                    </div>
                    <h2 class="mb-2" id="totalPO"><?= number_format($totalPO) ?></h2>
                    <p>Total PO</p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="poSparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-dark bg-secondary-gradient">
                <div class="card-body pb-0">
                    <div class="h1 fw-bold float-right" id="deliveryChange">
                        <?php echo $totalDelivery > 0 ? number_format((($totalDelivery / max($totalPO, 1)) * 100), 1) . '%' : '0%'; ?>
                    </div>
                    <h2 class="mb-2" id="totalDelivery"><?= number_format($totalDelivery) ?></h2>
                    <p>Total Delivery</p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="deliverySparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-dark bg-<?= $totalDifference >= 0 ? 'success' : 'danger' ?>">
                <div class="card-body pb-0">
                    <div class="h1 fw-bold float-right">
                        <?= $totalDifference >= 0 ? '+' : '' ?><?= number_format($totalDifference) ?>
                    </div>
                    <h2 class="mb-2" id="totalDifference"><?= number_format(abs($totalDifference)) ?></h2>
                    <p>Selisih (PO - Delivery)</p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="differenceSparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-dark bg-warning">
                <div class="card-body pb-0">
                    <div class="h1 fw-bold float-right"><?= count($lowStockMaterials) ?></div>
                    <h2 class="mb-2"><?= number_format($totalMaterials) ?></h2>
                    <p>Total Materials</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3">
            <div class="card card-stats card-dark bg-secondary-gradient card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                <i class="fas fa-boxes"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Products</p>
                                <h4 class="card-title"><?= number_format($totalProducts) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-dark bg-secondary-gradient card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                <i class="fas fa-industry"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Subcons</p>
                                <h4 class="card-title"><?= number_format($totalSubcons) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-dark bg-secondary-gradient card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Users</p>
                                <h4 class="card-title"><?= number_format($totalUsers) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-dark bg-secondary-gradient card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                <i class="fas fa-cogs"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Services</p>
                                <h4 class="card-title"><?= number_format($totalServices) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <div class="card-head-row">
                        <div class="card-title">Production Trend (PO vs Delivery)</div>
                        <div class="card-tools">
                            <a href="#" class="btn btn-info btn-border btn-round btn-sm mr-2">
                                <span class="btn-label"><i class="fa fa-pencil"></i></span>
                                Export
                            </a>
                            <a href="#" class="btn btn-info btn-border btn-round btn-sm">
                                <span class="btn-label"><i class="fa fa-print"></i></span>
                                Print
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="min-height: 375px">
                        <canvas id="productionTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Low Stock Materials</div>
                    <div class="card-category">Critical Inventory Levels</div>
                </div>
                <div class="card-body pb-0">
                    <?php if (!empty($lowStockMaterials)): ?>
                        <?php foreach ($lowStockMaterials as $material): ?>
                        <div class="d-flex mb-3">
                            <div class="avatar">
                                <span class="avatar-title rounded-circle border border-white bg-danger">!</span>
                            </div>
                            <div class="flex-1 ml-3 pt-1">
                                <h6 class="text-uppercase fw-bold mb-1">
                                    <?= esc($material['name']) ?>
                                    <span class="text-danger pl-3"><?= $material['quantity'] ?> <?= esc($material['unit_name']) ?></span>
                                </h6>
                                <span class="text-muted">Stock Level: Critical</span>
                            </div>
                        </div>
                        <div class="separator-dashed"></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                            <p class="text-muted">All materials have sufficient stock</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Material Stock Levels</div>
                    <div class="card-category">Inventory by Material Type</div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="min-height: 400px">
                        <canvas id="materialStockChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Top Products</div>
                    <div class="card-category">By BOM Complexity</div>
                </div>
                <div class="card-body pb-0">
                    <?php foreach ($topProducts as $index => $product): ?>
                    <div class="d-flex mb-3">
                        <div class="avatar avatar-online">
                            <span class="avatar-title rounded-circle border border-white bg-primary"><?= $index + 1 ?></span>
                        </div>
                        <div class="flex-1 ml-3 pt-1">
                            <h6 class="text-uppercase fw-bold mb-1">
                                <?= esc($product['name']) ?>
                                <span class="text-info pl-3"><?= esc($product['code']) ?></span>
                            </h6>
                            <span class="text-muted"><?= $product['complexity_score'] ?> materials in BOM</span>
                        </div>
                    </div>
                    <?php if ($index < count($topProducts) - 1): ?>
                    <div class="separator-dashed"></div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Stock Distribution</div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="min-height: 300px">
                        <canvas id="stockDistributionChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dashboard Penjahit  -->
<?php elseif (session()->get('role') == 'penjahit'): ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Dashboard</h2>
                <h5 class="text-white op-7 mb-2">Welcome to your dashboard, <b><?php echo session()->get('username'); ?>!</b></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <div class="btn-group" role="group">
                    <input type="date" id="dateFrom" class="form-control form-control-sm" value="<?= $dateFrom ?>" style="width: auto; display: inline-block; margin-right: 5px;">
                    <input type="date" id="dateTo" class="form-control form-control-sm" value="<?= $dateTo ?>" style="width: auto; display: inline-block; margin-right: 10px;">
                    <button class="btn btn-secondary btn-sm" onclick="updateDashboard()">
                        <i class="fa fa-refresh"></i> Update
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">

    <div class="row">
        <div class="col-md-3">
            <div class="card card-stats card-dark bg-secondary-gradient card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                <i class="fas fa-boxes"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Products</p>
                                <h4 class="card-title"><?= number_format($totalProducts) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-dark bg-secondary-gradient card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                <i class="fas fa-cogs"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Services</p>
                                <h4 class="card-title"><?= number_format($totalServices) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stats card-dark bg-secondary-gradient card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                <i class="fas fa-cogs"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Material</p>
                                <h4 class="card-title"><?= number_format($totalServices) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <div class="card-head-row">
                        <div class="card-title">Product</div>
                        <div class="card-tools">
                            <a href="#" class="btn btn-info btn-border btn-round btn-sm mr-2">
                                <span class="btn-label"><i class="fa fa-pencil"></i></span>
                                Export
                            </a>
                            <a href="#" class="btn btn-info btn-border btn-round btn-sm">
                                <span class="btn-label"><i class="fa fa-print"></i></span>
                                Print
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="min-height: 375px">
                        <canvas id="productionTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <div class="card-head-row">
                        <div class="card-title">Service</div>
                        <div class="card-tools">
                            <a href="#" class="btn btn-info btn-border btn-round btn-sm mr-2">
                                <span class="btn-label"><i class="fa fa-pencil"></i></span>
                                Export
                            </a>
                            <a href="#" class="btn btn-info btn-border btn-round btn-sm">
                                <span class="btn-label"><i class="fa fa-print"></i></span>
                                Print
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="min-height: 375px">
                        <canvas id="serviceTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Material</div>
                    <div class="card-category">Inventory by Material Type</div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="min-height: 400px">
                        <canvas id="materialStockChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .card {
        transition: all 0.3s ease;
        border: none;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .card:hover {
        box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    }

    .card-stats .icon-big {
        width: 65px;
        height: 65px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }

    .icon-primary { background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%); }
    .icon-info { background: linear-gradient(45deg, #43e97b 0%, #38f9d7 100%); }
    .icon-success { background: linear-gradient(45deg, #fa709a 0%, #fee140 100%); }
    .icon-secondary { background: linear-gradient(45deg, #a8edea 0%, #fed6e3 100%); }

    .activity-feed {
        list-style: none;
        padding: 0;
    }

    .feed-item {
        display: flex;
        align-items: center;
        padding: 15px 0;
        border-left: 3px solid #eee;
        padding-left: 20px;
        position: relative;
    }

    .feed-item::before {
        content: '';
        width: 10px;
        height: 10px;
        border-radius: 50%;
        position: absolute;
        left: -6px;
        top: 20px;
    }

    .feed-item-success::before { background-color: #28a745; }
    .feed-item-info::before { background-color: #17a2b8; }
    .feed-item-warning::before { background-color: #ffc107; }
    .feed-item-danger::before { background-color: #dc3545; }
    .feed-item-secondary::before { background-color: #6c757d; }

    .feed-item .date {
        min-width: 60px;
        font-size: 12px;
        color: #888;
        margin-right: 15px;
    }

    .separator-dashed {
        border-top: 1px dashed #eee;
        margin: 15px 0;
    }

    .avatar {
        width: 40px;
        height: 40px;
        position: relative;
    }

    .avatar-title {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 14px;
    }

    .chart-container {
        position: relative;
        height: 400px;
    }

    .btn-group input[type="date"] {
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.2);
        color: white;
    }

    .btn-group input[type="date"]:focus {
        background: rgba(255,255,255,0.2);
        border-color: rgba(255,255,255,0.4);
        box-shadow: none;
    }

    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.5; }
        100% { opacity: 1; }
    }

    .loading {
        animation: pulse 1.5s infinite;
    }

    @media (max-width: 768px) {
        .card-body h2 {
            font-size: 1.5rem;
        }
        
        .h1 {
            font-size: 1.25rem;
        }
        
        .btn-group {
            flex-direction: column;
            width: 100%;
        }
        
        .btn-group input[type="date"] {
            margin-bottom: 5px;
            margin-right: 0;
            width: 100%;
        }
    }
    @media print {
        .card {
            break-inside: avoid;
            box-shadow: none;
            border: 1px solid #ddd;
        }
        
        .btn, .card-tools {
            display: none;
        }
        
        .page-inner {
            margin-top: 0 !important;
        }
        
        .panel-header {
            background: #f8f9fa !important;
            color: #333 !important;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
<script>
    const dashboardData = {
        productionTrend: <?= json_encode($productionTrend) ?>,
        materialStock: <?= json_encode($materialStockChart) ?>,
        stockByProduct: <?= json_encode($stockByProduct) ?>
    };

    const productionCtx = document.getElementById('productionTrendChart').getContext('2d');
    new Chart(productionCtx, {
        type: 'line',
        data: {
            labels: dashboardData.productionTrend.labels,
            datasets: [{
                label: 'Purchase Orders',
                data: dashboardData.productionTrend.po,
                borderColor: '#1f77b4',
                backgroundColor: 'rgba(31, 119, 180, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Deliveries',
                data: dashboardData.productionTrend.delivery,
                borderColor: '#ff7f0e',
                backgroundColor: 'rgba(255, 127, 14, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                }
            }
        }
    });

    const serviceCtx = document.getElementById('serviceTrendChart').getContext('2d');
    new Chart(serviceCtx, {
        type: 'line',
        data: {
            labels: dashboardData.productionTrend.labels,
            datasets: [{
                label: 'Purchase Orders',
                data: dashboardData.productionTrend.po,
                borderColor: '#1f77b4',
                backgroundColor: 'rgba(31, 119, 180, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Deliveries',
                data: dashboardData.productionTrend.delivery,
                borderColor: '#ff7f0e',
                backgroundColor: 'rgba(255, 127, 14, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                }
            }
        }
    });

    const materialCtx = document.getElementById('materialStockChart').getContext('2d');
    new Chart(materialCtx, {
        type: 'bar',
        data: {
            labels: dashboardData.materialStock.labels,
            datasets: [{
                label: 'Stock Quantity',
                data: dashboardData.materialStock.quantities,
                backgroundColor: dashboardData.materialStock.colors,
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        maxRotation: 45
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        afterLabel: function(context) {
                            let value = context.parsed.y;
                            if (value < 20) return 'Status: Critical Stock';
                            if (value < 50) return 'Status: Low Stock';
                            if (value < 100) return 'Status: Medium Stock';
                            return 'Status: Good Stock';
                        }
                    }
                }
            }
        }
    });

    const stockDistCtx = document.getElementById('stockDistributionChart').getContext('2d');
    const stockCategories = {
        'Critical (< 20)': dashboardData.materialStock.quantities.filter(q => q < 20).length,
        'Low (20-49)': dashboardData.materialStock.quantities.filter(q => q >= 20 && q < 50).length,
        'Medium (50-99)': dashboardData.materialStock.quantities.filter(q => q >= 50 && q < 100).length,
        'Good (100+)': dashboardData.materialStock.quantities.filter(q => q >= 100).length
    };

    new Chart(stockDistCtx, {
        type: 'doughnut',
        data: {
            labels: Object.keys(stockCategories),
            datasets: [{
                data: Object.values(stockCategories),
                backgroundColor: ['#e74c3c', '#f39c12', '#f1c40f', '#2ecc71'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    function createSparkline(canvasId, data, color) {
        const ctx = document.getElementById(canvasId);
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: Array.from({length: data.length}, (_, i) => i),
                    datasets: [{
                        data: data,
                        borderColor: color,
                        borderWidth: 2,
                        fill: false,
                        pointRadius: 0
                    }]
                },
                options: {
                    responsive: false,
                    scales: {
                        x: { display: false },
                        y: { display: false }
                    },
                    plugins: {
                        legend: { display: false }
                    },
                    elements: {
                        line: {
                            tension: 0.4
                        }
                    }
                }
            });
        }
    }

    createSparkline('poSparkline', [20, 25, 30, 28, 35, 32, <?= $totalPO ?>], 'rgba(255,255,255,0.8)');
    createSparkline('deliverySparkline', [18, 22, 27, 25, 30, 29, <?= $totalDelivery ?>], 'rgba(255,255,255,0.8)');
    createSparkline('differenceSparkline', [2, 3, 3, 3, 5, 3, <?= abs($totalDifference) ?>], 'rgba(255,255,255,0.8)');

    function updateDashboard() {
        const dateFrom = document.getElementById('dateFrom').value;
        const dateTo = document.getElementById('dateTo').value;
        
        if (!dateFrom || !dateTo) {
            alert('Please select both dates');
            return;
        }
        
        if (new Date(dateFrom) > new Date(dateTo)) {
            alert('From date must be earlier than To date');
            return;
        }
        
        const updateBtn = event.target;
        const originalText = updateBtn.innerHTML;
        updateBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Loading...';
        updateBtn.disabled = true;
        
        fetch(`/dashboard/data?date_from=${dateFrom}&date_to=${dateTo}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('totalPO').textContent = new Intl.NumberFormat().format(data.totalPO);
                document.getElementById('totalDelivery').textContent = new Intl.NumberFormat().format(data.totalDelivery);
                document.getElementById('totalDifference').textContent = new Intl.NumberFormat().format(Math.abs(data.totalDifference));
                
                const poChange = data.totalPO > data.totalDelivery ? 
                    '+' + (((data.totalPO - data.totalDelivery) / Math.max(data.totalDelivery, 1)) * 100).toFixed(1) + '%' : 
                    '0%';
                document.getElementById('poChange').textContent = poChange;
                
                const deliveryChange = data.totalDelivery > 0 ? 
                    ((data.totalDelivery / Math.max(data.totalPO, 1)) * 100).toFixed(1) + '%' : 
                    '0%';
                document.getElementById('deliveryChange').textContent = deliveryChange;
                
                updateBtn.innerHTML = originalText;
                updateBtn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to update dashboard data');
                updateBtn.innerHTML = originalText;
                updateBtn.disabled = false;
            });
    }

    setInterval(function() {
        updateDashboard();
    }, 300000);

    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.card');
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
                this.style.transition = 'transform 0.2s ease';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
        
        document.querySelectorAll('[href="#"]').forEach(btn => {
            if (btn.textContent.includes('Export')) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    alert('Export functionality can be implemented here');
                });
            }
            
            if (btn.textContent.includes('Print')) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.print();
                });
            }
        });
    });

    function formatNumber(num) {
        return new Intl.NumberFormat().format(num);
    }

    window.addEventListener('resize', function() {
        Chart.helpers.each(Chart.instances, function(instance) {
            instance.resize();
        });
    });
</script>
<?= $this->endSection() ?>
