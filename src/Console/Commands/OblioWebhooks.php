<?php

declare(strict_types=1);

namespace Oblio\Oblio\Console\Commands;

use Illuminate\Console\Command;
use Oblio\Oblio\Data\Responses\WebhookData;
use Oblio\Oblio\Enums\WebhookTopic;
use Oblio\Oblio\OblioInterface;

class OblioWebhooks extends Command
{
    protected $signature = 'oblio:webhooks
        {--topic= : Only webhooks of this topic, e.g. Invoice/Update}
        {--cif= : Only webhooks of this company CIF (default: every company)}';

    protected $description = 'List the Oblio webhooks registered for the account';

    public function handle(OblioInterface $oblio): int
    {
        $topic = $this->stringOption('topic');

        if ($topic !== null && WebhookTopic::tryFrom($topic) === null) {
            $topics = implode(', ', array_column(WebhookTopic::cases(), 'value'));

            $this->components->error('Unknown topic. Valid topics: '.$topics);

            return self::FAILURE;
        }

        $webhooks = $oblio->webhooks($topic, $this->stringOption('cif'));

        $this->components->info('Listing oblio webhooks.');

        if ($webhooks->isEmpty()) {
            $this->components->warn('No webhooks registered.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'CIF', 'Topic', 'Endpoint'],
            $webhooks
                ->map(fn (WebhookData $webhook): array => [
                    $webhook->id,
                    $webhook->cif,
                    $webhook->topic,
                    $webhook->endpoint,
                ])
                ->all(),
        );

        return self::SUCCESS;
    }

    protected function stringOption(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
