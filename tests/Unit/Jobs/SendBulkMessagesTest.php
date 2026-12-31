<?php

declare(strict_types=1);

use Illuminate\Bus\Dispatcher;
use Illuminate\Bus\PendingBatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use SentDm\Client;
use Sujip\SentDm\Events\MessageFailed;
use Sujip\SentDm\Jobs\SendBulkMessages;
use Sujip\SentDm\Messages\SentMessage;
use Sujip\SentDm\Sent;
use Sujip\SentDm\SentBulkDispatcher;

function bulkDispatcher(array $recipients): SentBulkDispatcher
{
    return new SentBulkDispatcher(new Sent(client: new Client(apiKey: 'test')), $recipients);
}

it('dispatches via SentBulkDispatcher', function () {
    Queue::fake();

    bulkDispatcher(['+61412345678', '+61412345679'])->message('Hello')->dispatch();

    Queue::assertPushed(SendBulkMessages::class);
});

it('fans out one SendSentMessage per recipient', function () {
    $recipients = ['+61412345678', '+61412345679', '+61412345670'];
    $captured = [];

    $pendingBatch = Mockery::mock(PendingBatch::class);
    $pendingBatch->shouldReceive('allowFailures')->once()->andReturnSelf();
    $pendingBatch->shouldReceive('dispatch')->once()->andReturnNull();

    $bus = Mockery::mock(Dispatcher::class);
    $bus->shouldReceive('batch')
        ->once()
        ->withArgs(function (array $jobs) use (&$captured) {
            $captured = $jobs;

            return true;
        })
        ->andReturn($pendingBatch);

    $template = SentMessage::create()->message('Hello');

    (new SendBulkMessages($recipients, $template))->handle($bus);

    expect($captured)->toHaveCount(3);
});

it('uses configured tries for the bulk dispatcher job', function () {
    config()->set('sent.queue.tries', 4);

    $job = new SendBulkMessages(['+61412345678'], SentMessage::create()->message('Hello'));

    expect($job->tries)->toBe(4);
});

it('SentBulkDispatcher is immutable', function () {
    $base = bulkDispatcher(['+61412345678']);
    $withTemplate = $base->template('otp');
    $withChannel = $base->channel('sms');
    $withChannelOptions = $base->channels([
        'sms' => [[
            'country' => 'US',
            'from' => ['+12125550100'],
            'strategy' => 'sticky',
        ]],
    ]);

    expect($withTemplate)->not->toBe($base);
    expect($withChannel)->not->toBe($base);
    expect($withChannelOptions)->not->toBe($base);
});

it('SentBulkDispatcher message() is immutable', function () {
    $base = bulkDispatcher(['+61412345678']);
    $with = $base->message('Hello');

    expect($with)->not->toBe($base);
});

it('SentBulkDispatcher with() sets template data immutably', function () {
    $base = bulkDispatcher(['+61412345678']);
    $with = $base->with(['code' => '1234']);

    expect($with)->not->toBe($base);
});

it('SentBulkDispatcher usingProfile() is immutable', function () {
    $base = bulkDispatcher(['+61412345678']);
    $with = $base->usingProfile('prof-1');

    expect($with)->not->toBe($base);
});

it('SentBulkDispatcher tenant() is immutable', function () {
    $base = bulkDispatcher(['+61412345678']);
    $with = $base->tenant('tenant-42');

    expect($with)->not->toBe($base);
});

it('SentBulkDispatcher mediaUrls(), scheduledAt(), and subject() are immutable', function () {
    $base = bulkDispatcher(['+61412345678']);
    $withMedia = $base->mediaUrls(['https://example.com/a.jpg']);
    $withSchedule = $base->scheduledAt('2026-10-01T09:00:00+02:00');
    $withSubject = $base->subject('Hello');

    expect($withMedia)->not->toBe($base)
        ->and($withSchedule)->not->toBe($base)
        ->and($withSubject)->not->toBe($base);
});

it('fans out mediaUrls, scheduledAt, subject, tenant, and channel options onto every recipient job', function () {
    $recipients = ['+61412345678', '+61412345679'];
    $captured = [];

    $pendingBatch = Mockery::mock(PendingBatch::class);
    $pendingBatch->shouldReceive('allowFailures')->once()->andReturnSelf();
    $pendingBatch->shouldReceive('dispatch')->once()->andReturnNull();

    $bus = Mockery::mock(Dispatcher::class);
    $bus->shouldReceive('batch')
        ->once()
        ->withArgs(function (array $jobs) use (&$captured) {
            $captured = $jobs;

            return true;
        })
        ->andReturn($pendingBatch);

    $template = SentMessage::create()
        ->message('Hello')
        ->mediaUrls(['https://example.com/a.jpg'])
        ->scheduledAt('2026-10-01T09:00:00+02:00')
        ->subject('Your order shipped')
        ->tenant('tenant-42')
        ->channels([
            'sms' => [[
                'country' => 'US',
                'from' => ['+12125550100'],
                'strategy' => 'sticky',
            ]],
        ]);

    (new SendBulkMessages($recipients, $template))->handle($bus);

    $message = (fn () => $this->message)->call($captured[0]);

    expect($message->getMediaUrls())->toBe(['https://example.com/a.jpg'])
        ->and($message->getScheduledAt())->toBe('2026-10-01T09:00:00+02:00')
        ->and($message->getSubject())->toBe('Your order shipped')
        ->and($message->getTenant())->toBe('tenant-42')
        ->and($message->getChannelOptions())->toBe([
            'sms' => [[
                'country' => 'US',
                'from' => ['+12125550100'],
                'strategy' => 'sticky',
            ]],
        ]);
});

it('SentBulkDispatcher dispatch() throws when recipients empty', function () {
    bulkDispatcher([])->dispatch();
})->throws(InvalidArgumentException::class);

it('SentBulkDispatcher agentId() is immutable', function () {
    $base = bulkDispatcher(['+61412345678']);
    $with = $base->agentId('agent-123');

    expect($with)->not->toBe($base);
});

it('SentBulkDispatcher idempotencyKey() is immutable', function () {
    $base = bulkDispatcher(['+61412345678']);
    $with = $base->idempotencyKey('campaign-42');

    expect($with)->not->toBe($base);
});

it('SentBulkDispatcher sandbox() is immutable', function () {
    $base = bulkDispatcher(['+61412345678']);
    $with = $base->sandbox();

    expect($with)->not->toBe($base);
});

it('SentBulkDispatcher for() is immutable', function () {
    $model = new class extends Model
    {
        public function getMorphClass(): string
        {
            return 'App\\Models\\Campaign';
        }

        public function getKey(): mixed
        {
            return 42;
        }
    };

    $base = bulkDispatcher(['+61412345678']);
    $with = $base->for($model);

    expect($with)->not->toBe($base);
});

it('fans out agentId, sandbox, and loggable binding onto every recipient job', function () {
    $recipients = ['+61412345678', '+61412345679'];
    $captured = [];

    $model = new class extends Model
    {
        public function getMorphClass(): string
        {
            return 'App\\Models\\Campaign';
        }

        public function getKey(): mixed
        {
            return 42;
        }
    };

    $pendingBatch = Mockery::mock(PendingBatch::class);
    $pendingBatch->shouldReceive('allowFailures')->once()->andReturnSelf();
    $pendingBatch->shouldReceive('dispatch')->once()->andReturnNull();

    $bus = Mockery::mock(Dispatcher::class);
    $bus->shouldReceive('batch')
        ->once()
        ->withArgs(function (array $jobs) use (&$captured) {
            $captured = $jobs;

            return true;
        })
        ->andReturn($pendingBatch);

    $template = SentMessage::create()
        ->message('Hello')
        ->agentId('agent-123')
        ->sandbox()
        ->for($model);

    (new SendBulkMessages($recipients, $template))->handle($bus);

    $message = (fn () => $this->message)->call($captured[0]);

    expect($message->getAgentId())->toBe('agent-123')
        ->and($message->getSandbox())->toBeTrue()
        ->and($message->getLoggableType())->toBe('App\\Models\\Campaign')
        ->and($message->getLoggableId())->toBe('42');
});

it('derives a distinct idempotency key per recipient from the same base key', function () {
    $recipients = ['+61412345678', '+61412345679'];
    $captured = [];

    $pendingBatch = Mockery::mock(PendingBatch::class);
    $pendingBatch->shouldReceive('allowFailures')->once()->andReturnSelf();
    $pendingBatch->shouldReceive('dispatch')->once()->andReturnNull();

    $bus = Mockery::mock(Dispatcher::class);
    $bus->shouldReceive('batch')
        ->once()
        ->withArgs(function (array $jobs) use (&$captured) {
            $captured = $jobs;

            return true;
        })
        ->andReturn($pendingBatch);

    $template = SentMessage::create()
        ->message('Hello')
        ->idempotencyKey('campaign-42');

    (new SendBulkMessages($recipients, $template))->handle($bus);

    $keys = array_map(fn ($job) => (fn () => $this->message)->call($job)->getIdempotencyKey(), $captured);

    expect($keys[0])->not->toBeNull()
        ->and($keys[1])->not->toBeNull()
        ->and($keys[0])->not->toBe($keys[1]);
});

it('leaves the idempotency key null when the template never sets one', function () {
    $recipients = ['+61412345678'];
    $captured = [];

    $pendingBatch = Mockery::mock(PendingBatch::class);
    $pendingBatch->shouldReceive('allowFailures')->once()->andReturnSelf();
    $pendingBatch->shouldReceive('dispatch')->once()->andReturnNull();

    $bus = Mockery::mock(Dispatcher::class);
    $bus->shouldReceive('batch')
        ->once()
        ->withArgs(function (array $jobs) use (&$captured) {
            $captured = $jobs;

            return true;
        })
        ->andReturn($pendingBatch);

    $template = SentMessage::create()->message('Hello');

    (new SendBulkMessages($recipients, $template))->handle($bus);

    $message = (fn () => $this->message)->call($captured[0]);

    expect($message->getIdempotencyKey())->toBeNull();
});

it('failed() dispatches MessageFailed event', function () {
    Event::fake();

    $job = new SendBulkMessages(['+61412345678'], SentMessage::create()->template('otp'));
    $job->failed(new RuntimeException('batch failed'));

    Event::assertDispatched(MessageFailed::class);
});
