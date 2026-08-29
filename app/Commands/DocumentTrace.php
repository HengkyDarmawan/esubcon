<?php

declare(strict_types=1);

namespace App\Commands;

use App\Enums\DocumentType;
use App\Support\ServiceFactory;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Menelusuri rantai dokumen (AUDIT_AND_REFACTOR.md §63, §65, §110).
 *
 * §65 meminta layar telusur yang menampilkan rantai dokumen sebagai satu graf.
 * Perintah ini menyediakannya lebih dulu di CLI, sekaligus menjadi cara
 * memeriksa bahwa relasi hasil backfill memang lengkap.
 *
 * Yang ditampilkan adalah NOMOR dokumen, bukan id internal (§110).
 */
final class DocumentTrace extends BaseCommand
{
    protected $group       = 'Documents';
    protected $name        = 'document:trace';
    protected $description = 'Telusuri dokumen hulu dan hilir dari satu dokumen (§63–§65).';
    protected $usage       = 'document:trace <type> <id>';

    public function run(array $params): void
    {
        if (count($params) < 2) {
            CLI::error('Butuh jenis dan id dokumen. Contoh: php spark document:trace delivery_material 4');
            CLI::write('Jenis yang tersedia: ' . implode(', ', DocumentType::values()), 'white');

            return;
        }

        $type = DocumentType::tryFrom((string) $params[0]);

        if ($type === null) {
            CLI::error("Jenis dokumen '{$params[0]}' tidak dikenal.");
            CLI::write('Jenis yang tersedia: ' . implode(', ', DocumentType::values()), 'white');

            return;
        }

        $trace = ServiceFactory::documentReferenceService()->trace($type, (int) $params[1]);

        CLI::write(
            sprintf('%s  %s', $trace['root']['label'], $trace['root']['code'] ?? '(tanpa nomor)'),
            'yellow',
        );
        CLI::newLine();

        $this->renderBranch('Berasal dari (hulu)', $trace['upstream']);
        CLI::newLine();
        $this->renderBranch('Melahirkan (hilir)', $trace['downstream']);

        if ($trace['upstream'] === [] && $trace['downstream'] === []) {
            CLI::newLine();
            CLI::write('Dokumen ini belum punya relasi tercatat.', 'yellow');
            CLI::write('Untuk dokumen lama, relasinya di-backfill saat migration dijalankan;', 'white');
            CLI::write('bila tetap kosong, berarti kolom rujukannya memang kosong (§64).', 'white');
        }
    }

    /** @param list<array<string, mixed>> $nodes */
    private function renderBranch(string $title, array $nodes): void
    {
        CLI::write($title, 'green');

        if ($nodes === []) {
            CLI::write('  (tidak ada)', 'dark_gray');

            return;
        }

        $this->renderNodes($nodes, '  ');
    }

    /** @param list<array<string, mixed>> $nodes */
    private function renderNodes(array $nodes, string $indent): void
    {
        $last = count($nodes) - 1;

        foreach ($nodes as $i => $node) {
            $branch = $i === $last ? '└─ ' : '├─ ';

            CLI::write(sprintf(
                '%s%s%s  %s',
                $indent,
                $branch,
                CLI::color($node['label'], 'light_cyan'),
                $node['code'] ?? '(tanpa nomor)',
            ));

            if ($node['children'] !== []) {
                $this->renderNodes($node['children'], $indent . ($i === $last ? '   ' : '│  '));
            }
        }
    }
}
