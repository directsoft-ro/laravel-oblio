<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Exceptions\OblioException;
use Oblio\Oblio\Facades\Oblio;

beforeEach(function () {
    config(['oblio.cif' => 'RO123']);
    $this->withCachedToken();
});

$ok = ['status' => 200, 'statusMessage' => 'Success', 'data' => [['name' => 'FCT']]];

it('retries rate limited reads', function () use ($ok) {
    Http::fakeSequence()->push(['statusMessage' => 'Too many requests'], 429)->push($ok);

    expect(Oblio::series()->first()?->name)->toBe('FCT');

    Http::assertSentCount(2);
});

it('does not retry document creation without an idempotency key', function () {
    Http::fakeSequence()->push(['statusMessage' => 'Too many requests'], 429);

    try {
        Oblio::createInvoice(['seriesName' => 'FCT']);
    } catch (OblioException $exception) {
        expect($exception->isRateLimited())->toBeTrue();
    }

    Http::assertSentCount(1);
});

it('retries document creation with an idempotency key', function () {
    Http::fakeSequence()
        ->push(['statusMessage' => 'Too many requests'], 429)
        ->push(['status' => 200, 'statusMessage' => 'Success', 'data' => ['seriesName' => 'FCT', 'number' => '1']]);

    expect(Oblio::createInvoice(['seriesName' => 'FCT', 'idempotencyKey' => 'k'])->number)->toBe('1');

    Http::assertSentCount(2);
});

it('does not retry client errors', function () {
    Http::fakeSequence()->push(['statusMessage' => 'Bad'], 400);

    expect(fn () => Oblio::series())->toThrow(OblioException::class, 'Bad');

    Http::assertSentCount(1);
});

it('wraps connection errors', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    try {
        Oblio::series();
        $this->fail('Expected an exception.');
    } catch (OblioException $exception) {
        expect($exception->isConnectionError())->toBeTrue()
            ->and($exception->getPrevious())->toBeInstanceOf(ConnectionException::class);
    }
});

it('throws on an error envelope with http 200', function () {
    Http::fake(['*' => Http::response(['status' => 400, 'statusMessage' => 'Seria nu exista'])]);

    try {
        Oblio::series();
        $this->fail('Expected an exception.');
    } catch (OblioException $exception) {
        expect($exception->status)->toBe(400)
            ->and($exception->getMessage())->toBe('Seria nu exista')
            ->and($exception->isUnauthorized())->toBeFalse();
    }
});

it('throws when the einvoice download returns a json error', function () {
    Http::fake(['*' => Http::response(['status' => 404, 'statusMessage' => 'Nu exista'], 200)]);

    Oblio::downloadEinvoice('FCT', 1);
})->throws(OblioException::class, 'Nu exista');

it('requires a base uri', function () {
    config(['oblio.base_uri' => '']);

    Oblio::series();
})->throws(UnexpectedValueException::class, 'base URI');

it('does not retry a collect without an idempotency key', function () {
    Http::fakeSequence()->push(['statusMessage' => 'Too many requests'], 429);

    expect(fn () => Oblio::collectInvoice('FCT', 1, ['type' => 'Chitanta']))->toThrow(OblioException::class);

    Http::assertSentCount(1);
});

it('does not retry a delete without an idempotency key', function () {
    Http::fakeSequence()->push(['statusMessage' => 'Too many requests'], 429);

    expect(fn () => Oblio::deleteDocument(DocumentType::Invoice, 'FCT', 1))->toThrow(OblioException::class);

    Http::assertSentCount(1);
});

it('retries a delete with an idempotency key', function () use ($ok) {
    Http::fakeSequence()->push(['statusMessage' => 'Too many requests'], 429)->push($ok);

    Oblio::deleteDocument(DocumentType::Invoice, 'FCT', 1, idempotencyKey: 'k');

    Http::assertSentCount(2);
});

it('retries cancel and document edits', function () use ($ok) {
    Http::fakeSequence()
        ->push(['statusMessage' => 'Too many requests'], 429)->push($ok)
        ->push(['statusMessage' => 'Too many requests'], 429)->push($ok);

    Oblio::cancelDocument(DocumentType::Invoice, 'FCT', 1);
    Oblio::updateInvoice(['seriesName' => 'FCT', 'number' => '1']);

    Http::assertSentCount(4);
});
