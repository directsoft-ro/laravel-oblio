<?php

declare(strict_types=1);

namespace Oblio\Oblio\Console\Commands;

use Illuminate\Console\Command;
use Oblio\Oblio\Data\Responses\WebhookData;
use Oblio\Oblio\OblioInterface;

class OblioWebhooks extends Command
{
    protected $signature = 'oblio:webhooks';

    protected $description = 'List the Oblio webhooks registered for the account';

    public function handle(OblioInterface $oblio): int
    {
        $webhooks = $oblio->webhooks();

        $this->components->info('Listing oblio webhooks.');

        if ($webhooks->isEmpty()) {
            $this->components->warn('No webhooks registered.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'CIF', 'Topic', 'Endpoint'],
            $webhooks->map(fn (WebhookData $webhook): array => [$webhook->id, $webhook->cif, $webhook->topic, $webhook->endpoint])->all(),
        );

        return self::SUCCESS;
    }
}
