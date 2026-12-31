<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Sujip\SentDm\Messages\SentMessage;
use Sujip\SentDm\Sent;

it('creates via static factory', function () {
    expect(SentMessage::create())->toBeInstanceOf(SentMessage::class);
});

it('is immutable, each setter returns new instance', function () {
    $original = SentMessage::create();
    $modified = $original->to('+61412345678');

    expect($modified)->not->toBe($original);
    expect($original->getRecipient())->toBeNull();
    expect($modified->getRecipient())->toBe('+61412345678');
});

it('chains all setters fluently', function () {
    $message = SentMessage::create()
        ->to('+61412345678')
        ->message('Hello world')
        ->channel('whatsapp')
        ->template('order_shipped', 'tmpl-123')
        ->with(['name' => 'Steve'])
        ->usingProfile('profile-abc')
        ->tenant('tenant-42');

    expect($message->getRecipient())->toBe('+61412345678');
    expect($message->getContent())->toBe('Hello world');
    expect($message->getChannel())->toBe('whatsapp');
    expect($message->getTemplateName())->toBe('order_shipped');
    expect($message->getTemplateId())->toBe('tmpl-123');
    expect($message->getTemplateData())->toBe(['name' => 'Steve']);
    expect($message->getProfileId())->toBe('profile-abc');
    expect($message->getTenant())->toBe('tenant-42');
});

it('chains mediaUrls, scheduledAt, and subject fluently', function () {
    $message = SentMessage::create()
        ->to('+61412345678')
        ->mediaUrls(['https://example.com/a.jpg', 'https://example.com/b.jpg'])
        ->scheduledAt('2026-10-01T09:00:00+02:00')
        ->agentId('agent-123')
        ->subject('Your order shipped');

    expect($message->getMediaUrls())->toBe(['https://example.com/a.jpg', 'https://example.com/b.jpg'])
        ->and($message->getScheduledAt())->toBe('2026-10-01T09:00:00+02:00')
        ->and($message->getAgentId())->toBe('agent-123')
        ->and($message->getSubject())->toBe('Your order shipped');
});

it('scheduledAt() accepts a DateTimeInterface and formats it as ATOM', function () {
    $date = new DateTimeImmutable('2026-10-01T07:00:00+00:00');
    $message = SentMessage::create()->scheduledAt($date);

    expect($message->getScheduledAt())->toBe($date->format(DateTimeInterface::ATOM));
});

it('does not mutate original when setting mediaUrls, scheduledAt, or subject', function () {
    $base = SentMessage::create();
    $withMedia = $base->mediaUrls(['https://example.com/a.jpg']);
    $withSchedule = $base->scheduledAt('2026-10-01T09:00:00+02:00');
    $withSubject = $base->subject('Hello');

    expect($base->getMediaUrls())->toBe([])
        ->and($base->getScheduledAt())->toBeNull()
        ->and($base->getSubject())->toBeNull()
        ->and($withMedia->getMediaUrls())->toBe(['https://example.com/a.jpg'])
        ->and($withSchedule->getScheduledAt())->toBe('2026-10-01T09:00:00+02:00')
        ->and($withSubject->getSubject())->toBe('Hello');
});

it('channel() accepts an array to fan out on more than one channel', function () {
    $message = SentMessage::create()->to('+61412345678')->channel(['sms', 'whatsapp']);

    expect($message->getChannel())->toBe('sms')
        ->and($message->getChannels())->toBe(['sms', 'whatsapp']);
});

it('rejects channel sender options without a sender number', function () {
    SentMessage::create()->channels(['sms' => [['country' => 'US']]]);
})->throws(InvalidArgumentException::class);

it('does not mutate original when chaining', function () {
    $base = SentMessage::create()->to('+61412345678');
    $withChannel = $base->channel('sms');
    $withTemplate = $base->template('otp');
    $withChannelOptions = $base->channels([
        'sms' => [[
            'country' => 'US',
            'from' => ['+12125550100'],
            'strategy' => 'sticky',
        ]],
    ]);

    expect($base->getChannel())->toBeNull();
    expect($base->getTemplateName())->toBeNull();
    expect($base->getChannelOptions())->toBe([]);
    expect($withChannel->getChannel())->toBe('sms');
    expect($withTemplate->getTemplateName())->toBe('otp');
    expect($withChannelOptions->getChannelOptions())->toBe([
        'sms' => [[
            'country' => 'US',
            'from' => ['+12125550100'],
            'strategy' => 'sticky',
        ]],
    ]);
});

it('sets idempotency key immutably', function () {
    $original = SentMessage::create();
    $keyed = $original->idempotencyKey('order-123');

    expect($keyed)->not->toBe($original);
    expect($original->getIdempotencyKey())->toBeNull();
    expect($keyed->getIdempotencyKey())->toBe('order-123');
});

it('sets tenant immutably', function () {
    $original = SentMessage::create();
    $scoped = $original->tenant('tenant-42');

    expect($scoped)->not->toBe($original);
    expect($original->getTenant())->toBeNull();
    expect($scoped->getTenant())->toBe('tenant-42');
});

it('rejects an invalid tenant', function (string $tenant) {
    SentMessage::create()->tenant($tenant);
})->with(['empty' => '', 'whitespace' => '  ', 'too long' => str_repeat('a', 192)])
    ->throws(InvalidArgumentException::class);

it('throws LogicException when send called without manager', function () {
    SentMessage::create()->to('+61412345678')->send();
})->throws(LogicException::class);

it('throws LogicException when sendLater called without manager', function () {
    SentMessage::create()->to('+61412345678')->sendLater();
})->throws(LogicException::class);

it('delegates sendLater to manager dispatch', function () {
    $manager = Mockery::mock(Sent::class);
    $message = SentMessage::create()
        ->withManager($manager)
        ->to('+61412345678');

    $manager->shouldReceive('dispatch')->once()->with($message);

    $message->sendLater();
});

it('delegates send to injected manager', function () {
    $manager = Mockery::mock(Sent::class);
    $message = SentMessage::create()
        ->withManager($manager)
        ->to('+61412345678');

    $manager->shouldReceive('send')->once()->with($message)->andReturn(null);

    $message->send();
});

it('withoutManager clears the manager clone without mutating original', function () {
    $manager = Mockery::mock(Sent::class);
    $withManager = SentMessage::create()->withManager($manager);
    $without = $withManager->withoutManager();

    expect($without)->not->toBe($withManager);
    // withoutManager should not throw, if manager were still set, send() would delegate
    // We verify it by confirming send() now throws LogicException (no manager)
    $without->to('+61412345678')->send();
})->throws(LogicException::class);

it('survives serialize/unserialize round-trip without manager', function () {
    $original = SentMessage::create()
        ->to('+61412345678')
        ->message('Hello')
        ->channel('sms')
        ->channels([
            'sms' => [[
                'country' => 'US',
                'from' => ['+12125550100'],
                'strategy' => 'sticky',
            ]],
        ])
        ->template('otp', 'tpl-1')
        ->with(['code' => '1234'])
        ->mediaUrls(['https://example.com/a.jpg'])
        ->scheduledAt('2026-10-01T09:00:00+02:00')
        ->subject('Your order shipped')
        ->usingProfile('prof-1')
        ->tenant('tenant-42')
        ->idempotencyKey('idem-1');

    $restored = unserialize(serialize($original));

    expect($restored->getRecipient())->toBe('+61412345678')
        ->and($restored->getContent())->toBe('Hello')
        ->and($restored->getChannel())->toBe('sms')
        ->and($restored->getChannelOptions())->toBe([
            'sms' => [[
                'country' => 'US',
                'from' => ['+12125550100'],
                'strategy' => 'sticky',
            ]],
        ])
        ->and($restored->getTemplateName())->toBe('otp')
        ->and($restored->getTemplateId())->toBe('tpl-1')
        ->and($restored->getTemplateData())->toBe(['code' => '1234'])
        ->and($restored->getMediaUrls())->toBe(['https://example.com/a.jpg'])
        ->and($restored->getScheduledAt())->toBe('2026-10-01T09:00:00+02:00')
        ->and($restored->getSubject())->toBe('Your order shipped')
        ->and($restored->getProfileId())->toBe('prof-1')
        ->and($restored->getTenant())->toBe('tenant-42')
        ->and($restored->getIdempotencyKey())->toBe('idem-1');
});

it('templateSlug() sets the slug, clears a name and an id, and does not change the original', function () {
    $base = SentMessage::create()->template('otp', 'tpl-1');
    $bySlug = $base->templateSlug('auto_reply_help');

    expect($bySlug)->not->toBe($base)
        ->and($bySlug->getTemplateSlug())->toBe('auto_reply_help')
        ->and($bySlug->getTemplateName())->toBeNull()
        ->and($bySlug->getTemplateId())->toBeNull()
        ->and($base->getTemplateSlug())->toBeNull()
        ->and($base->getTemplateName())->toBe('otp');
});

it('template() clears a slug set before it', function () {
    $message = SentMessage::create()->templateSlug('auto_reply_help')->template('otp');

    expect($message->getTemplateSlug())->toBeNull()
        ->and($message->getTemplateName())->toBe('otp');
});

it('keeps the template slug through serialize and unserialize', function () {
    $restored = unserialize(serialize(SentMessage::create()->to('+61412345678')->templateSlug('auto_reply_help')));

    expect($restored->getTemplateSlug())->toBe('auto_reply_help');
});

it('__unserialize falls back to empty/null for a payload queued before these fields existed', function () {
    $data = [
        'recipient' => '+61412345678',
        'content' => null,
        'channel' => 'sms',
        'templateName' => 'otp',
        'templateId' => null,
        'templateData' => [],
        'profileId' => null,
        'idempotencyKey' => null,
        'sandbox' => null,
        'loggableType' => null,
        'loggableId' => null,
    ];

    $message = new SentMessage;
    $method = new ReflectionMethod($message, '__unserialize');
    $method->invoke($message, $data);

    expect($message->getMediaUrls())->toBe([])
        ->and($message->getTemplateSlug())->toBeNull()
        ->and($message->getScheduledAt())->toBeNull()
        ->and($message->getSubject())->toBeNull()
        ->and($message->getTenant())->toBeNull()
        ->and($message->getChannelOptions())->toBe([]);
});

it('__unserialize falls back to the old single-channel shape', function () {
    $data = [
        'recipient' => '+61412345678',
        'content' => null,
        'channel' => 'sms',
        'templateName' => 'otp',
        'templateId' => null,
        'templateData' => [],
        'profileId' => null,
        'idempotencyKey' => null,
        'sandbox' => null,
        'loggableType' => null,
        'loggableId' => null,
    ];

    $message = new SentMessage;
    $method = new ReflectionMethod($message, '__unserialize');
    $method->invoke($message, $data);

    expect($message->getChannel())->toBe('sms')
        ->and($message->getChannels())->toBe(['sms']);
});

it('sandbox() sets sandbox flag immutably', function () {
    $original = SentMessage::create();
    $sandboxed = $original->sandbox();

    expect($sandboxed)->not->toBe($original)
        ->and($original->getSandbox())->toBeNull()
        ->and($sandboxed->getSandbox())->toBeTrue();
});

it('sandbox(false) clears the sandbox flag', function () {
    $message = SentMessage::create()->sandbox()->sandbox(false);

    expect($message->getSandbox())->toBeFalse();
});

it('for() sets loggable type and id immutably', function () {
    $model = new class extends Model
    {
        public function getMorphClass(): string
        {
            return 'App\\Models\\User';
        }

        public function getKey(): mixed
        {
            return 42;
        }
    };

    $original = SentMessage::create();
    $associated = $original->for($model);

    expect($associated)->not->toBe($original)
        ->and($original->getLoggableType())->toBeNull()
        ->and($original->getLoggableId())->toBeNull()
        ->and($associated->getLoggableType())->toBe('App\\Models\\User')
        ->and($associated->getLoggableId())->toBe('42');
});

it('loggable fields survive serialize/unserialize round-trip', function () {
    $model = new class extends Model
    {
        public function getMorphClass(): string
        {
            return 'App\\Models\\Order';
        }

        public function getKey(): mixed
        {
            return 7;
        }
    };

    $message = SentMessage::create()->to('+61412345678')->for($model);
    $restored = unserialize(serialize($message));

    expect($restored->getLoggableType())->toBe('App\\Models\\Order')
        ->and($restored->getLoggableId())->toBe('7');
});
