<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SentDm\Channels\Rcs\RcCreateParams\AgentUseCase;
use SentDm\Channels\SMS\SMSCreateParams\NumberType;
use SentDm\Channels\Voice\APIResponseOfListOfVoiceNumber;
use SentDm\Channels\Voice\APIResponseOfVoiceCallbackTest;
use SentDm\Channels\Voice\APIResponseOfVoiceNumber;
use SentDm\Channels\Voice\APIResponseOfVoiceNumberCreated;
use SentDm\Channels\Voice\APIResponseOfVoiceSecret;
use SentDm\Channels\Voice\VoiceUpdateParams\Status;
use SentDm\Client;
use SentDm\Core\Exceptions\BadRequestException;
use SentDm\Core\FileParam;
use SentDm\RequestOptions;
use SentDm\Voice\Tokens\APIResponseOfVoiceToken;
use Sujip\SentDm\Resources\Voice;
use Sujip\SentDm\Sent;

it('channels()->get() returns channel state', function () {
    $result = sentApi([
        'customer_id' => 'cust-1',
        'sms' => [[
            'country' => 'US', 'number_type' => 'TEN_DLC', 'sender_value' => null,
            'numbers' => [['sender_value' => '+12125550123', 'sender_id' => 'sender-sms-1', 'area_code' => '212', 'status' => 'ACTIVE']],
            'status' => 'ACTIVE', 'reason_code' => 'CHANNEL_001', 'reason' => 'Waiting on compliance',
            'note' => 'Ready to send',
            'compliance' => ['brand' => ['legal_name' => 'Acme']],
        ]],
        'whatsapp' => [
            'waba_id' => 'waba-1', 'phone_number_id' => 'phone-1', 'solution_id' => 'sol-1',
            'owner_business_id' => 'biz-1', 'status' => 'CONNECTED',
            'reason_code' => 'CHANNEL_002', 'reason' => 'Connect a phone number',
        ],
        'rcs' => [
            'id' => 'rcs-1', 'status' => 'PENDING', 'reason_code' => 'CHANNEL_009',
            'reason' => 'Under review', 'phone_number' => '+12125550123',
        ],
        'mms' => [[
            'country' => 'US', 'number_type' => 'LONG_CODE', 'sender_value' => '+12125550123',
            'status' => 'ACTIVE',
        ]],
        'voice' => [[
            'number' => '+12125550100', 'status' => 'ACTIVE', 'default_for_app_calls' => true,
            'callback_url' => 'https://example.com/voice',
            'created_at' => '2026-10-03T00:00:00+00:00',
            'updated_at' => '2026-10-03T00:01:00+00:00',
        ]],
    ])->channels()->get();

    $state = $result->data;

    expect($state->customerID)->toBe('cust-1')
        ->and($state->sms[0]->country)->toBe('US')
        ->and($state->sms[0]->numberType)->toBe('TEN_DLC')
        ->and($state->sms[0]->numbers[0]->senderValue)->toBe('+12125550123')
        ->and($state->sms[0]->numbers[0]->senderID)->toBe('sender-sms-1')
        ->and($state->sms[0]->numbers[0]->areaCode)->toBe('212')
        ->and($state->sms[0]->numbers[0]->status)->toBe('ACTIVE')
        ->and($state->sms[0]->status)->toBe('ACTIVE')
        ->and($state->sms[0]->reasonCode)->toBe('CHANNEL_001')
        ->and($state->sms[0]->reason)->toBe('Waiting on compliance')
        ->and($state->sms[0]->compliance->brand)->toBe(['legal_name' => 'Acme'])
        ->and($state->whatsapp->wabaID)->toBe('waba-1')
        ->and($state->whatsapp->phoneNumberID)->toBe('phone-1')
        ->and($state->whatsapp->solutionID)->toBe('sol-1')
        ->and($state->whatsapp->ownerBusinessID)->toBe('biz-1')
        ->and($state->whatsapp->status)->toBe('CONNECTED')
        ->and($state->whatsapp->reasonCode)->toBe('CHANNEL_002')
        ->and($state->rcs->id)->toBe('rcs-1')
        ->and($state->rcs->status)->toBe('PENDING')
        ->and($state->rcs->phoneNumber)->toBe('+12125550123')
        ->and($state->mms[0]->country)->toBe('US')
        ->and($state->mms[0]->numberType)->toBe('LONG_CODE')
        ->and($state->mms[0]->senderValue)->toBe('+12125550123')
        ->and($state->voice[0]->number)->toBe('+12125550100')
        ->and($state->voice[0]->status)->toBe('ACTIVE')
        ->and($state->voice[0]->defaultForAppCalls)->toBeTrue()
        ->and($state->voice[0]->callbackURL)->toBe('https://example.com/voice');
});

it('channels()->smsMarkets() lists SMS markets', function () {
    $result = sentApiList([[
        'country' => 'US', 'number_type' => 'TEN_DLC', 'sender_value' => null,
        'numbers' => [['sender_value' => '+12125550123', 'sender_id' => 'sender-market-1', 'area_code' => '212', 'status' => 'ACTIVE']],
        'status' => 'ACTIVE', 'reason_code' => 'CHANNEL_001', 'reason' => 'Waiting on compliance',
        'note' => 'Ready to send',
        'compliance' => ['brand' => ['legal_name' => 'Acme']],
    ]])->channels()->smsMarkets();

    expect($result->data[0]->country)->toBe('US')
        ->and($result->data[0]->numberType)->toBe('TEN_DLC')
        ->and($result->data[0]->numbers[0]->senderValue)->toBe('+12125550123')
        ->and($result->data[0]->numbers[0]->senderID)->toBe('sender-market-1')
        ->and($result->data[0]->status)->toBe('ACTIVE')
        ->and($result->data[0]->reasonCode)->toBe('CHANNEL_001')
        ->and($result->data[0]->reason)->toBe('Waiting on compliance')
        ->and($result->data[0]->compliance->brand)->toBe(['legal_name' => 'Acme']);
});

it('channels()->findSmsMarket() retrieves an SMS market', function () {
    $result = sentApi([
        'country' => 'US', 'number_type' => 'TEN_DLC',
        'status' => 'ACTIVE', 'note' => 'Ready to send',
        'compliance' => ['brand' => ['legal_name' => 'Acme']],
    ])
        ->channels()
        ->findSmsMarket('US', 'TEN_DLC');

    expect($result->data->country)->toBe('US')
        ->and($result->data->numberType)->toBe('TEN_DLC')
        ->and($result->data->status)->toBe('ACTIVE')
        ->and($result->data->compliance->brand)->toBe(['legal_name' => 'Acme']);
});

it('channels() reads go to their method and path', function () {
    [$captured, $sent] = capturedSentHeaders(['customer_id' => 'c']);
    $path = fn (): string => (string) parse_url((string) $captured->uri, PHP_URL_PATH);

    $sent->channels()->get();
    expect([$captured->method, $path()])->toBe(['GET', '/v3/channels']);

    $sent->channels()->smsMarkets();
    expect([$captured->method, $path()])->toBe(['GET', '/v3/channels/sms']);

    $sent->channels()->findSmsMarket('US', 'TEN_DLC');
    expect([$captured->method, $path()])->toBe(['GET', '/v3/channels/sms/US/TEN_DLC']);
});

it('channels()->findSmsMarket() encodes the country and type in the path', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US']);

    $sent->channels()->findSmsMarket('a/b', 'c d');

    expect($captured->uri)->toContain('/v3/channels/sms/a%2Fb/c%20d');
});

it('channels()->profile() scopes the reads to a child profile', function () {
    [$captured, $sent] = capturedSentHeaders(['customer_id' => 'c']);
    $scoped = $sent->channels()->profile('prof-1');

    foreach ([fn () => $scoped->get(), fn () => $scoped->smsMarkets(), fn () => $scoped->findSmsMarket('US', 'TEN_DLC')] as $call) {
        $captured->headers = null;
        $call();
        expect($captured->headers['x-profile-id'] ?? [])->toBe(['prof-1']);
    }
});

it('channels()->get() leaves a field the API omits unset', function () {
    $state = sentApi([
        'customer_id' => 'cust-1',
        'whatsapp' => ['waba_id' => 'waba-1', 'status' => 'ACTIVE'],
    ])->channels()->get()->data;

    expect($state->whatsapp->status)->toBe('ACTIVE')
        ->and(isset($state->whatsapp->reason))->toBeFalse()
        ->and($state->whatsapp->reason ?? null)->toBeNull()
        ->and(isset($state->sms))->toBeFalse();
});

it('channels()->voice() returns a Voice resource', function () {
    expect(sentApi()->channels()->voice())->toBeInstanceOf(Voice::class);
});

it('channels()->voice()->create() enables a voice number', function () {
    $result = sentApi([
        'number' => '+12125550100',
        'sender_id' => 'sender-voice-1',
        'status' => 'ACTIVE',
        'callback_url' => 'https://example.com/voice',
        'default_for_app_calls' => true,
        'callback_secret' => 'voice_secret_1',
        'created_at' => '2026-10-01T00:00:00Z',
        'updated_at' => '2026-10-01T00:00:00Z',
    ])->channels()->voice()->create('https://example.com/voice', number: '+12125550100');

    expect($result)->toBeInstanceOf(APIResponseOfVoiceNumberCreated::class)
        ->and($result->data->number)->toBe('+12125550100')
        ->and($result->data->senderID)->toBe('sender-voice-1')
        ->and($result->data->callbackSecret)->toBe('voice_secret_1');
});

it('channels()->voice()->retrieve() reads a voice number', function () {
    $result = sentApi([
        'number' => '+12125550100',
        'sender_id' => 'sender-voice-2',
        'status' => 'ACTIVE',
        'callback_url' => 'https://example.com/voice',
        'default_for_app_calls' => true,
        'created_at' => '2026-10-01T00:00:00Z',
        'updated_at' => '2026-10-01T00:00:00Z',
    ])->channels()->voice()->retrieve('+12125550100');

    expect($result)->toBeInstanceOf(APIResponseOfVoiceNumber::class)
        ->and($result->data->number)->toBe('+12125550100')
        ->and($result->data->senderID)->toBe('sender-voice-2')
        ->and($result->data->callbackURL)->toBe('https://example.com/voice');
});

it('channels()->voice() lets the SDK encode plus signs in number paths', function () {
    [$captured, $sent] = capturedSentHeaders([
        'number' => '+12125550100',
        'status' => 'ACTIVE',
    ]);

    $sent->channels()->voice()->retrieve('+12125550100');

    expect($captured->uri)->toContain('/v3/channels/voice/%2B12125550100');
});

it('channels()->voice()->update() updates a voice number', function () {
    $result = sentApi([
        'number' => '+12125550100',
        'status' => 'INACTIVE',
        'callback_url' => 'https://example.com/new-voice',
        'default_for_app_calls' => false,
    ])->channels()->voice()->update('+12125550100', callbackUrl: 'https://example.com/new-voice', status: Status::INACTIVE);

    expect($result)->toBeInstanceOf(APIResponseOfVoiceNumber::class)
        ->and($result->data->status)->toBe('INACTIVE')
        ->and($result->data->callbackURL)->toBe('https://example.com/new-voice');
});

it('channels()->voice()->update() accepts lowercase status names', function () {
    [$captured, $sent] = capturedSentHeaders(['number' => '+12125550100']);
    $sent->channels()->voice()->update('+12125550100', status: 'active');

    $body = json_decode((string) $captured->body, true);
    expect($body['status'])->toBe('ACTIVE');
});

it('channels()->voice()->update(unbindAgent: true) sends a literal null agent_id', function () {
    [$captured, $sent] = capturedSentHeaders(['number' => '+12125550100', 'routes_to' => 'callback']);
    $result = $sent->channels()->voice()->profile('profile_1')->update('+12125550100', callbackUrl: 'https://example.com/voice', unbindAgent: true);

    $body = json_decode((string) $captured->body, true);
    expect($body)->toHaveKey('agent_id')
        ->and($body['agent_id'])->toBeNull()
        ->and($body['callback_url'])->toBe('https://example.com/voice')
        ->and($captured->uri)->toContain('/v3/channels/voice/%2B12125550100')
        ->and($captured->headers['x-profile-id'][0] ?? null)->toBe('profile_1')
        ->and($result)->toBeInstanceOf(APIResponseOfVoiceNumber::class)
        ->and($result->data->routesTo)->toBe('callback');
});

it('channels()->voice()->list() lists voice numbers', function () {
    $result = sentApiList([[
        'number' => '+12125550100',
        'sender_id' => 'sender-voice-3',
        'status' => 'ACTIVE',
        'default_for_app_calls' => true,
    ]])->channels()->voice()->list();

    expect($result)->toBeInstanceOf(APIResponseOfListOfVoiceNumber::class)
        ->and($result->data[0]->number)->toBe('+12125550100')
        ->and($result->data[0]->senderID)->toBe('sender-voice-3')
        ->and($result->data[0]->defaultForAppCalls)->toBeTrue();
});

it('channels()->voice()->createToken() creates a voice token', function () {
    $result = sentApi([
        'token' => 'voice_token_1',
        'identity' => 'agent-1',
        'number' => '+12125550100',
        'expires_at' => '2026-10-01T00:10:00Z',
    ])->channels()->voice()->createToken('agent-1', number: '+12125550100', ttl: 600);

    expect($result)->toBeInstanceOf(APIResponseOfVoiceToken::class)
        ->and($result->data->token)->toBe('voice_token_1')
        ->and($result->data->identity)->toBe('agent-1');
});

it('channels()->voice()->rotateSecret() returns the new voice callback secret', function () {
    $result = sentApi(['callback_secret' => 'voice_secret_2'])
        ->channels()
        ->voice()
        ->rotateSecret('+12125550100');

    expect($result)->toBeInstanceOf(APIResponseOfVoiceSecret::class)
        ->and($result->data->callbackSecret)->toBe('voice_secret_2');
});

it('channels()->voice()->test() returns the callback test result', function () {
    $result = sentApi([
        'outcome' => 'ok',
        'call_id' => 'call_1',
        'request' => ['url' => 'https://example.com/voice'],
        'response' => ['status_code' => 200, 'body' => '{}'],
    ])->channels()->voice()->test('+12125550100');

    expect($result)->toBeInstanceOf(APIResponseOfVoiceCallbackTest::class)
        ->and($result->data->outcome)->toBe('ok')
        ->and($result->data->callID)->toBe('call_1');
});
it('channels()->addSmsMarket() adds an SMS market', function () {
    $result = sentApi([
        'country' => 'US', 'number_type' => 'TEN_DLC', 'sender_value' => null,
        'status' => 'PENDING', 'note' => 'Waiting for review', 'compliance' => null,
    ])
        ->channels()
        ->addSmsMarket(['country' => 'US', 'number_type' => 'TEN_DLC']);

    expect($result->data->country)->toBe('US')
        ->and($result->data->numberType)->toBe('TEN_DLC')
        ->and($result->data->status)->toBe('PENDING');
});

it('channels()->addSmsMarket() with a FileParam sends a multipart request with renamed fields', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'XK', 'number_type' => 'ALPHANUMERIC']);

    $sent->channels()->addSmsMarket([
        'country' => 'XK',
        'number_type' => 'ALPHANUMERIC',
        'sender_value' => 'EXAMPLE',
        'business_registration' => FileParam::fromString('pdf bytes', 'registration.pdf'),
    ]);

    expect($captured->headers['Content-Type'][0] ?? null)->toStartWith('multipart/form-data')
        ->and($captured->body)->toContain('name="numberType"')
        ->and($captured->body)->toContain('name="senderValue"')
        ->and($captured->body)->not->toContain('name="number_type"')
        ->and($captured->body)->not->toContain('name="sender_value"');
});

it('channels()->addSmsMarket() with a FileParam sends number_type in upper case', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'XK', 'number_type' => 'ALPHANUMERIC']);

    $sent->channels()->addSmsMarket([
        'country' => 'XK',
        'number_type' => 'alphanumeric',
        'business_registration' => FileParam::fromString('pdf bytes', 'registration.pdf'),
    ]);

    expect($captured->body)->toMatch('/name="numberType"\r\nContent-Type: text\/plain\r\n\r\nALPHANUMERIC\r\n/');
});

it('channels()->addSmsMarket() throws on an unknown number_type before uploading a document', function () {
    sentApi()->channels()->addSmsMarket([
        'country' => 'XK',
        'number_type' => 'NOT_A_TYPE',
        'business_registration' => FileParam::fromString('pdf bytes', 'registration.pdf'),
    ]);
})->throws(InvalidArgumentException::class, 'A valid number_type is required for addSmsMarket()');

it('channels()->addSmsMarket() throws when compliance is combined with a document', function () {
    sentApi()->channels()->addSmsMarket([
        'country' => 'XK',
        'number_type' => 'ALPHANUMERIC',
        'compliance' => ['brand' => ['inherit' => true]],
        'business_registration' => FileParam::fromString('pdf bytes', 'registration.pdf'),
    ]);
})->throws(InvalidArgumentException::class, 'compliance is not supported together with a document upload');

it('channels()->updateSmsMarket() updates an SMS market', function () {
    $result = sentApi([
        'country' => 'US', 'number_type' => 'TEN_DLC',
        'status' => 'ACTIVE', 'note' => 'Ready to send',
        'compliance' => ['brand' => ['legal_name' => 'Test Co']],
    ])
        ->channels()
        ->updateSmsMarket('US', 'TEN_DLC', ['sandbox' => true]);

    expect($result->data->country)->toBe('US')
        ->and($result->data->numberType)->toBe('TEN_DLC')
        ->and($result->data->status)->toBe('ACTIVE')
        ->and($result->data->compliance->brand)->toBe(['legal_name' => 'Test Co']);
});

it('channels()->smsMarket() builder adds an SMS market', function () {
    $result = sentApi([
        'country' => 'US', 'number_type' => 'TEN_DLC', 'sender_value' => null,
        'status' => 'PENDING', 'note' => 'Waiting for review', 'compliance' => null,
    ])
        ->channels()
        ->smsMarket()
        ->country('US')
        ->numberType('TEN_DLC')
        ->save();

    expect($result->data->country)->toBe('US')
        ->and($result->data->numberType)->toBe('TEN_DLC')
        ->and($result->data->status)->toBe('PENDING');
});

it('channels()->smsMarket() builder throws without a numberType', function () {
    sentApi()->channels()->smsMarket()->country('US')->save();
})->throws(InvalidArgumentException::class, 'A number type is required');

it('channels()->smsMarket() builder sends areaCodes', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'TEN_DLC']);

    $sent->channels()->smsMarket()
        ->country('US')
        ->numberType('TEN_DLC')
        ->areaCodes(['212', '646'])
        ->save();

    $body = json_decode((string) $captured->body, true);

    expect($body['area_codes'])->toBe(['212', '646']);
});

it('channels()->smsMarket() builder sends numbers', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'LOCAL']);

    $sent->channels()->smsMarket()
        ->country('US')
        ->numberType('LOCAL')
        ->numbers([['area_code' => '212', 'quantity' => 2]])
        ->save();

    $body = json_decode((string) $captured->body, true);

    expect($body['numbers'])->toEqual([['area_code' => '212', 'quantity' => 2]]);
});

it('channels()->smsMarket() builder rejects numbers with areaCodes', function () {
    sentApi()->channels()->smsMarket()
        ->country('US')
        ->numberType('LOCAL')
        ->areaCodes(['212'])
        ->numbers([['area_code' => '212', 'quantity' => 2]])
        ->save();
})->throws(InvalidArgumentException::class, 'numbers() and areaCodes() cannot be used together');

it('channels()->smsMarket() builder attach() sends a multipart request with renamed fields', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'XK', 'number_type' => 'ALPHANUMERIC']);

    $sent->channels()->smsMarket()
        ->country('XK')
        ->numberType('ALPHANUMERIC')
        ->senderValue('EXAMPLE')
        ->attach('business_registration', FileParam::fromString('pdf bytes', 'registration.pdf'))
        ->save();

    expect($captured->headers['Content-Type'][0] ?? null)->toStartWith('multipart/form-data')
        ->and($captured->body)->toContain('name="numberType"')
        ->and($captured->body)->toContain('name="senderValue"');
});

it('channels()->smsMarket() builder throws when compliance is combined with a document', function () {
    sentApi()->channels()->smsMarket()
        ->country('XK')
        ->numberType('ALPHANUMERIC')
        ->compliance(['brand' => ['inherit' => true]])
        ->attach('business_registration', FileParam::fromString('pdf bytes', 'registration.pdf'))
        ->save();
})->throws(InvalidArgumentException::class, 'compliance is not supported together with a document upload');

it('channels()->updateSmsMarketBuilder() updates an SMS market', function () {
    $result = sentApi([
        'country' => 'US', 'number_type' => 'TEN_DLC',
        'status' => 'ACTIVE', 'note' => 'Ready to send', 'compliance' => ['brand' => ['legal_name' => 'Test Co']],
    ])
        ->channels()
        ->updateSmsMarketBuilder('US', 'TEN_DLC')
        ->compliance(['brand' => ['legal_name' => 'Test Co']])
        ->save();

    expect($result->data->country)->toBe('US')
        ->and($result->data->numberType)->toBe('TEN_DLC')
        ->and($result->data->compliance->brand)->toBe(['legal_name' => 'Test Co']);
});

it('channels()->updateSmsMarketBuilder() throws when country() is called, the path decides the market', function () {
    sentApi()->channels()->updateSmsMarketBuilder('US', 'TEN_DLC')->country('GB')->save();
})->throws(InvalidArgumentException::class, 'country() and numberType() are not supported on update()');

it('channels()->updateSmsMarketBuilder() throws when numberType() is called, the path decides the market', function () {
    sentApi()->channels()->updateSmsMarketBuilder('US', 'TEN_DLC')->numberType('LOCAL')->save();
})->throws(InvalidArgumentException::class, 'country() and numberType() are not supported on update()');

it('channels()->smsMarket() builder throws without a country', function () {
    sentApi()->channels()->smsMarket()->numberType('TEN_DLC')->save();
})->throws(InvalidArgumentException::class, 'A country is required');

it('channels()->updateSmsMarketBuilder() throws when senderValue() is called, the API rejects it there', function () {
    sentApi()->channels()->updateSmsMarketBuilder('US', 'TEN_DLC')->senderValue('Acme')->save();
})->throws(InvalidArgumentException::class, 'senderValue(), areaCodes(), and numbers() are not supported on update()');

it('channels()->updateSmsMarketBuilder() throws when areaCodes() is called, the API rejects it there', function () {
    sentApi()->channels()->updateSmsMarketBuilder('US', 'TEN_DLC')->areaCodes(['212'])->save();
})->throws(InvalidArgumentException::class, 'senderValue(), areaCodes(), and numbers() are not supported on update()');

it('channels()->updateSmsMarketBuilder() throws when numbers() is called, the API rejects it there', function () {
    sentApi()->channels()->updateSmsMarketBuilder('US', 'TEN_DLC')
        ->numbers([['area_code' => '212', 'quantity' => 2]])
        ->save();
})->throws(InvalidArgumentException::class, 'senderValue(), areaCodes(), and numbers() are not supported on update()');

it('channels()->updateSmsMarketBuilder() throws when attach() is used, update does not support multipart', function () {
    sentApi()->channels()->updateSmsMarketBuilder('US', 'TEN_DLC')
        ->attach('business_registration', FileParam::fromString('pdf bytes', 'registration.pdf'))
        ->save();
})->throws(InvalidArgumentException::class, 'attach() is not supported on update()');

it('channels()->addSmsMarket() sends the typed create body with a normalized number type', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'LOCAL']);

    $sent->channels()->addSmsMarket([
        'country' => 'US',
        'number_type' => 'LOCAL',
        'numbers' => [['areaCode' => '212', 'quantity' => 2]],
        'sandbox' => true,
    ], 'idem-1');

    expect($captured->uri)->toContain('/v3/channels/sms')
        ->and($captured->headers['Content-Type'][0] ?? '')->toContain('application/json')
        ->and(json_decode((string) $captured->body, true))->toEqual([
            'number_type' => 'LOCAL',
            'country' => 'US',
            'numbers' => [['area_code' => '212', 'quantity' => 2]],
            'sandbox' => true,
        ])
        ->and($captured->headers['Idempotency-Key'] ?? [])->toBe(['idem-1']);
});

it('channels()->addSmsMarket() rejects an unknown number type', function () {
    sentApi()->channels()->addSmsMarket(['country' => 'US', 'number_type' => 'NOPE']);
})->throws(InvalidArgumentException::class, 'A valid number_type is required');

it('channels()->addSmsMarket() with a FileParam keeps an explicit sandbox flag and the profile header', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'XK', 'number_type' => 'ALPHANUMERIC']);

    $sent->channels()->profile('prof-1')->addSmsMarket([
        'country' => 'XK',
        'number_type' => 'ALPHANUMERIC',
        'sandbox' => true,
        'business_registration' => FileParam::fromString('pdf bytes', 'registration.pdf'),
    ]);

    expect($captured->body)->toContain('name="sandbox"')
        ->and($captured->headers['x-profile-id'] ?? [])->toBe(['prof-1']);
});

it('channels()->updateSmsMarket() sends only the fields given, to the market path', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'TEN_DLC']);

    $sent->channels()->updateSmsMarket('US', 'TEN_DLC', ['compliance' => ['brand' => ['contactPhone' => '+12125550123']]], 'idem-1');

    expect($captured->uri)->toContain('/v3/channels/sms/US/TEN_DLC')
        ->and(json_decode((string) $captured->body, true))->toBe(['compliance' => ['brand' => ['contact_phone' => '+12125550123']]]);
});

it('channels()->addSmsMarket() accepts a lower-case number type and sends it upper-case', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'LOCAL']);

    $sent->channels()->addSmsMarket(['country' => 'US', 'number_type' => 'local']);

    expect(json_decode((string) $captured->body, true)['number_type'])->toBe('LOCAL');
});

it('channels()->updateSmsMarket() sends an explicit null compliance to clear it', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'TEN_DLC']);

    $sent->channels()->updateSmsMarket('US', 'TEN_DLC', ['compliance' => null, 'sandbox' => true]);

    expect(json_decode((string) $captured->body, true))->toBe(['compliance' => null, 'sandbox' => true]);
});

it('channels()->updateSmsMarket() leaves compliance out of the body when the key is absent', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'TEN_DLC']);

    $sent->channels()->updateSmsMarket('US', 'TEN_DLC', ['sandbox' => true]);

    expect(json_decode((string) $captured->body, true))->toBe(['sandbox' => true]);
});

it('channels()->updateSmsMarket() keeps nested nulls so a single field can be cleared', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'TEN_DLC']);

    $sent->channels()->updateSmsMarket('US', 'TEN_DLC', ['compliance' => ['brand' => ['contactPhone' => null, 'contactEmail' => 'a@b.co']]]);

    expect(json_decode((string) $captured->body, true))->toBe(['compliance' => ['brand' => ['contact_email' => 'a@b.co', 'contact_phone' => null]]]);
});

it('channels() SMS create and update go to their method and path', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US']);
    $path = fn (): string => (string) parse_url((string) $captured->uri, PHP_URL_PATH);

    $sent->channels()->addSmsMarket(['country' => 'US', 'number_type' => 'LOCAL']);
    expect([$captured->method, $path()])->toBe(['POST', '/v3/channels/sms']);

    $sent->channels()->updateSmsMarket('US', 'TEN_DLC', ['sandbox' => true]);
    expect([$captured->method, $path()])->toBe(['PATCH', '/v3/channels/sms/US/TEN_DLC']);

    $sent->channels()->updateSmsMarket('US', 'TEN_DLC', ['compliance' => ['brand' => null]]);
    expect([$captured->method, $path()])->toBe(['PATCH', '/v3/channels/sms/US/TEN_DLC']);
});

it('channels()->addSmsMarket() sends numbers and area codes under their wire names', function (array $numbers) {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US']);

    $sent->channels()->addSmsMarket(['country' => 'US', 'number_type' => 'LOCAL', 'numbers' => $numbers]);

    expect(json_decode((string) $captured->body, true)['numbers'])->toEqual([['area_code' => '212', 'quantity' => 2]]);
})->with([
    'camelCase' => [[['areaCode' => '212', 'quantity' => 2]]],
    'snake_case' => [[['area_code' => '212', 'quantity' => 2]]],
]);

it('channels()->addSmsMarket() sends area codes as a list', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US']);

    $sent->channels()->addSmsMarket(['country' => 'US', 'number_type' => 'LOCAL', 'area_codes' => ['212', '646']]);

    expect(json_decode((string) $captured->body, true)['area_codes'])->toBe(['212', '646']);
});

it('channels()->addSmsMarket() refuses a key it would drop', function (array $extra, string $key) {
    sentApi()->channels()->addSmsMarket(['country' => 'US', 'number_type' => 'TEN_DLC'] + $extra);
})->with([
    'camelCase number type' => [['numberType' => 'LOCAL'], 'numberType'],
    'unknown key' => [['colour' => 'red'], 'colour'],
])->throws(InvalidArgumentException::class, 'Unknown key(s) for addSmsMarket()');

it('channels()->updateSmsMarket() refuses numbers, which the SDK cannot send yet', function () {
    sentApi()->channels()->updateSmsMarket('US', 'TEN_DLC', ['numbers' => [['number' => '+1']]]);
})->throws(InvalidArgumentException::class, 'Unknown key(s) for updateSmsMarket(): numbers. Allowed: compliance, sandbox.');

it('channels()->addSmsMarket() accepts a NumberType enum', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'LOCAL']);

    $sent->channels()->addSmsMarket(['country' => 'US', 'number_type' => NumberType::LOCAL]);

    expect(json_decode((string) $captured->body, true)['numberType'] ?? json_decode((string) $captured->body, true)['number_type'])->toBe('LOCAL');
});

it('channels()->addSmsMarket() rejects an empty, blank or non-string number_type', function (mixed $value) {
    sentApi()->channels()->addSmsMarket(['country' => 'US', 'number_type' => $value]);
})->with(['empty' => [''], 'blank' => ['  '], 'integer' => [7], 'array' => [['LOCAL']]])
    ->throws(InvalidArgumentException::class, 'A valid number_type is required');

it('channels()->addSmsMarket() with a document returns the full response, meta included', function () {
    [, $sent] = capturedSentHeaders(['country' => 'XK', 'number_type' => 'ALPHANUMERIC']);

    $result = $sent->channels()->addSmsMarket([
        'country' => 'XK',
        'number_type' => 'ALPHANUMERIC',
        'business_registration' => FileParam::fromString('pdf bytes', 'registration.pdf'),
    ]);

    expect($result->meta->requestID)->toBe('t')
        ->and($result->data->country)->toBe('XK');
});

it('channels()->updateSmsMarket() that clears a value returns the full response and encodes the path', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'a/b', 'number_type' => 'x y']);

    $result = $sent->channels()->updateSmsMarket('a/b', 'x y', ['compliance' => ['brand' => null]]);

    expect($captured->method)->toBe('PATCH')
        ->and($captured->uri)->toContain('/v3/channels/sms/a%2Fb/x%20y')
        ->and($result->meta->requestID)->toBe('t');
});

it('channels()->addSmsMarket() throws when area_codes or numbers are combined with a document', function (array $extra, string $key) {
    sentApi()->channels()->addSmsMarket([
        'country' => 'US',
        'number_type' => 'LOCAL',
        'business_registration' => FileParam::fromString('pdf bytes', 'registration.pdf'),
    ] + $extra);
})->with([
    'area_codes' => [['area_codes' => ['212']], 'area_codes'],
    'numbers' => [['numbers' => [['area_code' => '212', 'quantity' => 2]]], 'numbers'],
])->throws(InvalidArgumentException::class, 'is not supported together with a document upload on addSmsMarket()');

it('channels()->smsMarket() builder throws when attach() is combined with areaCodes', function () {
    sentApi()->channels()->smsMarket()->country('US')->numberType('LOCAL')->areaCodes(['212'])
        ->attach('business_registration', FileParam::fromString('pdf bytes', 'registration.pdf'))->save();
})->throws(InvalidArgumentException::class, 'area_codes is not supported together with a document upload');

it('channels()->addSmsMarket() refuses a document named after a field', function () {
    sentApi()->channels()->addSmsMarket([
        'country' => FileParam::fromString('pdf bytes', 'registration.pdf'),
        'number_type' => 'ALPHANUMERIC',
    ]);
})->throws(InvalidArgumentException::class, 'A document cannot use the name of a field for addSmsMarket(): country.');

it('channels()->addSmsMarket() sends every field it was given in the typed body', function () {
    [$captured, $sent] = capturedSentHeaders(['country' => 'US', 'number_type' => 'TEN_DLC']);

    $sent->channels()->addSmsMarket([
        'country' => 'US',
        'number_type' => 'TEN_DLC',
        'sender_value' => 'ACME',
        'area_codes' => ['212'],
        'compliance' => ['brand' => ['inherit' => true]],
        'sandbox' => true,
    ]);

    expect(json_decode((string) $captured->body, true))->toEqual([
        'country' => 'US',
        'number_type' => 'TEN_DLC',
        'sender_value' => 'ACME',
        'area_codes' => ['212'],
        'compliance' => ['brand' => ['inherit' => true]],
        'sandbox' => true,
    ]);
});

it('channels() refuses a sandbox value that is not a bool, so a real call is never made by mistake', function (string $method, array $data) {
    $sent = sentApi();

    match ($method) {
        'addSmsMarket' => $sent->channels()->addSmsMarket($data),
        'updateSmsMarket' => $sent->channels()->updateSmsMarket('US', 'TEN_DLC', $data),
        'addWhatsapp' => $sent->channels()->addWhatsapp($data),
        'addRcs' => $sent->channels()->addRcs($data),
    };
})->with([
    'sms create, string' => ['addSmsMarket', ['country' => 'US', 'number_type' => 'TEN_DLC', 'sandbox' => 'true']],
    'sms update, string' => ['updateSmsMarket', ['compliance' => ['brand' => ['inherit' => true]], 'sandbox' => 'yes']],
    'whatsapp, int' => ['addWhatsapp', ['waba_id' => 'w', 'sandbox' => 1]],
    'rcs, string' => ['addRcs', fullRcsBody(['sandbox' => 'false'])],
])->throws(InvalidArgumentException::class, 'sandbox must be true or false.');
it('channels()->addWhatsapp() adds a WhatsApp channel', function () {
    $result = sentApi([
        'waba_id' => 'waba-1', 'phone_number_id' => 'phone-1', 'solution_id' => 'sol-1',
        'owner_business_id' => 'biz-1', 'status' => 'PENDING',
    ])->channels()->addWhatsapp(['waba_id' => 'waba-1']);

    expect($result->data->wabaID)->toBe('waba-1')
        ->and($result->data->phoneNumberID)->toBe('phone-1')
        ->and($result->data->solutionID)->toBe('sol-1')
        ->and($result->data->ownerBusinessID)->toBe('biz-1')
        ->and($result->data->status)->toBe('PENDING');
});

it('channels()->whatsapp() builder adds a WhatsApp channel', function () {
    $result = sentApi([
        'waba_id' => 'waba-1', 'phone_number_id' => 'phone-1', 'solution_id' => 'sol-1',
        'owner_business_id' => 'biz-1', 'status' => 'PENDING',
    ])->channels()->whatsapp()->wabaId('waba-1')->phoneNumberId('phone-1')->save();

    expect($result->data->wabaID)->toBe('waba-1')
        ->and($result->data->phoneNumberID)->toBe('phone-1')
        ->and($result->data->solutionID)->toBe('sol-1')
        ->and($result->data->ownerBusinessID)->toBe('biz-1')
        ->and($result->data->status)->toBe('PENDING');
});

it('channels()->whatsapp() builder throws without a wabaId', function () {
    sentApi()->channels()->whatsapp()->save();
})->throws(InvalidArgumentException::class, 'A WABA id is required');

it('channels()->addWhatsapp() sends the waba id, phone number id and sandbox flag', function () {
    [$captured, $sent] = capturedSentHeaders(['waba_id' => 'waba-1']);

    $sent->channels()->addWhatsapp(['waba_id' => 'waba-1', 'phone_number_id' => 'phone-1', 'sandbox' => true], 'idem-1');

    expect($captured->uri)->toContain('/v3/channels/whatsapp')
        ->and(json_decode((string) $captured->body, true))->toBe([
            'phone_number_id' => 'phone-1',
            'sandbox' => true,
            'waba_id' => 'waba-1',
        ])
        ->and($captured->headers['Idempotency-Key'] ?? [])->toBe(['idem-1']);
});

it('channels()->addWhatsapp() throws without a waba id', function () {
    sentApi()->channels()->addWhatsapp(['phone_number_id' => 'phone-1']);
})->throws(InvalidArgumentException::class, 'Missing required field for addWhatsapp(): waba_id');

it('channels() WhatsApp create goes to its method and path', function () {
    [$captured, $sent] = capturedSentHeaders(['waba_id' => 'waba-1']);

    $sent->channels()->addWhatsapp(['waba_id' => 'waba-1']);

    expect([$captured->method, parse_url((string) $captured->uri, PHP_URL_PATH)])->toBe(['POST', '/v3/channels/whatsapp']);
});

it('channels()->profile()->addWhatsapp() scopes the request to a child profile', function () {
    [$captured, $sent] = capturedSentHeaders(['waba_id' => 'waba-1']);

    $sent->channels()->profile('prof-1')->addWhatsapp(['waba_id' => 'waba-1']);

    expect($captured->headers['x-profile-id'] ?? [])->toBe(['prof-1']);
});

it('channels()->addWhatsapp() leaves sandbox out of the body when it is off', function () {
    [$captured, $sent] = capturedSentHeaders(['waba_id' => 'waba-1']);

    $sent->channels()->addWhatsapp(['waba_id' => 'waba-1', 'sandbox' => false]);

    expect(array_key_exists('sandbox', json_decode((string) $captured->body, true)))->toBeFalse();
});

it('channels()->addWhatsapp() refuses a misspelled key', function () {
    sentApi()->channels()->addWhatsapp(['wabaId' => 'waba_1', 'waba_id' => 'waba_1']);
})->throws(InvalidArgumentException::class, 'Unknown key(s) for addWhatsapp(): wabaId.');

it('channels()->addWhatsapp() refuses an empty waba id', function () {
    sentApi()->channels()->addWhatsapp(['waba_id' => '']);
})->throws(InvalidArgumentException::class, 'Missing required field for addWhatsapp(): waba_id.');
it('channels()->addRcs() adds an RCS agent', function () {
    $result = sentApi([
        'id' => 'rcs-1',
        'status' => 'PENDING',
        'phone_number' => '+12125550123',
        'display_name' => 'Acme',
        'description' => 'Home services booking agent',
        'agent_use_case' => 'NOTIFICATIONS',
        'brand_name' => 'Acme',
        'privacy_policy_url' => 'https://example.com/privacy',
        'terms_and_conditions_url' => 'https://example.com/terms',
        'website_url' => 'https://example.com',
        'brand_color' => '#838FB6',
        'brand_phone_number' => '+12125550123',
        'customer_support_phone_number' => '+12125550124',
        'brand_email' => 'hello@example.com',
        'customer_support_email' => 'support@example.com',
        'contact_name_and_title' => 'Jane Smith, Head of Marketing',
        'company_ein' => '12-3456789',
        'entity_type' => 'LLC',
        'official_address' => ['street' => '1 Example St', 'city' => 'New York', 'state' => 'NY', 'postal_code' => '10001', 'country' => 'US'],
        'brief_company_description' => 'Home services booking platform',
        'opt_in_process_description' => 'Users opt in via the website sign-up form',
        'start_message' => 'Welcome!',
        'help_message' => 'For assistance call +12125550123',
        'stop_message' => 'You have been unsubscribed.',
        'sample_messages' => ['Hi there'],
        'created_at' => '2026-09-11T00:00:00+00:00',
    ])
        ->channels()
        ->addRcs(fullRcsBody(['brand_name' => 'Acme']));

    $agent = $result->data;

    expect($agent->id)->toBe('rcs-1')
        ->and($agent->status)->toBe('PENDING')
        ->and($agent->phoneNumber)->toBe('+12125550123')
        ->and($agent->displayName)->toBe('Acme')
        ->and($agent->description)->toBe('Home services booking agent')
        ->and($agent->agentUseCase)->toBe('NOTIFICATIONS')
        ->and($agent->brandName)->toBe('Acme')
        ->and($agent->privacyPolicyURL)->toBe('https://example.com/privacy')
        ->and($agent->termsAndConditionsURL)->toBe('https://example.com/terms')
        ->and($agent->websiteURL)->toBe('https://example.com')
        ->and($agent->brandColor)->toBe('#838FB6')
        ->and($agent->brandPhoneNumber)->toBe('+12125550123')
        ->and($agent->customerSupportPhoneNumber)->toBe('+12125550124')
        ->and($agent->brandEmail)->toBe('hello@example.com')
        ->and($agent->customerSupportEmail)->toBe('support@example.com')
        ->and($agent->contactNameAndTitle)->toBe('Jane Smith, Head of Marketing')
        ->and($agent->companyEin)->toBe('12-3456789')
        ->and($agent->entityType)->toBe('LLC')
        ->and($agent->officialAddress->postalCode)->toBe('10001')
        ->and($agent->briefCompanyDescription)->toBe('Home services booking platform')
        ->and($agent->optInProcessDescription)->toBe('Users opt in via the website sign-up form')
        ->and($agent->startMessage)->toBe('Welcome!')
        ->and($agent->helpMessage)->toBe('For assistance call +12125550123')
        ->and($agent->stopMessage)->toBe('You have been unsubscribed.')
        ->and($agent->sampleMessages)->toBe(['Hi there']);
});

it('channels()->addRcs() throws when required fields are missing', function () {
    sentApi()->channels()->addRcs(['brand_name' => 'Acme']);
})->throws(InvalidArgumentException::class, 'Missing required field(s) for addRcs()');

it('channels()->rcs() builder adds an RCS agent', function () {
    $result = sentApi([
        'id' => 'rcs-1',
        'status' => 'PENDING',
        'phone_number' => '+12125550123',
        'display_name' => 'Acme',
        'description' => 'Home services booking agent',
        'agent_use_case' => 'NOTIFICATIONS',
        'brand_name' => 'Acme',
        'privacy_policy_url' => 'https://example.com/privacy',
        'terms_and_conditions_url' => 'https://example.com/terms',
        'website_url' => 'https://example.com',
        'brand_color' => '#838FB6',
        'brand_phone_number' => '+12125550123',
        'customer_support_phone_number' => '+12125550124',
        'brand_email' => 'hello@example.com',
        'customer_support_email' => 'support@example.com',
        'contact_name_and_title' => 'Jane Smith, Head of Marketing',
        'company_ein' => '12-3456789',
        'entity_type' => 'LLC',
        'official_address' => ['street' => '1 Example St', 'city' => 'New York', 'state' => 'NY', 'postal_code' => '10001', 'country' => 'US'],
        'brief_company_description' => 'Home services booking platform',
        'opt_in_process_description' => 'Users opt in via the website sign-up form',
        'start_message' => 'Welcome!',
        'help_message' => 'For assistance call +12125550123',
        'stop_message' => 'You have been unsubscribed.',
        'sample_messages' => ['Hi there'],
        'created_at' => '2026-09-11T00:00:00+00:00',
    ])
        ->channels()
        ->rcs()
        ->displayName('Acme')
        ->description('Home services booking agent')
        ->agentUseCase('NOTIFICATIONS')
        ->brandName('Acme')
        ->privacyPolicyUrl('https://example.com/privacy')
        ->termsAndConditionsUrl('https://example.com/terms')
        ->websiteUrl('https://example.com')
        ->brandColor('#838FB6')
        ->logoUrl('https://example.com/logo.png')
        ->bannerUrl('https://example.com/banner.png')
        ->brandPhoneNumber('+12125550123')
        ->customerSupportPhoneNumber('+12125550124')
        ->brandEmail('hello@example.com')
        ->customerSupportEmail('support@example.com')
        ->contactNameAndTitle('Jane Smith, Head of Marketing')
        ->companyEin('12-3456789')
        ->entityType('LLC')
        ->officialAddress(['street' => '1 Example St', 'city' => 'New York', 'state' => 'NY', 'postal_code' => '10001', 'country' => 'US'])
        ->briefCompanyDescription('Home services booking platform')
        ->optInProcessDescription('Users opt in via the website sign-up form')
        ->startMessage('Welcome!')
        ->helpMessage('For assistance call +12125550123')
        ->stopMessage('You have been unsubscribed.')
        ->sampleMessages(['Hi there'])
        ->save();

    expect($result->data->id)->toBe('rcs-1')
        ->and($result->data->status)->toBe('PENDING')
        ->and($result->data->displayName)->toBe('Acme')
        ->and($result->data->agentUseCase)->toBe('NOTIFICATIONS')
        ->and($result->data->officialAddress->postalCode)->toBe('10001')
        ->and($result->data->sampleMessages)->toBe(['Hi there']);
});

it('channels()->rcs() builder throws when required fields are missing', function () {
    sentApi()->channels()->rcs()->brandName('Acme')->save();
})->throws(InvalidArgumentException::class, 'Missing required field(s) for addRcs()');

it('channels()->rcs() builder accepts the optional fields', function () {
    $body = fullRcsBody();
    [$captured, $sent] = capturedSentHeaders($body);

    $sent->channels()->rcs()
        ->displayName($body['display_name'])
        ->description($body['description'])
        ->agentUseCase($body['agent_use_case'])
        ->brandName($body['brand_name'])
        ->privacyPolicyUrl($body['privacy_policy_url'])
        ->termsAndConditionsUrl($body['terms_and_conditions_url'])
        ->websiteUrl($body['website_url'])
        ->brandColor($body['brand_color'])
        ->logoUrl($body['logo_url'])
        ->bannerUrl($body['banner_url'])
        ->brandPhoneNumber($body['brand_phone_number'])
        ->customerSupportPhoneNumber($body['customer_support_phone_number'])
        ->brandEmail($body['brand_email'])
        ->customerSupportEmail($body['customer_support_email'])
        ->contactNameAndTitle($body['contact_name_and_title'])
        ->companyEin($body['company_ein'])
        ->entityType($body['entity_type'])
        ->officialAddress($body['official_address'])
        ->briefCompanyDescription($body['brief_company_description'])
        ->optInProcessDescription($body['opt_in_process_description'])
        ->startMessage($body['start_message'])
        ->helpMessage($body['help_message'])
        ->stopMessage($body['stop_message'])
        ->sampleMessages($body['sample_messages'])
        ->optInScreenshotUrl('https://example.com/screenshot.png')
        ->save();

    $body = json_decode((string) $captured->body, true);

    expect($body['opt_in_screenshot_url'])->toBe('https://example.com/screenshot.png');
});

it('channels()->addRcs() rejects an unknown agent use case', function () {
    sentApi()->channels()->addRcs(fullRcsBody(['agent_use_case' => 'NOPE']));
})->throws(InvalidArgumentException::class, 'agent_use_case must be one of');

it('channels()->addRcs() sends every field under its wire name', function () {
    [$captured, $sent] = capturedSentHeaders(['id' => 'rcs-1']);

    $sent->channels()->addRcs(fullRcsBody(['opt_in_screenshot_url' => 'https://example.com/s.png', 'sandbox' => true]), 'idem-1');

    $body = json_decode((string) $captured->body, true);

    expect($captured->uri)->toContain('/v3/channels/rcs')
        ->and($body['display_name'])->toBe('Acme')
        ->and($body['agent_use_case'])->toBe('NOTIFICATIONS')
        ->and($body['privacy_policy_url'])->toBe('https://example.com/privacy')
        ->and($body['terms_and_conditions_url'])->toBe('https://example.com/terms')
        ->and($body['logo_url'])->toBe('https://example.com/logo.png')
        ->and($body['banner_url'])->toBe('https://example.com/banner.png')
        ->and($body['customer_support_phone_number'])->toBe('+12125550124')
        ->and($body['official_address'])->toBe(['city' => 'New York', 'country' => 'US', 'postal_code' => '10001', 'state' => 'NY', 'street' => '1 Example St'])
        ->and($body['sample_messages'])->toBe(['Your order has shipped.'])
        ->and($body['opt_in_screenshot_url'])->toBe('https://example.com/s.png')
        ->and($body['sandbox'])->toBeTrue()
        ->and($captured->headers['Idempotency-Key'] ?? [])->toBe(['idem-1']);
});

it('channels()->addRcs() accepts a lower-case agent use case and sends it upper-case', function () {
    [$captured, $sent] = capturedSentHeaders(['id' => 'rcs-1']);

    $sent->channels()->addRcs(fullRcsBody(['agent_use_case' => 'notifications']));

    expect(json_decode((string) $captured->body, true)['agent_use_case'])->toBe('NOTIFICATIONS');
});

it('channels()->addRcs() sends only the address keys it was given', function () {
    [$captured, $sent] = capturedSentHeaders(['id' => 'rcs-1']);

    $sent->channels()->addRcs(fullRcsBody(['official_address' => ['city' => 'Sydney', 'country' => 'AU']]));

    expect(json_decode((string) $captured->body, true)['official_address'])->toBe(['city' => 'Sydney', 'country' => 'AU']);
});

it('channels()->profile()->addRcs() scopes the request to a child profile', function () {
    [$captured, $sent] = capturedSentHeaders(['id' => 'rcs-1']);

    $sent->channels()->profile('prof-1')->addRcs(fullRcsBody());

    expect($captured->headers['x-profile-id'] ?? [])->toBe(['prof-1']);
});

it('channels()->addRcs() refuses a misspelled key', function () {
    sentApi()->channels()->addRcs(fullRcsBody() + ['brandColour' => '#000000']);
})->throws(InvalidArgumentException::class, 'Unknown key(s) for addRcs(): brandColour.');

it('channels()->addRcs() accepts a camelCase postalCode in the address', function () {
    [$captured, $sent] = capturedSentHeaders(['status' => 'PENDING']);
    $payload = fullRcsBody();
    $payload['official_address'] = ['street' => '1 Main', 'postalCode' => '10001'];

    $sent->channels()->addRcs($payload);

    expect($captured->body)->toContain('"postal_code":"10001"');
});

it('channels()->addRcs() refuses an agent use case that is not a string', function () {
    sentApi()->channels()->addRcs(fullRcsBody(['agent_use_case' => ['NOTIFICATIONS']]));
})->throws(InvalidArgumentException::class, 'agent_use_case must be one of');

it('channels()->addRcs() sends the whole form under its wire names', function () {
    [$captured, $sent] = capturedSentHeaders(['id' => 'rcs-1']);
    $form = fullRcsBody(['opt_in_screenshot_url' => 'https://example.com/s.png', 'sandbox' => true]);

    $sent->channels()->addRcs($form);

    $expected = $form;
    $expected['official_address'] = ['street' => '1 Example St', 'city' => 'New York', 'state' => 'NY', 'postal_code' => '10001', 'country' => 'US'];

    expect(json_decode((string) $captured->body, true))->toEqual($expected);
});

it('channels()->addRcs() accepts the SDK enum for the agent use case', function () {
    [$captured, $sent] = capturedSentHeaders(['id' => 'rcs-1']);

    $sent->channels()->addRcs(fullRcsBody(['agent_use_case' => AgentUseCase::MARKETING]));

    expect(json_decode((string) $captured->body, true)['agent_use_case'])->toBe('MARKETING');
});

it('channels() refusals carry a complete message', function () {
    $message = function (callable $call): string {
        try {
            $call();
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }

        return 'no exception';
    };

    expect($message(fn () => sentApi()->channels()->addRcs(['sandbox' => true])))
        ->toStartWith('Missing required field(s) for addRcs(): display_name, description, agent_use_case,')
        ->toEndWith(', sample_messages.')
        ->and($message(fn () => sentApi()->channels()->addRcs(fullRcsBody(['agent_use_case' => 'nope']))))
        ->toBe('agent_use_case must be one of: VERIFICATION, NOTIFICATIONS, MARKETING, MULTI_USE.')
        ->and($message(fn () => sentApi()->channels()->addSmsMarket(['country' => 'US', 'number_type' => 'LOCAL', 'area_codes' => ['1'], 'doc' => FileParam::fromString('b', 'f.pdf')])))
        ->toBe('area_codes is not supported together with a document upload on addSmsMarket().')
        ->and($message(fn () => sentApi()->channels()->addSmsMarket(['country' => 'US', 'number_type' => 'nope'])))
        ->toBe('A valid number_type is required for addSmsMarket(). One of: '.implode(', ', array_column(NumberType::cases(), 'value')).'.')
        ->and($message(fn () => sentApi()->channels()->addWhatsapp(['waba_id' => 'w', 'typo' => 1])))
        ->toBe('Unknown key(s) for addWhatsapp(): typo. Allowed: waba_id, phone_number_id, sandbox.');
});

it('channels() RCS create goes to its method and path', function () {
    [$captured, $sent] = capturedSentHeaders(['id' => 'rcs-1']);

    $sent->channels()->addRcs(fullRcsBody());

    expect([$captured->method, parse_url((string) $captured->uri, PHP_URL_PATH)])->toBe(['POST', '/v3/channels/rcs']);
});

it('channels() refuses an empty country or market type before any request', function (callable $call, string $message) {
    $call(sentApi(['id' => 'x']));
})->with([
    'find, country' => [fn ($sent) => $sent->channels()->findSmsMarket('', 'TEN_DLC'), 'The country cannot be empty.'],
    'find, type' => [fn ($sent) => $sent->channels()->findSmsMarket('US', ' '), 'The market type cannot be empty.'],
    'update, country' => [fn ($sent) => $sent->channels()->updateSmsMarket('', 'TEN_DLC', ['sandbox' => true]), 'The country cannot be empty.'],
    'update, type' => [fn ($sent) => $sent->channels()->updateSmsMarket('US', '', ['sandbox' => true]), 'The market type cannot be empty.'],
    'update builder' => [fn ($sent) => $sent->channels()->updateSmsMarketBuilder('', 'TEN_DLC')->sandbox()->compliance(['brand' => ['inherit' => true]])->save(), 'The country cannot be empty.'],
])->throws(InvalidArgumentException::class);

it('channels()->updateSmsMarket() lets a validation error through with the reason for each field', function () {
    $transporter = new class implements ClientInterface
    {
        public function sendRequest(RequestInterface $r): ResponseInterface
        {
            return new Response(400, ['Content-Type' => 'application/json'], json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_001',
                    'message' => 'One or more values were rejected',
                    'details' => ['brand.business_name' => ["'business_name' must be at least 3 characters."]],
                ],
                'meta' => ['request_id' => 'test', 'timestamp' => '2025-01-01T00:00:00Z', 'version' => 'v3'],
            ]));
        }
    };

    $opts = new RequestOptions;
    $opts['transporter'] = $transporter;
    $opts['maxRetries'] = 0;

    $sent = new Sent(new Client(apiKey: 'test', requestOptions: $opts));

    expect(fn () => $sent->channels()->updateSmsMarket('US', 'TEN_DLC', ['compliance' => ['brand' => ['business_name' => 'AB']]]))
        ->toThrow(BadRequestException::class, "'business_name' must be at least 3 characters.");
});
