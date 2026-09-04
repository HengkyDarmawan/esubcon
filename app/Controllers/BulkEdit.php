<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\ServiceFactory;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\BulkEditMap;
use Throwable;

/**
 * Satu-satunya pintu ubah-massal master data.
 *
 * Route tidak dapat memasang `'filter' => 'permission:...'` di sini karena izin
 * yang berlaku berbeda per modul dan baru diketahui setelah segmennya dibaca —
 * `products.edit` untuk Products, `subcons.process` untuk keanggotaan company.
 * Karena itu pemeriksaannya dikerjakan `BulkUpdateService::assertPermitted()`,
 * di dalam mesin yang sama yang melakukan penulisan, sehingga tidak ada jalur
 * tulis yang bisa melewatinya.
 *
 * Endpoint JSON menjawab dengan JSON, termasuk saat menolak. Sebuah redirect
 * akan terbaca pemanggil AJAX sebagai data yang rusak, bukan sebagai penolakan
 * — alasan yang sama yang melahirkan `BaseController::denyJsonUnlessOwns()`.
 */
class BulkEdit extends BaseController
{
    /**
     * Field yang boleh diubah pengguna ini, beserta pilihan nilainya.
     *
     * Dipanggil saat modal dibuka. Daftarnya dihitung ulang tiap kali, bukan
     * ditanam di HTML saat halaman dirender: hak seseorang dapat berubah di
     * antara keduanya, dan yang menentukan adalah keadaan saat tombol ditekan.
     */
    public function fields(string $module): ResponseInterface
    {
        try {
            $service = ServiceFactory::bulkUpdateService();

            $fields = [];

            foreach ($service->editableFields($module) as $name => $field) {
                $fields[] = [
                    'name'     => $name,
                    'label'    => $field['label'],
                    'type'     => $field['type'],
                    'nullable' => (bool) ($field['nullable'] ?? false),
                    'options'  => $this->optionList($field),
                ];
            }

            return $this->json([
                'ok'     => true,
                'module' => $module,
                'fields' => $fields,
            ]);
        } catch (Throwable $e) {
            return $this->jsonError($e, 'BulkEdit::fields');
        }
    }

    /**
     * Terapkan satu perubahan ke seluruh baris yang dicentang.
     */
    public function apply(string $module): ResponseInterface
    {
        try {
            $ids   = (array) ($this->request->getPost('ids') ?? []);
            $field = (string) ($this->request->getPost('field') ?? '');
            $value = $this->request->getPost('value');
            $note  = $this->request->getPost('reason');
            $note  = is_string($note) && trim($note) !== '' ? trim($note) : null;

            if ($field === '') {
                return $this->json(['ok' => false, 'message' => 'Pilih kolom yang ingin diubah.'], 422);
            }

            $result = ServiceFactory::bulkUpdateService()->apply($module, $ids, [$field => $value], $note);

            return $this->json([
                'ok'      => true,
                'message' => $this->summarise($result),
                'result'  => $result,
            ]);
        } catch (Throwable $e) {
            return $this->jsonError($e, 'BulkEdit::apply');
        }
    }

    /**
     * Layar matriks: hubungkan banyak baris kiri ke banyak company sekaligus.
     *
     * Mengembalikan `string`, bukan `ResponseInterface`: `view()` menghasilkan
     * HTML yang sudah dirender, dan CodeIgniter sendiri yang membungkusnya
     * menjadi respons. Dengan `declare(strict_types=1)` di berkas ini, tipe yang
     * salah bukan sekadar catatan dokumentasi — ia melempar TypeError pada setiap
     * pemuatan halaman.
     */
    public function linkForm(string $pivot): string|RedirectResponse
    {
        $map   = config(BulkEditMap::class);
        $entry = $map->pivot($pivot);

        if ($entry === null) {
            return redirect()->to('/dashboard')->with('error', 'Penghubung tidak dikenal.');
        }

        if (! user_permission($map->permissionFor($entry))) {
            return redirect()->to('/dashboard')->with('error', 'Anda tidak memiliki akses ke layar ini.');
        }

        $catalog = ServiceFactory::bulkUpdateService()->pivotCatalog($pivot);

        return view('bulk_edit/link', [
            'title'    => '- ' . $entry['label'],
            'pivotKey' => $pivot,
            'pivot'    => $entry,
            'left'     => $catalog['left'],
            'right'    => $catalog['right'],
            'existing' => $catalog['existing'],
        ]);
    }

    public function link(string $pivot): RedirectResponse
    {
        try {
            $result = ServiceFactory::bulkUpdateService()->link(
                $pivot,
                (array) ($this->request->getPost('left_ids') ?? []),
                (array) ($this->request->getPost('right_ids') ?? []),
                $this->reasonFromPost(),
            );

            return redirect()->back()->with('success', sprintf(
                '%d hubungan dibuat, %d sudah ada sebelumnya.',
                $result['linked'],
                $result['existing'],
            ));
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with(
                'error',
                $this->friendlyError($e, 'BulkEdit::link', 'Gagal membuat hubungan.'),
            );
        }
    }

    public function unlink(string $pivot): RedirectResponse
    {
        try {
            $result = ServiceFactory::bulkUpdateService()->unlink(
                $pivot,
                (array) ($this->request->getPost('row_ids') ?? []),
            );

            $message = sprintf('%d hubungan dihapus.', $result['removed']);

            if ($result['skipped'] > 0) {
                $message .= sprintf(' %d dilewati karena di luar akses Anda.', $result['skipped']);
            }

            if ($result['blocked'] > 0) {
                $message .= sprintf(
                    ' %d ditahan karena masih dipakai %s.',
                    $result['blocked'],
                    implode('/', array_unique(array_values($result['blocked_reasons']))),
                );
            }

            return redirect()->back()->with('success', $message);
        } catch (Throwable $e) {
            return redirect()->back()->with(
                'error',
                $this->friendlyError($e, 'BulkEdit::unlink', 'Gagal menghapus hubungan.'),
            );
        }
    }

    // -------------------------------------------------------------- privat

    /**
     * @param array<string, mixed> $field
     *
     * @return list<array{value: int|string, label: string}>
     */
    private function optionList(array $field): array
    {
        $options = $field['options'] ?? [];
        $out     = [];

        foreach ($options as $value => $label) {
            $out[] = ['value' => $value, 'label' => (string) $label];
        }

        return $out;
    }

    /** @param array<string, mixed> $result */
    private function summarise(array $result): string
    {
        $parts = [sprintf('%d baris diubah', $result['updated'])];

        if ($result['unchanged'] > 0) {
            $parts[] = sprintf('%d sudah bernilai sama', $result['unchanged']);
        }

        if ($result['skipped'] > 0) {
            $parts[] = sprintf('%d dilewati karena di luar akses Anda', $result['skipped']);
        }

        if (($result['blocked'] ?? 0) > 0) {
            // Sebabnya disebut, bukan sekadar jumlahnya: operator perlu tahu
            // bahwa yang menahan adalah dokumen yang sudah berjalan, dan bukan
            // kesalahan yang bisa ia perbaiki dengan mengulang perintah.
            $reasons = array_unique(array_values($result['blocked_reasons'] ?? []));

            $parts[] = sprintf(
                '%d ditahan karena masih dipakai %s',
                $result['blocked'],
                implode('/', $reasons),
            );
        }

        return implode(', ', $parts) . '.';
    }

    private function reasonFromPost(): ?string
    {
        $reason = $this->request->getPost('reason');

        return is_string($reason) && trim($reason) !== '' ? trim($reason) : null;
    }

    /**
     * Jawaban JSON, selalu membawa token CSRF yang baru.
     *
     * `Security::$tokenRandomize` dan `$regenerate` keduanya menyala, sehingga
     * token yang tertanam di HTML hanya sah SEKALI. Tanpa mengembalikan hash
     * baru di sini, ubah-massal kedua tanpa memuat ulang halaman akan ditolak
     * filter CSRF — dan tampak bagi pengguna sebagai kegagalan tanpa sebab.
     *
     * @param array<string, mixed> $payload
     */
    private function json(array $payload, int $status = 200): ResponseInterface
    {
        $payload['csrf'] = ['name' => csrf_token(), 'hash' => csrf_hash()];

        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    private function jsonError(Throwable $e, string $context): ResponseInterface
    {
        $message = $this->friendlyError($e, $context, 'Perubahan massal gagal dijalankan.');

        return $this->json(['ok' => false, 'message' => $message], 422);
    }
}
