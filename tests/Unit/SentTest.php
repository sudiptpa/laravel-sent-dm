<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Queue;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SentDm\Client;
use SentDm\RequestOptions;
use Sujip\SentDm\Facades\Sent as SentFacade;
use Sujip\SentDm\Jobs\SendSentMessage;
use Sujip\SentDm\Messages\SentMessage;
use Sujip\SentDm\Sent;
use Sujip\SentDm\SentBulkDispatcher;
use Sujip\SentDm\SentManager;

/**
 * Returns a Sent driver backed by a test HTTP transport.
 */
function sentWithFakeHttp(): Sent
{
    return sentWithFakeHttpTransporter()[0];
}

/**
 * Same as sentWithFakeHttp(), but also returns the transporter so tests can
 * inspect the last outgoing request's body.
 *
 * @return array{0: Sent, 1: object{lastRequest: ?RequestInterface}}
 */
function sentWithFakeHttpTransporter(?string $defaultChannel = null, bool $scheduled = false): array
{
    $transporter = new class($scheduled) implements ClientInterface
    {
        public function __construct(private readonly bool $scheduled) {}

        public ?RequestInterface $lastRequest = null;

        public function sendRequest(RequestInterface $request): ResponseInterface
        {
            $this->lastRequest = $request;

            return new Response(
                202,
                ['Content-Type' => 'application/json'],
                json_encode([
                    'success' => true,
                    'data' => array_filter([
                        'status' => 'QUEUED',
                        'scheduled_at' => $this->scheduled ? '2026-10-01T09:00:00+00:00' : null,
                        'template_id' => 'tpl-1',
                        'template_name' => 'order_confirmation',
                        'recipients' => [[
                            'message_id' => 'msg-1',
                            'to' => '+61412345678',
                            'channel' => 'sms',
                            'body' => 'Your order has been confirmed.',
                        ]],
                    ], static fn (mixed $value): bool => $value !== null),
                    'meta' => ['request_id' => 'test', 'timestamp' => '2025-01-01T00:00:00Z', 'version' => 'v3'],
                ]) ?: '',
            );
        }
    };

    $opts = new RequestOptions;
    $opts['transporter'] = $transporter;
    $opts['maxRetries'] = 0;

    return [new Sent(new Client(apiKey: 'test-key', requestOptions: $opts), defaultChannel: $defaultChannel), $transporter];
}

it('uses the default channel unless the message selects its own channels', function (?string $default, array $channels, ?array $expected) {
    [$sent, $transporter] = sentWithFakeHttpTransporter($default);
    $sent->send(SentMessage::create()->to('+14155550101')->message('Hello')->channel($channels));
    $body = json_decode((string) $transporter->lastRequest->getBody(), true);

    expect($body['channel'] ?? null)->toBe($expected);
})->with([
    'automatic' => [null, [], null],
    'configured' => ['sms', [], ['sms']],
    'explicit' => ['sms', ['whatsapp', 'rcs'], ['whatsapp', 'rcs']],
    'explicit automatic' => ['sms', ['sent'], ['sent']],
]);

it('Facade resolves to a Sent instance', function () {
    expect(SentFacade::getFacadeRoot())->toBeInstanceOf(SentManager::class);
});

it('to() returns SentMessage with recipient and manager attached', function () {
    $message = sentWithFakeHttp()->to('+61412345678');

    expect($message)->toBeInstanceOf(SentMessage::class)
        ->and($message->getRecipient())->toBe('+61412345678');
});

it('bulk() returns a SentBulkDispatcher', function () {
    expect(sentWithFakeHttp()->bulk(['+61412345678']))->toBeInstanceOf(SentBulkDispatcher::class);
});

it('send() throws when recipient is null', function () {
    sentWithFakeHttp()->send(SentMessage::create());
})->throws(InvalidArgumentException::class);

it('send() calls SDK and returns a response', function () {
    $result = sentWithFakeHttp()->send(
        SentMessage::create()->to('+61412345678')->template('otp')
    );

    expect($result->data->status)->toBe('QUEUED')
        ->and($result->data->templateID)->toBe('tpl-1')
        ->and($result->data->templateName)->toBe('order_confirmation')
        ->and($result->data->recipients[0]->messageID)->toBe('msg-1')
        ->and($result->data->recipients[0]->to)->toBe('+61412345678')
        ->and($result->data->recipients[0]->channel)->toBe('sms')
        ->and($result->data->recipients[0]->body)->toBe('Your order has been confirmed.');
});

it('send() hydrates scheduled_at from the SDK response', function () {
    [$sent] = sentWithFakeHttpTransporter(scheduled: true);

    $result = $sent->send(SentMessage::create()->to('+61412345678')->message('Hello'));

    expect($result->data->scheduledAt)->toBeInstanceOf(DateTimeInterface::class)
        ->and($result->data->scheduledAt->format(DateTimeInterface::ATOM))->toBe('2026-10-01T09:00:00+00:00');
});

it('send() sends only the template slug, with its parameters', function () {
    [$sent, $transporter] = sentWithFakeHttpTransporter();

    $sent->send(SentMessage::create()->to('+61412345678')->templateSlug('auto_reply_help')->with(['code' => '1234']));

    $body = json_decode((string) $transporter->lastRequest->getBody(), true);

    expect($body['template'])->toBe(['slug' => 'auto_reply_help', 'parameters' => ['code' => '1234']])
        ->and($body)->not->toHaveKey('text');
});

it('send() passes the agent id to the SDK', function () {
    [$sent, $transporter] = sentWithFakeHttpTransporter();

    $sent->send(SentMessage::create()->to('+61412345678')->message('Hello')->agentId('agent-123'));

    $body = json_decode((string) $transporter->lastRequest->getBody(), true);

    expect($body['agent_id'])->toBe('agent-123');
});

it('SentBulkDispatcher templateSlug() is immutable', function () {
    $base = sentWithFakeHttp()->bulk(['+61412345678']);

    expect($base->templateSlug('otp'))->not->toBe($base);
});

it('send() sends only the template id when a name and an id are both set', function () {
    [$sent, $transporter] = sentWithFakeHttpTransporter();

    $sent->send(SentMessage::create()->to('+61412345678')->template('otp', 'tpl-1')->with(['code' => '1234']));

    $body = json_decode((string) $transporter->lastRequest->getBody(), true);

    expect($body['template'])->toBe(['id' => 'tpl-1', 'parameters' => ['code' => '1234']]);
});

it('send() sends the template name when there is no id', function () {
    [$sent, $transporter] = sentWithFakeHttpTransporter();

    $sent->send(SentMessage::create()->to('+61412345678')->template('otp'));

    $body = json_decode((string) $transporter->lastRequest->getBody(), true);

    expect($body['template'])->toBe(['name' => 'otp']);
});

it('send() accepts template parameters', function () {
    $result = sentWithFakeHttp()->send(
        SentMessage::create()->to('+61412345678')->template('otp')->with(['code' => '1234'])
    );

    expect($result)->not->toBeNull();
});

it('send() forwards plain-text content as the text param when no template is set', function () {
    [$sent, $transporter] = sentWithFakeHttpTransporter();

    $sent->send(
        SentMessage::create()->to('+61412345678')->message('Hello world')
    );

    $body = json_decode((string) $transporter->lastRequest->getBody(), true);

    expect($body['text'])->toBe('Hello world')
        ->and($body)->not->toHaveKey('template');
});

it('send() prefers the template over plain-text content when both are set', function () {
    [$sent, $transporter] = sentWithFakeHttpTransporter();

    $sent->send(
        SentMessage::create()->to('+61412345678')->message('Hello world')->template('otp')
    );

    $body = json_decode((string) $transporter->lastRequest->getBody(), true);

    expect($body['template'])->toBe(['name' => 'otp'])
        ->and($body)->not->toHaveKey('text');
});

it('send() accepts a channel override', function () {
    $result = sentWithFakeHttp()->send(
        SentMessage::create()->to('+61412345678')->template('otp')->channel('sms')
    );

    expect($result)->not->toBeNull();
});

it('send() accepts an idempotency key', function () {
    $result = sentWithFakeHttp()->send(
        SentMessage::create()->to('+61412345678')->template('otp')->idempotencyKey('idem-1')
    );

    expect($result)->not->toBeNull();
});

it('send() accepts a profile id', function () {
    $result = sentWithFakeHttp()->send(
        SentMessage::create()->to('+61412345678')->template('otp')->usingProfile('prof-1')
    );

    expect($result)->not->toBeNull();
});

it('send() includes media_urls, scheduled_at, and subject in the request body', function () {
    [$sent, $transporter] = sentWithFakeHttpTransporter();

    $sent->send(
        SentMessage::create()
            ->to('+61412345678')
            ->message('Hello world')
            ->mediaUrls(['https://example.com/a.jpg'])
            ->scheduledAt('2026-10-01T09:00:00+02:00')
            ->subject('Your order shipped')
    );

    $body = json_decode((string) $transporter->lastRequest->getBody(), true);

    expect($body['media_urls'])->toBe(['https://example.com/a.jpg'])
        ->and($body['scheduled_at'])->toBe('2026-10-01T09:00:00+02:00')
        ->and($body['subject'])->toBe('Your order shipped');
});

it('send() includes per-channel sender options in the request body', function () {
    [$sent, $transporter] = sentWithFakeHttpTransporter();

    $sent->send(
        SentMessage::create()
            ->to('+61412345678')
            ->message('Hello world')
            ->channel('sms')
            ->channels([
                'sms' => [[
                    'country' => 'US',
                    'from' => ['+12125550100', '+12125550101'],
                    'strategy' => 'sticky',
                ]],
            ])
    );

    $body = json_decode((string) $transporter->lastRequest->getBody(), true);

    expect($body['channel'])->toBe(['sms'])
        ->and($body['channels'])->toBe([
            'sms' => [[
                'country' => 'US',
                'from' => ['+12125550100', '+12125550101'],
                'strategy' => 'sticky',
            ]],
        ]);
});

it('send() maps the raw response to MessageSendResponse when new fields are set', function () {
    $result = sentWithFakeHttp()->send(
        SentMessage::create()->to('+61412345678')->message('Hello')->subject('Hi')
    );

    expect($result->data->status)->toBe('QUEUED')
        ->and($result->data->templateID)->toBe('tpl-1')
        ->and($result->data->templateName)->toBe('order_confirmation')
        ->and($result->data->recipients[0]->messageID)->toBe('msg-1')
        ->and($result->data->recipients[0]->to)->toBe('+61412345678')
        ->and($result->data->recipients[0]->channel)->toBe('sms')
        ->and($result->data->recipients[0]->body)->toBe('Your order has been confirmed.');
});

it('send() sends Idempotency-Key and x-profile-id headers when new fields are set', function () {
    [$sent, $transporter] = sentWithFakeHttpTransporter();

    $sent->send(
        SentMessage::create()
            ->to('+61412345678')
            ->subject('Hi')
            ->idempotencyKey('idem-1')
            ->usingProfile('prof-1')
    );

    expect($transporter->lastRequest->getHeader('Idempotency-Key'))->toBe(['idem-1'])
        ->and($transporter->lastRequest->getHeader('x-profile-id'))->toBe(['prof-1']);
});

it('dispatch() queues a SendSentMessage job without manager', function () {
    Queue::fake();

    sentWithFakeHttp()->dispatch(
        SentMessage::create()->to('+61412345678')->template('otp')
    );

    Queue::assertPushed(SendSentMessage::class);
});
