<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<!-- Dashboard Admin  -->
<?php if (session()->get('role') == 'admin'): ?>
<!-- <div class="panel-header bg-primary-gradient">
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
</div> -->

<div class="page-inner mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Graphic Delivery vs OTS</div>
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

<div class="page-inner mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Graphic Production per Day</div>
                </div>
                <div class="card-body">
                    <canvas id="checkupChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Graphic Production vs Delivery vs OTS</div>
                </div>
                <div class="card-body">
                    <canvas id="checkup2Chart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dashboard Penjahit  -->
<?php elseif (session()->get('role') == 'penjahit'): ?>

<div class="page-inner mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Graphic Production vs Delivery vs OTS</div>
                </div>
                <div class="card-body">
                    <canvas id="penjahitChart"></canvas>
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
    const ctx = document.getElementById('adminChart').getContext('2d');

    const qtyChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Company A', 'Company B', 'Company C'], // nama perusahaan
            datasets: [
                {
                    label: 'Qty Delivery',
                    data: [120, 90, 150],
                    backgroundColor: 'rgba(54, 162, 235, 0.7)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Qty OTS',
                    data: [80, 60, 110],
                    backgroundColor: 'rgba(255, 99, 132, 0.7)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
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
                        text: 'Company'
                    }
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
</script>
<?php elseif (session()->get('role') == 'admin_checkup2' || session()->get('role') == 'admin_checkup3'): ?>
<script>
    const ctx3 = document.getElementById('checkupChart').getContext('2d');

    new Chart(ctx3, {
        type: 'bar',
        data: {
            labels: Array.from({length: 30}, (_, i) => i + 1), // 1-30
            datasets: [{
                label: 'Total Production',
                data: [
                    120, 130, 110, 150, 170, 160, 180, 190, 175, 165,
                    200, 210, 195, 220, 230, 240, 250, 235, 225, 215,
                    210, 220, 230, 240, 250, 260, 270, 265, 255, 250
                ],
                borderColor: 'rgba(75, 192, 192, 1)',
                backgroundColor: 'rgba(75, 192, 192, 0.3)',
                tension: 0.3,
                fill: true,
                pointRadius: 4,
                pointBackgroundColor: 'rgba(75, 192, 192, 1)'
            }]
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
                        text: 'Qty Produced'
                    }
                }
            }
        }
    });

    const ctx4 = document.getElementById('checkup2Chart').getContext('2d');

    new Chart(ctx4, {
        type: 'bar',
        data: {
            labels: ['Yongan', 'Kwangjin', 'Donghwa', 'Hana', 'Samhwa'], // daftar vendor
            datasets: [
                {
                    label: 'Production',
                    data: [320, 280, 300, 270, 260],
                    backgroundColor: 'rgba(75, 192, 192, 0.7)'
                },
                {
                    label: 'Delivery',
                    data: [290, 250, 280, 240, 230],
                    backgroundColor: 'rgba(54, 162, 235, 0.7)'
                },
                {
                    label: 'OTS',
                    data: [30, 20, 25, 15, 10],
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
    const ctx2 = document.getElementById('penjahitChart').getContext('2d');

    new Chart(ctx2, {
        type: 'bar',
        data: {
            labels: [
                'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
                'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
            ],
            datasets: [
                {
                    label: 'Production',
                    data: [200, 180, 210, 250, 300, 280, 270, 260, 310, 320, 290, 300],
                    backgroundColor: 'rgba(75, 192, 192, 0.7)'
                },
                {
                    label: 'Delivery',
                    data: [150, 130, 160, 200, 240, 230, 220, 210, 250, 260, 240, 250],
                    backgroundColor: 'rgba(54, 162, 235, 0.7)'
                },
                {
                    label: 'OTS',
                    data: [50, 40, 60, 70, 90, 85, 80, 75, 100, 110, 95, 100],
                    backgroundColor: 'rgba(255, 99, 132, 0.7)'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Qty per Month (2025)'
                },
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Quantity' }
                },
                x: {
                    title: { display: true, text: 'Month' }
                }
            }
        }
    });

</script>
<?php endif ?>
    
<?= $this->endSection() ?>
