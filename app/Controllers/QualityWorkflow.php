<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menyusun alur QC per subcon (AUDIT_AND_REFACTOR.md §45, §68, §90).
 *
 * §45 membolehkan tiap subcon punya alur pemeriksaan sendiri, dan port 10
 * memindahkan bentuknya ke data. Tetapi alur hanya lahir dari seeder: sampai
 * layar ini ada, mengubah jumlah atau nama tahapnya berarti menyunting database
 * dengan tangan — dan kemampuan yang tidak dapat dicapai siapa pun sama saja
 * dengan tidak ada.
 *
 * Seluruh akibatnya ada di `QualityWorkflowService` (§2.2). Yang perlu diingat
 * saat membaca layarnya: menyimpan berarti menerbitkan **revisi baru**, bukan
 * menyunting yang ada — catatan QC yang sudah terjadi menunjuk baris tahap, dan
 * mengubahnya akan menulis ulang arti pemeriksaan yang sudah lewat (§90).
 */
final class QualityWorkflow extends BaseController
{
    private const ROUTE_INDEX = 'quality_workflows.index';

    /** Alur yang berlaku bagi tiap subcon. */
    public function index(): string
    {
        $service = ServiceFactory::qualityWorkflowService();
        $rows    = $service->overview();

        // §5: subcon hanya melihat alurnya sendiri dan alur bawaan yang
        // menurunkannya — bukan alur perusahaan lain.
        if (! $this->scope()->canSeeAllSubcons()) {
            $mine = (int) $this->scope()->subconId();
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => $row['subcon_id'] === null || $row['subcon_id'] === $mine,
            ));
        }

        return view('quality_workflows/index', [
            'title'     => '- Alur QC',
            'workflows' => $rows,
        ]);
    }

    /** Riwayat revisi satu alur — yang lama tetap terbaca (§68). */
    public function revisions(): string
    {
        $subconId = $this->request->getGet('subcon_id');
        $subconId = $subconId === null || $subconId === '' ? null : (int) $subconId;

        if ($denied = $this->denyUnlessOwnScope($subconId)) {
            return (string) $denied->getBody();
        }

        $service = ServiceFactory::qualityWorkflowService();

        return view('quality_workflows/revisions', [
            'title'     => '- Riwayat Alur QC',
            'subconId'  => $subconId,
            'revisions' => $service->revisions($subconId),
            'current'   => $service->activeWorkflow($subconId),
        ]);
    }

    /**
     * Terbitkan revisi berikutnya.
     *
     * Tahapnya dikirim sebagai deret sejajar `stage_name[]`, dan yang ditandai
     * akhir disebut lewat urutannya.
     */
    public function save(): RedirectResponse
    {
        $subconId = $this->request->getPost('subcon_id');
        $subconId = $subconId === null || $subconId === '' ? null : (int) $subconId;

        $names   = $this->request->getPost('stage_name') ?? [];
        $finalAt = (int) $this->request->getPost('final_index');

        $steps = [];

        foreach (array_values((array) $names) as $i => $name) {
            if (trim((string) $name) === '') {
                continue;
            }

            $steps[] = [
                'stage_name' => (string) $name,
                'is_final'   => $i === $finalAt,
            ];
        }

        try {
            ServiceFactory::qualityWorkflowService()->revise(
                subconId: $subconId,
                steps: $steps,
                name: $this->request->getPost('name') ?: null,
                effectiveFrom: $this->request->getPost('effective_from') ?: null,
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );
        } catch (BusinessRuleException $e) {
            // §107: sampaikan kegagalan bisnisnya — mis. tidak ada tahap akhir,
            // atau tahap akhir bukan yang terakhir.
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route(self::ROUTE_INDEX)->with(
            'success',
            'Revisi alur QC diterbitkan. Alur sebelumnya tetap tersimpan dan tetap dapat dibaca.',
        );
    }

    // ---------------------------------------------------------------- privat

    private function denyUnlessOwnScope(?int $subconId): ?RedirectResponse
    {
        if ($subconId === null || $this->scope()->canSeeAllSubcons()) {
            return null;
        }

        return $this->denyUnlessSubcon($subconId, self::ROUTE_INDEX);
    }
}
