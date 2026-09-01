<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<!-- Dashboard Admin  -->
<div class="panel-header bg-primary-gradient">
    <div class="page-inner pt-5">
        <div class="d-flex align-items-left align-items-center justify-content-center flex-column flex-md-row">
            <div>
                <h2 class="text-white fw-bold m-0">Dashboard</h2>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <form class="btn-group" role="group">
                    <input type="date" name="date-from" class="form-control form-control-sm" value="<?= $dateFrom ?>" style="width: auto; display: inline-block; margin-right: 5px;">
                    <input type="date" name="date-to" class="form-control form-control-sm" value="<?= $dateTo ?>" style="width: auto; display: inline-block; margin-right: 10px;">
                    <button class="btn btn-secondary btn-sm" type="submit">
                        <i class="fa fa-refresh"></i> Filter
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php if (session()->get('role') == 'admin'): ?>
<div class="page-inner">
    <div class="row">
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2" id=""><?= number_format($delivery_pending) ?></h2>
                    <p>Total Delivery Pending</p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="poSparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2" id=""><?= number_format($delivery_confirm) ?></h2>
                    <p>Total Delivery Diterima</p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="poSparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2" id=""><?= number_format($retur_confirm) ?></h2>
                    <p>Total Retur Dikirim</p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="poSparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2" id=""><?= number_format($retur_approve) ?></h2>
                    <p>Total Retur Diterima</p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="poSparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Product Outstanding</div>
                </div>
                <div class="card-body">
                    <table class="table" id="table-product2">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Name</th>
                                <th>Total Production</th>
                                <th>Total NG 1</th>
                                <th>Total NG 2</th>
                                <th>Total NG 3</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($product_ots as $key => $value): ?>
                            <tr>
                                <td><?= $key+1 ?></td>
                                <td><?= $value['name'] ?></td>
                                <td><?= number_format($value['total_production']) ?></td>
                                <td><?= number_format($value['total_ng1']) ?></td>
                                <td><?= number_format($value['total_ng2']) ?></td>
                                <td><?= number_format($value['total_ng3']) ?></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        Graphic Delivery vs Outstanding
                        <form class="btn-group ml-3" role="group">
                            <input type="month" name="month_year" class="form-control form-control-sm" value="<?= $monthYear ?>" style="color:black;width: auto; display: inline-block; margin-right: 5px;">
                            <button class="btn btn-secondary btn-sm" type="submit">
                                <i class="fa fa-refresh"></i> Filter
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="adminChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dashboard Admin Checkup  -->
<?php elseif (session()->get('role') == 'admin_checkup2' || session()->get('role') == 'admin_checkup3'): ?>

<div class="page-inner">
    <div class="row">
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2" id=""><?= number_format(session()->get('role') == 'admin_checkup2'? $total_checkup2 : $total_checkup3) ?></h2>
                    <p>Total checkup not been checked </p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="poSparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        Graphic Production per Day
                        <form class="btn-group ml-3" role="group">
                            <input type="month" name="month_year" class="form-control form-control-sm" value="<?= $monthYear ?>" style="color:black;width: auto; display: inline-block; margin-right: 5px;">
                            <button class="btn btn-secondary btn-sm" type="submit">
                                <i class="fa fa-refresh"></i> Filter
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="checkupChart"></canvas>
                </div>
            </div>
        </div>
        <!-- <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Graphic Production vs Delivery vs Outstanding</div>
                </div>
                <div class="card-body">
                    <canvas id="checkup2Chart"></canvas>
                </div>
            </div>
        </div> -->
    </div>
</div>

<!-- Dashboard Penjahit  -->
<?php elseif (session()->get('role') == 'penjahit'): ?>

<div class="page-inner">
    <div class="row">
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2" id=""><?= number_format($total_production) ?></h2>
                    <p>Total Produksi </p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="poSparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card card-dark bg-info-gradient">
                <div class="card-body pb-0">
                    <h2 class="mb-2" id=""><?= number_format($total_delivery) ?></h2>
                    <p>Total Pengiriman </p>
                    <div class="pull-in sparkline-fix chart-as-background">
                        <canvas id="poSparkline" width="250" height="50"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        Total Production vs Delivery
                        <form class="btn-group" role="group">
                            <input type="month" name="month_year" class="form-control form-control-sm" value="<?= $monthYear ?>" style="color:black;width: auto; display: inline-block; margin-right: 5px;">
                            <button class="btn btn-secondary btn-sm" type="submit">
                                <i class="fa fa-refresh"></i> Filter
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="penjahitChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Product Quantity</div>
                </div>
                <div class="card-body">
                    <table class="table" id="table-product">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Name</th>
                                <th>On stock</th>
                                <th>Has been delivery</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($product_qty_delivery as $key => $value): ?>
                            <tr>
                                <td><?= $key+1 ?></td>
                                <td><?= $value['name'] ?></td>
                                <td><?= number_format($value['quantity']) ?></td>
                                <td><?= number_format($value['quantity_delivery']) ?></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        Product
                        <form class="btn-group" role="group">
                            <input type="month" name="month_year" class="form-control form-control-sm" value="<?= $monthYear ?>" style="color:black;width: auto; display: inline-block; margin-right: 5px;">
                            <button class="btn btn-secondary btn-sm" type="submit">
                                <i class="fa fa-refresh"></i> Filter
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="penjahit2Chart"></canvas>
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
<?php if (session()->get('role') == 'admin'): ?>
<script>

    data_production = []
    data_delivery = []
    data_ots = []
    labels = []

    <?php foreach ($adminChart as $key => $value): ?>
        data_production.push("<?= $value['production'] ?>")
        data_delivery.push("<?= $value['delivery'] ?>")
        data_ots.push("<?= $value['ots'] ?>")
        labels.push("<?= $value['month'] ?>")
    <?php endforeach ?>

    const ctx = document.getElementById('adminChart').getContext('2d');
    const qtyChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Production',
                    data: data_production,
                    backgroundColor: 'rgba(75, 192, 192, 0.7)'
                },
                {
                    label: 'Delivery',
                    data: data_delivery,
                    backgroundColor: 'rgba(54, 162, 235, 0.7)'
                },
                {
                    label: 'Outstanding',
                    data: data_ots,
                    backgroundColor: 'rgba(255, 99, 132, 0.7)'
                }
            ]
        },
        options: {
            responsive: true,
            interaction: {
              intersect: false,
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Quantity'
                    },
                    // stacked: true
                },
                x: {
                    title: {
                        display: true,
                        text: 'Company'
                    },
                    // stacked: true
                }
            },
            plugins: {
                title: {
                    display: true,
                    text: 'Qty per Company'
                },
                legend: {
                    position: 'top'
                }
            }
        }
    });
    var table = $('#table-product2').DataTable({
        order: [],
        columnDefs: []
    });
</script>
<?php elseif (session()->get('role') == 'admin_checkup2' || session()->get('role') == 'admin_checkup3'): ?>
<script>
    data_production = []
    data_ng = []
    labels = []

    <?php foreach ($checkupChart as $key => $value): ?>
        data_production.push("<?= $value['production'] ?>")
        labels.push("Tanggal <?= $value['month'] ?>")
    <?php endforeach ?>

    const ctx3 = document.getElementById('checkupChart').getContext('2d');
    new Chart(ctx3, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Total Checkup',
                    data: data_production,
                    backgroundColor: 'rgba(75, 192, 192, 0.3)',
                },
                // {
                //     label: 'Total NG',
                //     data: data_ng,
                //     backgroundColor: 'rgba(75, 192, 192, 0.7)'
                // },
            ]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Total '
                },
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Day'
                    }
                },
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Total Checkup'
                    }
                }
            }
        }
    });


    data_production = []
    data_delivery = []
    data_ots = []
    labels = []

    <?php foreach ($checkup2Chart as $key => $value): ?>
        data_production.push("<?= $value['production'] ?>")
        data_delivery.push("<?= $value['delivery'] ?>")
        data_ots.push("<?= $value['ots'] ?>")
        labels.push("<?= $value['month'] ?>")
    <?php endforeach ?>

    const ctx4 = document.getElementById('checkup2Chart').getContext('2d');
    new Chart(ctx4, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Production',
                    data: data_production,
                    backgroundColor: 'rgba(75, 192, 192, 0.7)'
                },
                {
                    label: 'Delivery',
                    data: data_delivery,
                    backgroundColor: 'rgba(54, 162, 235, 0.7)'
                },
                {
                    label: 'OTS',
                    data: data_ots,
                    backgroundColor: 'rgba(255, 99, 132, 0.7)'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Qty per Vendor '
                },
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Quantity'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Vendor'
                    }
                }
            }
        }
    });
</script>
<?php elseif (session()->get('role') == 'penjahit'): ?>
<script>
    let data_production = []
    let data_delivery = []
    let labels = []

    <?php foreach ($penjahitChart as $key => $value): ?>
        labels.push("Tanggal <?= $value['days'] ?>")
        data_production.push("<?= $value['production'] ?>")
        data_delivery.push("<?= $value['delivery'] ?>")
    <?php endforeach ?>

    const ctx2 = document.getElementById('penjahitChart').getContext('2d');
    new Chart(ctx2, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Production',
                    data: data_production,
                    backgroundColor: 'rgba(75, 192, 192, 0.7)'
                },
                {
                    label: 'Delivery',
                    data: data_delivery,
                    backgroundColor: 'rgba(54, 162, 235, 0.7)'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: false,
                    text: 'Total '
                },
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Total' }
                },
                x: {
                    title: { display: true, text: 'Date' }
                }
            }
        }
    });

    data_product = []
    labels = []

    <?php foreach ($allProducts as $key => $value): ?>
        labels.push("<?= $value['name'] ?> (<?= $value['unit_name'] ?>)")
        data_product.push("<?= $value['quantity'] ?>")
    <?php endforeach ?>

    const ctxpenjahit2 = document.getElementById('penjahit2Chart').getContext('2d');
    new Chart(ctxpenjahit2, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Product',
                    data: data_product,
                    backgroundColor: [
                      'rgb(255, 99, 132)',
                      'rgb(54, 162, 235)',
                      'rgb(255, 205, 86)',
                      'rgb(255, 99, 100)',
                      'rgb(54, 162, 200)',
                      'rgb(255, 205, 50)'
                    ]
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: false,
                    text: 'Total '
                },
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Total' }
                },
                x: {
                    title: { display: true, text: 'Product' }
                }
            }
        }
    });
    var table = $('#table-product').DataTable({
        order: [],
        columnDefs: []
    });
</script>
<?php endif ?>
    
<?= $this->endSection() ?>
