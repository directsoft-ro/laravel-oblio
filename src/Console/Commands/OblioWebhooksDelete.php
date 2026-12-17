<?php

declare(strict_types=1);

namespace Oblio\Oblio\Console\Commands;

use Illuminate\Console\Command;
use Oblio\Oblio\OblioInterface;

class OblioWebhooksDelete extends Command
{
    protected $signature = 'oblio:webhooks:delete {id : The webhook id}';

    protected $description = 'Delete an Oblio webhook';

    public function handle(OblioInterface $oblio): int
    {
        $id = $this->stringArgument('id');

        $oblio->deleteWebhook($id);

        $this->components->info("Webhook #{$id} deleted.");

        return self::SUCCESS;
    }

    protected function stringArgument(string $name): string
    {
        $value = $this->argument($name);

        return is_string($value) ? $value : '';
    }
}
