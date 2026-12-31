# API reference

- [Pagination](#pagination)
- [Contacts](#contacts)
- [Templates](#templates)
- [Webhooks](#webhooks)
- [Profiles](#profiles)
- [Sender profiles](#sender-profiles)
- [Channels](#channels)
- [Compliance](#compliance)
- [Users](#users)
- [Messages](#messages)
- [Conversations](#conversations)
- [Calls](#calls)
- [Account](#account)
- [Artisan commands](#artisan-commands)

## Pagination

Every list call below (`contacts()->get()`, `templates()->get()`, `webhooks()->get()`,
`calls()->get()`, `voiceAgents()->get()`, `senderProfiles()->get()`, `conversations()->get()`/`messages()`) returns the
official SDK's own typed page object, unwrapped. Chain `page()`/`perPage()` before `get()` to
pick a page:

```php
$page = Sent::contacts()->page(1)->perPage(25)->get();
```

Pagination metadata lives under `$page->data->pagination`:

```php
$page->data->pagination->page;        // current page
$page->data->pagination->pageSize;    // page size
$page->data->pagination->totalCount;  // total items across every page
$page->data->pagination->totalPages;  // total page count
$page->data->pagination->hasMore;     // whether a next page exists
```

Walk every page with the SDK's own cursor instead of tracking page numbers by hand:

```php
$page = Sent::contacts()->perPage(50)->get();

while ($page !== null) {
    foreach ($page->getItems() as $contact) {
        // ...
    }

    $page = $page->hasNextPage() ? $page->getNextPage() : null;
}
```

Needs `sentdm/sent-dm-php` `0.45` or later, which this package's `^0.53` requirement covers. Earlier SDK
versions never hydrated `hasMore`, so `hasNextPage()` always returned `false` and reading any
of the fields above threw. Fixed upstream, not something this package worked around.

## Contacts

```php
// list: chainable query builder
Sent::contacts()->get();
// search matches the contact's national-format phone number exactly, including
// punctuation (e.g. "555-0142", not "5550142"). Contacts have no name field.
Sent::contacts()->search('555-0142')->channel('whatsapp')->page(2)->perPage(25)->get();

// read (cached)
Sent::contacts()->find('contact_id');

// create
Sent::contacts()->create()->phone('+61412345678')->save();
Sent::contacts()->create()->phone('+61412345678')->defaultChannel('sms')->save();

// update (invalidates cache)
Sent::contacts()->update('contact_id')->defaultChannel('whatsapp')->save();
Sent::contacts()->update('contact_id')->optOut(true)->save();

// delete (invalidates cache). Deprecated: Sent.dm prefers opting the contact out, which stops
// every send and keeps the record of who they were and that they asked. Delete discards the
// consent history with the contact.
Sent::contacts()->delete('contact_id');

// message summary (cached): count, first/last message timestamps, channels used
$summary = Sent::contacts()->messageSummary('contact_id');
$summary->data->messageCount;
$summary->data->channelsUsed;
```

## Templates

```php
// list (not cached)
Sent::templates()->get();
Sent::templates()->page(2)->perPage(25)->get();

// filter by category (MARKETING, UTILITY, AUTHENTICATION)
Sent::templates()->category('MARKETING')->get();

// filter by status (DRAFT, PENDING, APPROVED, REJECTED)
Sent::templates()->status('APPROVED')->get();

// read (cached)
$template = Sent::templates()->find('template_id')->data;
$template->status;          // DRAFT, PENDING, APPROVED, REJECTED
$template->channels;        // sms, whatsapp, rcs
$template->autoReplyAction; // OPT_IN, OPT_OUT, HELP, OTHER, or null

// read a past version (cached separately from the current read)
Sent::templates()->find('template_id', version: 2);

Sent::templates()->findByName('otp-verification');

// create
Sent::templates()->create()
    ->category('UTILITY')
    ->language('en_US')
    ->definition(['body' => [...]]) // body may define sms, whatsapp, multiChannel, or rcs copy
    ->save();

// create with an STL document instead of a per-channel definition, plus
// per-channel overrides keyed by channel name
Sent::templates()->create()
    ->category('UTILITY')
    ->definition(['stlVersion' => '1', 'body' => 'Hello {{name}}'])
    ->channelDefinitions(['sms' => ['stlVersion' => '1', 'body' => 'Hi {{name}}']])
    ->save();

// create with a name (optional, up to 255 characters; one is generated when left out)
Sent::templates()->create()
    ->name('order-shipped')
    ->definition(['body' => [...]])
    ->save();

// create on every current and future sender profile, when enabled on the account
Sent::templates()->create()
    ->definition(['body' => [...]])
    ->autoCreateForSenderProfiles()
    ->save();

// create and submit for review immediately
Sent::templates()->create()
    ->category('MARKETING')
    ->definition(['body' => [...]])
    ->submitForReview()
    ->save();

// update (invalidates cache)
Sent::templates()->update('template_id')
    ->name('new-name')
    ->category('UTILITY')
    ->save();

// delete
Sent::templates()->delete('template_id');
```

From the command line:

```bash
php artisan sent:templates
php artisan sent:templates --page=2 --per-page=25
```

## Webhooks

Managing webhooks endpoints from code, beyond receiving events, is covered in
[webhooks.md](webhooks.md#managing-webhooks-from-code).

## Profiles

`Profiles` is deprecated. Sent.dm replaced it with [Sender profiles](#sender-profiles), which is
the resource to use for new code. It still works.

```php
// list (cached)
Sent::profiles()->get();

// read
Sent::profiles()->find('profile_id');

// create
Sent::profiles()->create()
    ->name('Sales Team')                   // required
    ->shortName('SALES')                   // 3-11 chars
    ->description('Outbound sales')
    ->billingModel('organization')         // 'organization' | 'profile' | 'profile_and_organization'
    ->inheritTcrBrand(true)
    ->inheritTcrCampaign(true)
    ->icon('https://example.com/logo.png')
    ->billingContact([...])                // required when billingModel is 'profile'
    ->brand([...])                         // brand + KYC data
    ->paymentDetails([...])                // card details forwarded to payment processor
    ->whatsappBusinessAccount([...])       // direct WABA credentials from Meta
    ->save();

// update: all fields optional; also exposes sending number overrides
Sent::profiles()->update('profile_id')
    ->name('Support Team')
    ->allowNumberChangeDuringOnboarding(true)
    ->sendingPhoneNumber('+61412345678')
    ->whatsappPhoneNumber('+61412345678')
    ->save();

// complete profile onboarding (runs in background, calls your webhook when done)
Sent::profiles()->complete('profile_id', 'https://yourapp.com/hooks/profile-complete');

// delete
Sent::profiles()->delete('profile_id');
```

`complete()` returns the SDK's `APIResponseOfProfileCompletionResult`.

### Campaigns sub-resource

Manage TCR campaigns scoped to a profile:

```php
$campaigns = Sent::profiles()->campaigns('profile_id');

// list
$campaigns->get();

// create
$campaigns->create([
    'name'        => 'OTP Verification',
    'description' => 'One-time passcode delivery',
    'type'        => 'STANDARD',
    'useCases'    => [
        ['messagingUseCaseUs' => 'TWO_FA', 'sampleMessages' => ['Your code is 123456.']],
    ],
]);

// update
$campaigns->update('campaign_id', [
    'name'        => 'OTP v2',
    'description' => 'Updated OTP campaign',
    'type'        => 'STANDARD',
    'useCases'    => [
        ['messagingUseCaseUs' => 'TWO_FA', 'sampleMessages' => ['Your verification code is 123456.']],
    ],
]);

// delete
$campaigns->delete('campaign_id');
```

## Sender profiles

`SenderProfiles` is the replacement for `Profiles`. Results are the SDK's own models: a
single profile is at `$result->data`, and a list is a page you read with `getItems()`. The
profile's `apiKey` is returned once, by `save()` on create. Reads such as `find()` and
`get()` leave it out, so store it when you create the profile.

```php
// list (not cached), a page of the SDK's models
$page = Sent::senderProfiles()->page(2)->perPage(25)->get();
foreach ($page->getItems() as $profile) {
    $profile->name;
}

// read (cached), the profile is under ->data
$profile = Sent::senderProfiles()->find('profile_id');
$profile->data->name;
$profile->data->createdAt; // DateTimeInterface

// create
$created = Sent::senderProfiles()->create()
    ->name('Sales Team')
    ->shortName('SALES')
    ->description('Outbound sales')
    ->notifications('SENDER_PROFILE')
    ->billing(['inherit' => true])
    ->channels(['sms' => ['country' => 'US', 'number_type' => 'TEN_DLC']])
    ->agentTemplate('template_id') // optional, needs agents enabled
    ->compliance(['brand' => ['inherit' => true], 'campaign' => ['inherit' => true]])
    ->attach('business_registration', FileParam::fromResource(fopen('/path/to/doc.pdf', 'r'), 'doc.pdf', 'application/pdf'))
    ->save();

$created->data->id;
$created->data->apiKey; // shown once

// update (invalidates cache); billing()/channels()/compliance() aren't accepted here
Sent::senderProfiles()->update('profile_id')
    ->name('Sales Team (APAC)')
    ->notifications('ORGANIZATION')
    ->save();

// delete
Sent::senderProfiles()->delete('profile_id');
```

`compliance()` either runs on your organization's identity (`'inherit' => true`) or carries the
profile's own `brand` and `campaign`. An own brand needs every field the market asks for, including
`website`, and each value has to meet its limits, for example a `business_name` of at least 3
characters. `Sent::compliance()->requirements('US', 'TEN_DLC')` lists the fields and limits. When a value
is refused, the SDK throws a `SentDm\Core\Exceptions\BadRequestException` whose message includes the
reason for each field, for example `'business_name' must be at least 3 characters.`

## Channels

Each SMS, WhatsApp and RCS method is also available as a fluent builder, shown
alongside it below; both call the same endpoint. Results are the SDK's own
models, read from `->data`. Array arguments use the API's field names
(`number_type`, `waba_id`). Nested values such as `compliance` and `numbers`
accept the API's snake_case names or the SDK's camelCase names. `number_type`
and `agent_use_case` are not case sensitive, and accept the SDK enum too. A
top-level key the call does not send, such as `numberType` or `numbers` on an
SMS update, throws `InvalidArgumentException` and names the allowed keys.

Uploading a document with `attach()` cannot be sent in typed form, so the
package sends it directly. An update that clears a value
(`['compliance' => ['brand' => null]]`) is sent directly too, because the SDK
drops nulls and the API reads a missing key as "leave it" and `null` as "clear
it".

```php
// current state of every channel
$state = Sent::channels()->get();
$state->data->customerID;
$state->data->sms[0]->status;
$state->data->whatsapp->status ?? null; // unset when there is no WhatsApp channel
$state->data->whatsapp->reason ?? null; // unset when the API has no reason

// SMS markets
$markets = Sent::channels()->smsMarkets(); // the list is in ->data
$market = Sent::channels()->findSmsMarket('US', 'TEN_DLC');
$market->data->status;
$market->data->compliance->brand ?? null;
$created = Sent::channels()->addSmsMarket(['country' => 'US', 'number_type' => 'TEN_DLC']);
$created->data->status;
Sent::channels()->updateSmsMarket('US', 'TEN_DLC', ['compliance' => ['brand' => ['legal_name' => 'Acme Inc']]]);

// same two calls, as builders
Sent::channels()->smsMarket()->country('US')->numberType('TEN_DLC')->save();
Sent::channels()->smsMarket()
    ->country('US')
    ->numberType('LOCAL')
    ->numbers([['area_code' => '212', 'quantity' => 2]])
    ->save();
Sent::channels()->updateSmsMarketBuilder('US', 'TEN_DLC')
    ->compliance(['brand' => ['legal_name' => 'Acme Inc']])
    ->save();

// US 10DLC campaigns. Add and update calls take `sandbox`; the reads change nothing.
$market = Sent::channels()->tenDlcCompliance(); // the US 10DLC market, same as findSmsMarket('US', 'TEN_DLC')
$market->data->compliance->campaigns ?? []; // each campaign has an `id`
Sent::channels()->tenDlcCampaigns(); // every campaign of the market
Sent::channels()->smsMarketNumbers('US', 'TEN_DLC', 'campaign_id'); // numbers of one campaign, leave the id out for all
// Adding a campaign needs all twelve fields: description, help_keywords, help_message, message_flow,
// opt_in_keywords, opt_in_message, opt_out_keywords, opt_out_message, privacy_policy_link,
// terms_and_conditions_link, use_cases and volume. Updating takes any of them.
Sent::channels()->tenDlcCampaign()
    ->description('Order updates')
    ->helpKeywords('HELP')
    ->helpMessage('Reply STOP to opt out.')
    ->messageFlow('Customers tick an unchecked box at checkout. Consent is not a condition of purchase.')
    ->optInKeywords('START')
    ->optInMessage('You are subscribed to order updates.')
    ->optOutKeywords('STOP')
    ->optOutMessage('You are unsubscribed.')
    ->privacyPolicyLink('https://acme.com/privacy')
    ->termsAndConditionsLink('https://acme.com/terms')
    ->useCases([['useCase' => 'ACCOUNT_NOTIFICATION', 'sampleMessages' => ['Your order has shipped']]])
    ->volume('1000')
    ->save();
Sent::channels()->updateTenDlcCampaignBuilder('campaign_id')->volume('5000')->save();
Sent::channels()->addTenDlcNumbers('campaign_id', [['areaCode' => '415', 'quantity' => 2]]);
Sent::channels()->replaceTenDlcNumbers('campaign_id', [['areaCode' => '415', 'quantity' => 3]]);

// Local number markets. Replacing never releases a number you already hold, so the list has to cover it.
Sent::channels()->addLocalNumbers('US', [['areaCode' => '415']]);
Sent::channels()->replaceLocalNumbers('US', [['areaCode' => '415', 'quantity' => 2]]);
// Pass your own idempotency key as the last argument so a retry cannot file a second campaign or buy more numbers.
// Each add or replace request can ask for at most 49 numbers in total.

// WhatsApp: connect one of your organization's shared WhatsApp accounts to a sender profile
$channel = Sent::channels()->profile('sender_profile_id')->addWhatsapp(['waba_id' => 'waba_123', 'phone_number_id' => 'phone_123']);
$channel->data->status;
Sent::channels()->profile('sender_profile_id')->whatsapp()->wabaId('waba_123')->phoneNumberId('phone_123')->save();

// RCS: every field below is required except opt_in_screenshot_url
$agent = Sent::channels()->addRcs([
    'display_name' => 'Acme',
    'description' => 'Order updates',
    'agent_use_case' => 'NOTIFICATIONS',
    'brand_name' => 'Acme Inc',
    'privacy_policy_url' => 'https://acme.com/privacy',
    'terms_and_conditions_url' => 'https://acme.com/terms',
    'website_url' => 'https://acme.com',
    'brand_color' => '#000000',
    'logo_url' => 'https://acme.com/logo.png',
    'banner_url' => 'https://acme.com/banner.png',
    'brand_phone_number' => '+61412345678',
    'customer_support_phone_number' => '+61412345678',
    'brand_email' => 'support@acme.com',
    'customer_support_email' => 'support@acme.com',
    'contact_name_and_title' => 'Jane Doe, Ops',
    'company_ein' => '12-3456789',
    'entity_type' => 'CORPORATION',
    'official_address' => ['street' => '1 Main St', 'city' => 'Sydney', 'country' => 'AU'],
    'brief_company_description' => 'E-commerce retailer',
    'opt_in_process_description' => 'Customers opt in at checkout',
    'start_message' => 'Welcome! Reply STOP to opt out.',
    'help_message' => 'Reply HELP for support.',
    'stop_message' => 'You have been unsubscribed.',
    'sample_messages' => ['Your order has shipped.'],
]);
$agent->data->status;

// same call, as a builder
Sent::channels()->rcs()
    ->displayName('Acme')
    ->description('Order updates')
    ->agentUseCase('NOTIFICATIONS')
    ->brandName('Acme Inc')
    ->privacyPolicyUrl('https://acme.com/privacy')
    ->termsAndConditionsUrl('https://acme.com/terms')
    ->websiteUrl('https://acme.com')
    ->brandColor('#000000')
    ->logoUrl('https://acme.com/logo.png')
    ->bannerUrl('https://acme.com/banner.png')
    ->brandPhoneNumber('+61412345678')
    ->customerSupportPhoneNumber('+61412345678')
    ->brandEmail('support@acme.com')
    ->customerSupportEmail('support@acme.com')
    ->contactNameAndTitle('Jane Doe, Ops')
    ->companyEin('12-3456789')
    ->entityType('CORPORATION')
    ->officialAddress(['street' => '1 Main St', 'city' => 'Sydney', 'country' => 'AU'])
    ->briefCompanyDescription('E-commerce retailer')
    ->optInProcessDescription('Customers opt in at checkout')
    ->startMessage('Welcome! Reply STOP to opt out.')
    ->helpMessage('Reply HELP for support.')
    ->stopMessage('You have been unsubscribed.')
    ->sampleMessages(['Your order has shipped.'])
    ->save();

// Voice uses the SDK's typed service
$voice = Sent::channels()->voice();

$created = $voice->create('https://example.com/voice', number: '+12125550100');
$created->data->callbackSecret; // shown once, on create

$voice->retrieve('+12125550100');
$voice->update('+12125550100', status: 'ACTIVE', callbackUrl: 'https://example.com/voice');
$voice->update('+12125550100', agentId: 'agent_123');
$voice->update('+12125550100', unbindAgent: true); // route incoming calls to callbackUrl again
$voice->list();

$token = $voice->createToken('agent-123', number: '+12125550100', ttl: 600);
$token->data->token;

$rotated = $voice->rotateSecret('+12125550100');
$rotated->data->callbackSecret; // shown once, on rotate

$test = $voice->test('+12125550100');
$test->data->outcome; // ok, timeout, connection_failed, http_error, invalid_answer

// Voice agents and supported text-session voices
Sent::voiceCatalogue()->get();

$agent = Sent::voiceAgents()->create()
    ->name('Reception')
    ->sessionType('text')
    ->speech(['voice' => 'alloy', 'language' => 'en-US'])
    ->tools(['transfer'])
    ->transferTargets([['kind' => 'number', 'value' => '+12125550100']])
    ->save();

Sent::voiceAgents()->get();
Sent::voiceAgents()->find($agent->data->id);
Sent::voiceAgents()->update($agent->data->id)->greeting('Hello')->save();
Sent::voiceAgents()->rotateSecret($agent->data->id);
Sent::voiceAgents()->delete($agent->data->id);
```

A WhatsApp account belongs to a sender profile, not to the organization, so
`addWhatsapp()` and the `whatsapp()` builder need `profile()`. The API refuses the call
without it. `phone_number_id` is optional: without it the channel reads `ACTION_NEEDED`
(reason code `CHANNEL_007`) and the profile's WhatsApp messages fail until you call again
with a number.

`smsMarket()`/`whatsapp()`/`rcs()` all accept `sandbox()` and `idempotencyKey()`,
the same as every other builder in this package. `attach()` on `smsMarket()`
uploads a compliance document the same way `SenderProfileBuilder::attach()` does,
and is create-only, matching `addSmsMarket()`'s own multipart support. A document
cannot be combined with `compliance()`, `areaCodes()` or `numbers()`: the first is
refused by the API, and the other two are refused here because the multipart form for
them has not been confirmed against the API.
`numbers()` requests local numbers and cannot be combined with `areaCodes()`.

`updateSmsMarketBuilder()` only accepts `compliance()`, `sandbox()`, and
`idempotencyKey()`. The market is named by the country and type you pass in, so
`country()` and `numberType()` have nothing to change, and the API refuses
`senderValue` and `areaCodes` on an update. The API also documents `numbers` and
document uploads on this call, but the SDK has no way to send them yet, so those
setters throw instead of silently doing nothing.

`voice()` accepts normal E.164 numbers such as `+12125550100`. The SDK encodes
the `+` in path segments before sending the request.

Voice agents may be scoped to an organization profile with `profile()`. Agent
settings use the SDK's camel-case request keys, for example `maxCallSeconds` and
`retentionDays`.

`voice()->update()` takes `unbindAgent: true` to detach a bound agent, not
`agentId: null`: the SDK's generated `update()` drops null body fields before
sending the request, so an explicit `agent_id: null` (the API's documented way
to unbind) never reaches the wire through it. `unbindAgent: true` builds that
one request by hand instead. Confirmed live, see `sdk-issues.md`.

## Compliance

Use these methods to read compliance requirements before building a
`compliance` array for `SenderProfileBuilder::compliance()` or
`Channels::addSmsMarket()`.

```php
$result = Sent::compliance()->requirements('US', 'TEN_DLC');
$result = Sent::compliance()->requirements('US', 'TEN_DLC', channel: 'sms');

$result->data->required;            // bool
$result->data->senderIDPattern ?? null; // unset when the market has no pattern
$result->data->requirements[0]->key;   // for example 'brand'
$result->data->requirements[0]->label;
$result->data->setup[0]->path;      // the call that satisfies the step
```

The result is the SDK's model. A field the API leaves out is unset, so read optional
ones with `??`, for example `$step->attachments ?? []`.

`whatsapp` and `rcs` return a 501 until Sent.dm publishes requirements for them.

## Users

```php
// list
Sent::users()->get();

// read
Sent::users()->find('user_id');

// invite (role: admin, billing, or developer)
Sent::users()->invite()
    ->email('alice@example.com')
    ->name('Alice')
    ->role('developer')
    ->save();

// update role (admin, billing, developer)
Sent::users()->updateRole('user_id', 'admin');

// remove
Sent::users()->remove('user_id');
```

## Messages

Check the status of a sent message or retrieve its activity log by message ID:

```php
// get current delivery status
$status = Sent::messages()->retrieve('msg_abc123');
$status->data->status; // 'QUEUED', 'SENT', 'DELIVERED', 'FAILED', etc.

// get activity log (all events for the message)
$activities = Sent::messages()->activities('msg_abc123');
$activities->data->activities[0]->status;      // 'QUEUED', 'SCHEDULED', 'CANCELLED', 'FILTERED', 'BLOCKED', etc.
$activities->data->activities[0]->scheduledAt; // set only on a SCHEDULED activity

// resend a message by ID
$resent = Sent::messages()->resend('msg_abc123', sandbox: true);

// cancel a scheduled message
$cancelled = Sent::messages()->cancel('msg_abc123');
$cancelled->data->status;      // 'CANCELLED'
$cancelled->data->scheduledAt; // DateTimeInterface
```

Only a scheduled message can be cancelled. A message that has already been released for
sending is refused with a conflict error, so cancel with time to spare. Cancelling the same
message again returns the same response, and a cancelled message cannot be resent. A
cancellation fires the `message.cancelled` webhook once, which the package dispatches as
`MessageCancelled`.

`resend()` returns the same response shape as a new send. A resend is a new message: its id is in `$resent->data->recipients[0]->messageID`, with its own status, attempts and charge, and the message you resent is left as it was. In live mode it is billed, so use `sandbox: true` when testing it.

`activities()` returns the official SDK response, which includes `scheduledAt`, `reasonCode`, and `reason`.
Activity price fields are message totals repeated on each activity. The API returns the newest
entry for each status, including `SCHEDULED`, `CANCELLED`, `FILTERED`, and `BLOCKED`.

Message IDs are returned in the `MessageSent` event and stored in `sent_logs.message_id` when logging is enabled.

## Conversations

Browse conversation threads (grouped by contact/channel) and the messages within one. Read-only, not cached, same as any other paginated list resource:

```php
// list conversations
Sent::conversations()->get();
Sent::conversations()->page(2)->perPage(25)->get();

// list messages within a conversation
Sent::conversations()->messages('conversation_id');
Sent::conversations()->page(2)->perPage(25)->messages('conversation_id');

// The API does not return conversation ids. Build one from any message's customer and contact id.
$message = Sent::messages()->retrieve('message_id')->data;
$id = Sent::conversations()->idFor($message->customerID, $message->contactID);
```

## Calls

Browse voice calls, retrieve one call, control recordings, end active calls,
and manage conference participants:

```php
// list calls
Sent::calls()->get();
Sent::calls()
    ->direction('outbound')
    ->number('+12125550100')
    ->status('completed')
    ->mode('agent')
    ->agentId('agent_123')
    ->page(2)
    ->perPage(25)
    ->get();

// retrieve
Sent::calls()->retrieve('call_123');

// active-call controls
Sent::calls()->hangup('call_123', sandbox: true);
Sent::calls()->record('call_123', 'start');
Sent::calls()->record('call_123', 'stop');

// recordings
Sent::calls()->listRecordings('call_123');

// participants
$participants = Sent::calls()->participants('call_123');
$participants->list();
$participants->add(['kind' => 'number', 'value' => '+12125550101']);
$participants->update('call_participant_123', muted: true);
$participants->remove('call_participant_123');
$participants->removeAll();
```

## Account

```php
$account = Sent::account();

$account->data->type;    // 'organization', 'user', or 'profile'
$account->data->name;
$account->data->email;
$account->data->channels->sms->configured;       // bool
$account->data->channels->whatsapp->configured;  // bool
```

Check account health and local package configuration from the command line:

```bash
php artisan sent:health
php artisan sent:health --connection=acme
```

## Artisan commands

| Command | Description |
|---|---|
| `sent:install` | Publish `config/sent.php` |
| `sent:health` | Check API connectivity, account status, and local package configuration |
| `sent:test-send {number} --template=` | Send a test message |
| `sent:templates` | List templates in a table |
| `sent:lookup {number}` | Carrier lookup for a phone number |
| `sent:setup-webhook {url}` | Create a webhook endpoint on Sent.dm |
| `sent:webhook:test {id}` | Send a test event to a webhook endpoint |
| `sent:webhook:rotate-secret {id}` | Rotate a webhook signing secret and save it locally |
| `sent:stats [--table=]` | Show aggregate message counts from the local log table, `sent_logs` by default (not from the Sent.dm API; requires logging migration) |

All commands accept `--connection=` to target a named connection.

```bash
# test a send in sandbox mode
php artisan sent:test-send +61412345678 --template=otp --sandbox

# check a named tenant connection
php artisan sent:health --connection=acme

# create a webhook for specific events
php artisan sent:setup-webhook https://yourapp.com/sent/webhook \
    --events=message \
    --events=templates

# show local message stats (requires logging migration)
php artisan sent:stats
php artisan sent:stats --table=custom_logs_table
```
