<?= $this->extend('layouts/dashboard') ?>

<?php
/**
 * Dashboard — satu blok per KEDUDUKAN (AUDIT_AND_REFACTOR.md §4, §5).
 *
 * ---------------------------------------------------------------------------
 * KENAPA TIDAK LAGI BERCABANG PADA `session('role')`
 *
 * Berkas ini dulu satu `if` bertingkat sepanjang 736 baris yang mencocokkan
 * NAMA role: `'admin'`, `'admin_checkup2'`, `'admin_checkup3'`, `'penjahit'`.
 * Nama role adalah data — ia dapat diubah lewat layar Roles kapan saja — dan
 * akibatnya sudah terjadi: role `principal` lahir belakangan, tidak pernah
 * mendapat cabang, dan pengguna operasional PT IRC membuka halaman KOSONG
 * selama tiga port berturut-turut. Tidak ada yang salah menurut kode; hanya
 * tidak ada satu pun cabang yang cocok.
 *
 * Sekarang cabangnya `role_type`, dikirim controller dari `CompanyScopeService`
 * yang membacanya dari database. Kedudukan yang belum punya blok pun mendapat
 * halaman (`_fallback.php`), bukan layar kosong.
 * ---------------------------------------------------------------------------
 *
 * @var string $roleType
 * @var string $companyName
 */

use App\Services\CompanyScopeService;

$partials = [
    CompanyScopeService::ROLE_SUPER_ADMIN => ['_admin',     '_admin_scripts'],
    CompanyScopeService::ROLE_PRINCIPAL   => ['_principal', '_admin_scripts'],
    CompanyScopeService::ROLE_SUBCON      => ['_subcon',    '_subcon_scripts'],
    CompanyScopeService::ROLE_QC          => ['_qc',        '_qc_scripts'],
];

[$bodyPartial, $scriptPartial] = $partials[$roleType] ?? ['_fallback', null];
?>

<?= $this->section('content') ?>

<div class="panel-header bg-primary-gradient">
    <div class="page-inner pt-5">
        <div class="d-flex align-items-left align-items-center justify-content-center flex-column flex-md-row">
            <div>
                <h2 class="text-white fw-bold m-0">Dashboard</h2>
                <?php
                    /*
                     * Perusahaan dinyatakan di kepala halaman.
                     *
                     * Seluruh angka di bawah terkurung padanya (§5). Tanpa
                     * disebutkan, "23 lot menunggu" terbaca sebagai keadaan
                     * seluruh sistem — dan itu memang yang dulu ditampilkan
                     * sebelum penyaringannya dipasang.
                     */
                ?>
                <p class="text-white op-7 mb-0"><?= esc($companyName) ?></p>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <form class="btn-group" role="group">
                    <input type="date" name="date-from" class="form-control form-control-sm" value="<?= esc($dateFrom) ?>" style="width: auto; display: inline-block; margin-right: 5px;">
                    <input type="date" name="date-to" class="form-control form-control-sm" value="<?= esc($dateTo) ?>" style="width: auto; display: inline-block; margin-right: 10px;">
                    <button class="btn btn-secondary btn-sm" type="submit">
                        <i class="fa fa-refresh"></i> Filter
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->include('dashboards/' . $bodyPartial) ?>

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
<?php if ($scriptPartial !== null): ?>
    <?= $this->include('dashboards/' . $scriptPartial) ?>
<?php endif ?>
<?= $this->endSection() ?>
