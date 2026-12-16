<?php

declare(strict_types=1);

namespace Oblio\Oblio\Console\Commands;

use Illuminate\Console\Command;
use Oblio\Oblio\Oblio;

class OblioWebhooksDelete extends Command
{
    protected $signature = 'oblio:webhooks:delete {id : The webhook id}';

    protected $description = 'Delete an Oblio webhook';

    public function handle(Oblio $oblio): int
    {
        $argument = $this->argument('id');
        $id = is_string($argument) ? $argument : '';

        $oblio->deleteWebhook($id);

        $this->components->info("Webhook #{$id} deleted.");

        return self::SUCCESS;
    }
}
