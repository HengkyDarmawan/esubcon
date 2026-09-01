<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var list<string>
     */
    protected $helpers = [];

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.

        // E.g.: $this->session = service('session');
    }

    /**
     * Scope subcon pengguna yang sedang login (§4, §5).
     */
    protected function scope(): \App\Services\CompanyScopeService
    {
        return \App\Support\ServiceFactory::companyScopeService();
    }

    /**
     * Penjaga kepemilikan untuk aksi berbasis ID (temuan audit C-04).
     *
     * Mengembalikan RedirectResponse bila pengguna tidak berhak, atau null bila
     * boleh lanjut. Dipakai sebagai penjaga di awal method:
     *
     *     if ($denied = $this->denyUnlessSubcon($transaction['subcon_id'])) {
     *         return $denied;
     *     }
     *
     * Pesan sengaja tidak membedakan "tidak ada" dan "bukan milik Anda", supaya
     * keberadaan dokumen milik subcon lain tidak dapat diintip lewat ID.
     */
    protected function denyUnlessSubcon(int|string|null $subconId, ?string $route = null): ?\CodeIgniter\HTTP\RedirectResponse
    {
        if ($this->scope()->allowsSubcon($subconId)) {
            return null;
        }

        $redirect = $route !== null ? redirect()->route($route) : redirect()->back();

        return $redirect->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
    }

    /**
     * Penjaga kepemilikan DOKUMEN, satu baris (§5).
     *
     * Bedanya dengan `denyUnlessSubcon()`: pemanggil tidak perlu tahu bagaimana
     * kepemilikan dokumen itu ditelusuri. Surat jalan bermuara ke schedule,
     * PO material ke schedule-nya, retur punya dua pihak yang sama-sama
     * berhak — seluruhnya dijawab `CompanyScopeService`, di satu tempat.
     *
     *     if ($denied = $this->denyUnlessOwns('delivery_material', $id)) {
     *         return $denied;
     *     }
     */
    protected function denyUnlessOwns(
        string $documentType,
        int|string|null $documentId,
        ?string $route = null,
    ): ?\CodeIgniter\HTTP\RedirectResponse {
        if ($this->scope()->allowsDocument($documentType, $documentId)) {
            return null;
        }

        $redirect = $route !== null ? redirect()->route($route) : redirect()->back();

        return $redirect->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
    }

    /**
     * Pesan galat yang layak dibaca operator (§107).
     *
     * §107 menyatakannya dengan contoh tandingan yang harfiah: pengguna harus
     * membaca *"Cannot finalize receipt because this shipment has already been
     * fully received"*, bukan *"duplicate key…"*.
     *
     * Dua jenis kegagalan dibedakan, karena asalnya berbeda:
     *
     *   - `BusinessRuleException` memang **ditulis untuk dibaca manusia** —
     *     pesannya diteruskan apa adanya, dan justru itulah gunanya.
     *   - Sisanya adalah kegagalan teknis. Detailnya dicatat ke log tempat ia
     *     berguna, dan pengguna menerima kalimat yang menjelaskan keadaan
     *     bisnisnya.
     *
     * Sebelum ini keduanya diperlakukan sama: `'Error: ' . $e->getMessage()`,
     * sehingga pesan PostgreSQL sampai ke layar — sekaligus membocorkan nama
     * tabel dan constraint kepada siapa pun yang memicunya.
     */
    protected function friendlyError(\Throwable $e, string $context, string $fallback): string
    {
        if ($e instanceof \App\Exceptions\BusinessRuleException) {
            return $e->getMessage();
        }

        log_message('error', "[{$context}] " . $e->getMessage() . "\n" . $e->getTraceAsString());

        return $fallback;
    }

    /**
     * Penjaga untuk endpoint yang menjawab JSON.
     *
     * Endpoint AJAX tidak boleh dijawab dengan redirect: pemanggilnya menunggu
     * JSON, dan sebuah redirect akan terbaca sebagai data yang rusak alih-alih
     * sebagai penolakan. Mengembalikan 404 sekaligus menjaga agar keberadaan
     * dokumen milik subcon lain tidak dapat diintip lewat ID.
     */
    protected function denyJsonUnlessOwns(
        string $documentType,
        int|string|null $documentId,
    ): ?\CodeIgniter\HTTP\ResponseInterface {
        if ($this->scope()->allowsDocument($documentType, $documentId)) {
            return null;
        }

        return $this->response
            ->setStatusCode(404)
            ->setJSON(['error' => 'Data tidak ditemukan atau Anda tidak memiliki akses.']);
    }
}
