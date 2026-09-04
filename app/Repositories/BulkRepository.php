<?php

declare(strict_types=1);

namespace App\Repositories;

use CodeIgniter\Model;
use Psr\Log\LoggerInterface;

/**
 * Repository tanpa entitas tetap, khusus untuk pekerjaan massal.
 *
 * `BaseRepository::transaction()` sudah memegang bentuk transaksi yang benar di
 * jalur ini — `transBegin()`, periksa `transStatus()`, `transCommit()`, rollback
 * pada throwable apa pun, dan `DomainException` diteruskan apa adanya supaya
 * pesannya sampai ke pengguna. Yang menghalangi pemakaiannya hanyalah satu hal:
 * `BaseRepository` abstrak dan terikat pada SATU model, sedangkan ubah-massal
 * bekerja atas modul mana pun yang terdaftar di `Config\BulkEditMap`.
 *
 * Kelas ini menutup jarak itu — dan sengaja tidak menambah perilaku apa pun di
 * atasnya. Menyalin ulang blok transaksi ke dalam service akan melahirkan
 * salinan kedua yang cepat atau lambat menyimpang dari aslinya (§149).
 */
final class BulkRepository extends BaseRepository
{
    public function __construct(
        Model $model,
        LoggerInterface $logger,
        private readonly string $entity,
    ) {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return $this->entity;
    }
}
