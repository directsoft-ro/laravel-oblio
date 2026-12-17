<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Oblio\Oblio\Data\Requests\Client;
use Oblio\Oblio\Data\Requests\Invoice;
use Oblio\Oblio\Data\Responses\DocumentData;
use Oblio\Oblio\Enums\DocumentType;
use Oblio\Oblio\Facades\Oblio as OblioFacade;
use Oblio\Oblio\Oblio;
use Oblio\Oblio\OblioInterface;

final readonly class InvoiceIssuer
{
    public function __construct(private OblioInterface $oblio)
    {
        //
    }

    public function issue(): DocumentData
    {
        return $this->oblio->createInvoice(new Invoice(cif: 'RO1', seriesName: 'FCT', client: new Client(name: 'X')));
    }
}

it('resolves the contract to the same instance as the class and the facade', function () {
    $contract = app(OblioInterface::class);

    expect($contract)->toBeInstanceOf(Oblio::class)
        ->toBe(app(Oblio::class))
        ->toBe(OblioFacade::getFacadeRoot());
});

it('injects the contract into classes and closures', function () {
    expect(app(InvoiceIssuer::class))->toBeInstanceOf(InvoiceIssuer::class)
        ->and(app()->call(fn (OblioInterface $oblio): OblioInterface => $oblio))->toBe(app(Oblio::class));
});

it('sends calls made through the injected contract to the fake', function () {
    $fake = OblioFacade::fake(['docs/invoice' => ['seriesName' => 'FCT', 'number' => '0007']]);

    expect(app(InvoiceIssuer::class)->issue()->number)->toBe('0007');

    $fake->assertDocumentCreated(DocumentType::Invoice, fn (array $payload): bool => $payload['seriesName'] === 'FCT');
});

it('returns isolated drivers from the contract', function () {
    OblioFacade::fake();
    $oblio = app(OblioInterface::class);

    expect($oblio->withToken('tenant'))->not->toBe($oblio->driver())
        ->and($oblio->withCredentials('a@example.com', 'secret'))->not->toBe($oblio->driver());
});

it('answers webhook verification through the contract', function () {
    $request = Request::create('/webhook', 'GET', server: ['HTTP_X_OBLIO_REQUEST_ID' => 'abc']);

    expect(app(OblioInterface::class)->webhookVerificationResponse($request))->toBe(base64_encode('abc'));
});
