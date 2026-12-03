<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GeocodeDispatchService;
use Illuminate\Console\Command;

class GeocodeDispatchCommand extends Command
{
    protected $signature = 'customers:geocode-dispatch
        {--reprocess-failed : Incluir clientes com falha anterior}
        {--user= : ID do usuário dono da corrida (padrão: primeiro usuário)}';

    protected $description = 'Enfileira geocodificação em lote de clientes pendentes.';

    public function handle(GeocodeDispatchService $dispatch): int
    {
        $userId = $this->option('user');
        $user = $userId
            ? User::query()->findOrFail((int) $userId)
            : User::query()->orderBy('id')->firstOrFail();

        $reprocessFailed = (bool) $this->option('reprocess-failed');

        try {
            $run = $dispatch->startForUser($user, $reprocessFailed);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Corrida #%d iniciada — %d cliente(s) na fila (status: %s).',
            $run->id,
            $run->total,
            $run->status->value,
        ));

        return self::SUCCESS;
    }
}