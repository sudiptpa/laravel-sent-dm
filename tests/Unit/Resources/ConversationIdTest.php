<?php

declare(strict_types=1);

it('computes the conversation id of a customer and contact', function (string $customer, string $contact) {
    expect(sentApi()->conversations()->idFor($customer, $contact))->toBe('7d7e3acf-c358-57e5-8e34-8dc5a1366914');
})->with([
    'lower case' => ['41681f0a-15b4-45ab-afca-d9af35b4d3a1', '14b278db-6db8-448f-a5db-8d6ce46a3451'],
    'upper case' => ['41681F0A-15B4-45AB-AFCA-D9AF35B4D3A1', '14B278DB-6DB8-448F-A5DB-8D6CE46A3451'],
]);

it('refuses an id that is not a UUID', function (string $customer, string $contact, string $message) {
    expect(fn () => sentApi()->conversations()->idFor($customer, $contact))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'customer' => ['', '14b278db-6db8-448f-a5db-8d6ce46a3451', 'The customer id must be a UUID.'],
    'contact' => ['41681f0a-15b4-45ab-afca-d9af35b4d3a1', 'contact_123', 'The contact id must be a UUID.'],
]);
