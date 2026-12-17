<?php

declare(strict_types=1);

namespace Oblio\Oblio\Console\Commands;

use Illuminate\Console\Command;
use Oblio\Oblio\Enums\WebhookTopic;
use Oblio\Oblio\OblioInterface;

class OblioWebhooksCreate extends Command
{
    protected $signature = 'oblio:webhooks:create
        {topic : The topic, e.g. Invoice/Update}
        {endpoint : The URL Oblio will call}
        {--api-key= : Value Oblio sends back in the X-Api-Key header}
        {--cif= : Company CIF (defaults to oblio.cif)}';

    protected $description = 'Register an Oblio webhook';

    public function handle(OblioInterface $oblio): int
    {
        $topic = WebhookTopic::tryFrom($this->stringArgument('topic'));

        if ($topic === null) {
            $topics = implode(', ', array_column(WebhookTopic::cases(), 'value'));

            $this->components->error('Unknown topic. Valid topics: '.$topics);

            return self::FAILURE;
        }

        $webhook = $oblio->createWebhook(
            $topic,
            $this->stringArgument('endpoint'),
            $this->stringOption('api-key'),
            $this->stringOption('cif'),
        );

        $this->components->info("Webhook #{$webhook->id} created for {$webhook->topic}.");

        return self::SUCCESS;
    }

    protected function stringArgument(string $name): string
    {
        $value = $this->argument($name);

        return is_string($value) ? $value : '';
    }

    protected function stringOption(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
