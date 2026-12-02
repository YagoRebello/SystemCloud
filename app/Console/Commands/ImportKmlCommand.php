<?php

namespace App\Console\Commands;

use App\Services\KmlImportRunner;
use Illuminate\Console\Command;

class ImportKmlCommand extends Command
{
    protected $signature = 'kml:import
        {path? : Caminho absoluto do arquivo .kml (omitir ao usar --resume)}
        {--filename= : Nome salvo em source_filename (padrão: basename do path)}
        {--resume= : UUID de importação pendente para continuar}
        {--batch=20 : Tamanho do lote}';

    protected $description = 'Importa pontos de um KML para map_points (geocodifica se necessário).';

    public function handle(KmlImportRunner $runner): int
    {
        $batchSize = max(1, (int) $this->option('batch'));
        $resume = $this->option('resume');

        if ($resume) {
            $importId = (string) $resume;
            $import = $runner->loadImportById($importId);
            if ($import === null) {
                $this->error('Importação não encontrada: '.$importId);

                return self::FAILURE;
            }
            $total = count($import['points']);
            $processed = (int) ($import['next_offset'] ?? 0);
            $this->info("Retomando importação {$importId} ({$processed}/{$total}).");
        } else {
            $path = $this->argument('path');
            if (! is_string($path) || $path === '') {
                $this->error('Informe o caminho do KML ou use --resume=UUID.');

                return self::FAILURE;
            }
            $filename = (string) ($this->option('filename') ?: basename($path));

            try {
                $meta = $runner->startFromPath($path, $filename);
            } catch (\Throwable $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }

            $importId = $meta['import_id'];
            $this->info("Importação iniciada: {$importId}");
            $this->line("Pontos: {$meta['total']} · geocode: {$meta['needs_geocode']} · já no banco: {$meta['duplicates']}");
            $this->line('Para retomar: php artisan kml:import "'.$path.'" --resume='.$importId);
        }

        $this->newLine();
        $bar = $this->output->createProgressBar();
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% | criados: %message%');

        $lastMessage = '0';
        $bar->setMessage($lastMessage);

        try {
            $totals = $runner->runAll($importId, $batchSize, function (int $processed, int $total, array $stats) use ($bar, &$lastMessage) {
                if ($bar->getMaxSteps() !== $total) {
                    $bar->setMaxSteps($total);
                    $bar->start();
                }
                $lastMessage = sprintf(
                    '%d, vinculados %d, ignorados %d, falha geo %d',
                    $stats['created'] ?? 0,
                    $stats['linked'] ?? 0,
                    $stats['skipped'] ?? 0,
                    $stats['geocode_failed'] ?? 0,
                );
                $bar->setMessage($lastMessage);
                $bar->setProgress($processed);
            });
        } catch (\Throwable $e) {
            $this->newLine(2);
            $this->error('Falha: '.$e->getMessage());
            $this->warn('Retome com --resume='.$importId);

            return self::FAILURE;
        }

        if ($bar->getMaxSteps() > 0) {
            $bar->finish();
        }

        $this->newLine(2);
        $this->info(sprintf(
            'Concluído: %d criados, %d vinculados, %d ignorados, %d sem geocodificação.',
            (int) ($totals['created'] ?? 0),
            (int) ($totals['linked'] ?? 0),
            (int) ($totals['skipped'] ?? 0),
            (int) ($totals['geocode_failed'] ?? 0),
        ));

        return self::SUCCESS;
    }
}