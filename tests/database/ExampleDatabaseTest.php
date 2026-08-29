<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\ExampleSeeder;
use Tests\Support\Models\ExampleModel;

/**
 * @internal
 */
final class ExampleDatabaseTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $seed = ExampleSeeder::class;

    /**
     * CI4 secara bawaan me-refresh database (regress penuh lalu migrate ulang)
     * sebelum setiap test yang memakai DatabaseTestTrait. Pada proyek ini
     * efeknya merontokkan skema aplikasi untuk test lain yang berjalan
     * setelahnya — dan rangkaian migration di sini tidak dapat dijalankan
     * ulang sendiri karena membutuhkan seeder di tengah.
     *
     * Test scaffold ini hanya membutuhkan seeder-nya sendiri, jadi refresh
     * dimatikan.
     */
    protected $refresh = false;

    /**
     * Karena refresh dimatikan, seeder scaffold ini akan menumpuk barisnya
     * setiap kali dijalankan. Tabelnya dikosongkan lebih dulu supaya jumlah
     * baris yang diuji tetap bermakna — tanpa melemahkan assertion-nya.
     */
    protected function setUp(): void
    {
        db_connect()->table('factories')->truncate();

        parent::setUp();
    }

    public function testModelFindAll(): void
    {
        $model = new ExampleModel();

        // Get every row created by ExampleSeeder
        $objects = $model->findAll();

        // Make sure the count is as expected
        $this->assertCount(3, $objects);
    }

    public function testSoftDeleteLeavesRow(): void
    {
        $model = new ExampleModel();
        $this->setPrivateProperty($model, 'useSoftDeletes', true);
        $this->setPrivateProperty($model, 'tempUseSoftDeletes', true);

        /** @var stdClass $object */
        $object = $model->first();
        $model->delete($object->id);

        // The model should no longer find it
        $this->assertNull($model->find($object->id));

        // ... but it should still be in the database
        $result = $model->builder()->where('id', $object->id)->get()->getResult();

        $this->assertCount(1, $result);
    }
}
