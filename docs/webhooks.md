# Webhooks

Sent.dm POSTs events to your app when messages are delivered, read, or fail. The webhook route is opt-in.

## Enable the webhook route

```env
SENT_WEBHOOK_ENABLED=true
SENT_WEBHOOK_SECRET=whsec_...
SENT_WEBHOOK_PATH=sent/webhook
```

## Register the endpoint with Sent.dm

```bash
php artisan sent:setup-webhook https://yourapp.com/sent/webhook
```

This creates the endpoint and saves the signing secret in
`storage/app/private/sent-webhook.env` with owner-only permissions. Load that value
into your application's environment or secret manager, then remove the temporary
file. The command never prints the secret and refuses to overwrite an existing file.
Use `--secret-file=/private/path/sent-webhook.env` to choose another local path.

Subscribe to top-level event categories:

```bash
php artisan sent:setup-webhook https://yourapp.com/sent/webhook \
    --events=message \
    --events=templates
```

## Operate the endpoint from Artisan

Send a test event without writing app code:

```bash
php artisan sent:webhook:test webhook_id --event=message.delivered
```

Rotate the signing secret and save the new value to a private local file:

```bash
php artisan sent:webhook:rotate-secret webhook_id \
    --secret-file=/private/path/sent-webhook.env
```

The rotate command never prints the secret and refuses to overwrite an existing
file. Load the new value into your environment before accepting new webhook
traffic.

## Listen to webhook events

Register listeners in `AppServiceProvider` or `EventServiceProvider`:

```php
use Sujip\SentDm\Events\MessageDelivered;
use Sujip\SentDm\Events\MessageFailed;
use Sujip\SentDm\Events\MessageReceived;
use Sujip\SentDm\Events\MessageRead;
use Sujip\SentDm\Events\MessageSent;

// app/Providers/AppServiceProvider.php
Event::listen(MessageDelivered::class, function (MessageDelivered $event) {
    $messageId = $event->payload->messageId();
    $channel   = $event->payload->channel();
    $recipient = $event->payload->recipient();
});

Event::listen(MessageFailed::class, function (MessageFailed $event) {
    // log or alert
});

Event::listen(MessageReceived::class, function (MessageReceived $event) {
    // inbound message
    $from = $event->payload->sender();
    $text = $event->payload->text();
});
```

## All webhook events

| Event | Triggered when |
|---|---|
| `MessageQueued` | Sent.dm accepted the message |
| `MessageRouted` | Channel selected |
| `MessageSent` | Dispatched to the carrier |
| `MessageDelivered` | Confirmed delivered to the handset |
| `MessageRead` | Recipient opened it (WhatsApp) |
| `MessageFailed` | Delivery failed permanently |
| `MessageFiltered` | Send suppressed by a routing or consent rule, never reached a carrier |
| `MessageBlocked` | Send gated by an account condition, an unapproved template, or no open conversation |
| `MessageScheduled` | Send deferred to a later window (quiet hours or a scheduled send), not final yet |
| `MessageCancelled` | Scheduled send was cancelled before release |
| `MessageCharged` | A message was charged, once per charge |
| `MessageReceived` | Inbound message from a recipient |
| `AgentStatus` | A Sent agent went live, or was paused, stopped, archived or deleted |
| `AgentActivity` | Something a Sent agent did |
| `AgentDecision` | A decision an agent waits on changed state |
| `CallInitiated` | A call was created |
| `CallAnswered` | The call was picked up |
| `CallAgentConnected` | A voice agent joined an answered call (agent-mode calls only) |
| `CallCompleted` | The call ended normally, with its duration and price once billed |
| `CallFailed` | The call did not complete, with a reason when one was recorded |
| `CallRecordingReady` | A recording is available, sent once per recording |
| `ContactOptedIn` | A contact opted back in (for example by texting START) |
| `ContactOptedOut` | A contact opted out, including a network opting out on their behalf |
| `ContactHelpRequested` | A contact asked for help, no consent change |
| `ContactCustomKeyword` | A contact sent one of your own auto-reply keywords, no consent change |
| `TemplateApproved`, `TemplateRejected`, `TemplatePending` | Template review outcome |
| `TemplateDeleted`, `TemplateDisabled`, `TemplatePaused` | Template removed, disabled for policy, or paused for low quality |
| `TemplateCategoryUpdated`, `TemplateQualityUpdated` | Template category or quality rating changed |
| `ChannelSubmitted`, `ChannelChangesRequested`, `ChannelApproved`, `ChannelActivated`, `ChannelDeactivated`, `ChannelRejected`, `ChannelRemoved` | A channel market moved through provisioning and compliance |
| `LinkClicked`, `LinkDownloaded`, `LinkExpired`, `LinkRevoked` | Tracked link activity and lifecycle |

`MessageCharged` only fires when the webhook asks for `charged` by name. Subscribing to `message`
is not enough. List it in `eventFilters()` with every other message event you want:

```php
Sent::webhooks()->create()
    ->name('Production')
    ->url('https://example.com/sent/webhook')
    ->events(['message'])
    ->eventFilters(['message' => [
        'queued', 'routed', 'sent', 'delivered', 'read', 'failed',
        'filtered', 'blocked', 'scheduled', 'cancelled', 'received', 'charged',
    ]])
    ->save();
```

Every event carries a `WebhookPayload` with these accessors:

```php
$event->payload->messageId();          // Sent.dm message ID
$event->payload->status();             // message or template status string
$event->payload->channel();            // sms, whatsapp, rcs
$event->payload->recipient();          // E.164 recipient number
$event->payload->sender();             // E.164 sender number
$event->payload->media();              // inbound MMS attachments, links expire
$event->payload->referral();           // WhatsApp ad an inbound message came from
$event->payload->receivedAt();         // when an inbound message arrived
$event->payload->templateId();         // template used, if any
$event->payload->templateName();       // template name, if any
$event->payload->whatsappTemplateId(); // WhatsApp template ID on template events
$event->payload->accountId();          // Sent.dm account the event belongs to
$event->payload->requestId();          // webhook request ID, if present
$event->payload->body();               // rendered outbound body, if present
$event->payload->updatedAt();          // payload update timestamp, if present
$event->payload->agentId();            // RCS agent ID, or the Sent agent on agent.* events
$event->payload->parentMessageId();    // the first message, when this is another send of it
$event->payload->sentAgentId();        // message.* events: Sent agent behind the message
$event->payload->sentInstanceId();     // message.* events: that agent's conversation
$event->payload->agentEventId();       // agent.* events, along with agentName(), agentVersion(),
$event->payload->instanceId();         // sequence(), actor(), contactPhoneNumber() and agentData()
$event->payload->scheduledAt();        // scheduled release time, if present
$event->payload->scheduleReason();     // scheduled hold reason, if present
$event->payload->autoReplyAction();    // OPT_IN, OPT_OUT, HELP, OTHER, or null
$event->payload->reason();             // template or channel status reason, if present
$event->payload->text();               // inbound text (message.received only)
$event->payload->callId();             // call ID, call.* events only
$event->payload->number();             // number that owns the call (E.164), call.* events
$event->payload->mode();               // inapp or agent, call.* events
$event->payload->durationSeconds();    // call length, call.completed only
$event->payload->price();              // amount charged, message.charged and call.completed
$event->payload->currency();           // currency of price()
$event->payload->segments();           // message.charged: SMS segments charged for
$event->payload->chargeId();           // message.charged: one message can have several charges
$event->payload->recordingId();        // recording ID, call.recording_ready only
$event->payload->contactId();          // contact.* events: contact the event is about
$event->payload->optOut();             // contact.* events: opted out after this event, or null
$event->payload->source();             // contact.* events: what caused it
$event->payload->from();               // contact.* events: sending party
$event->payload->to();                 // contact.* events: receiving party
$event->payload->category();           // templates.* events: template category
$event->payload->language();           // templates.* events: template language
$event->payload->country();            // channel.* events: market country
$event->payload->numberType();         // channel.* events: market number type
$event->payload->senderValue();        // channel.* events: market sender value
$event->payload->reasonCode();         // channel.* events: machine-readable reason
$event->payload->compliance();         // channel.* events: compliance block as sent, or null
$event->payload->customerId();         // link.* events
$event->payload->senderProfileId();    // link.* events
$event->payload->recordId();           // link.* events
$event->payload->linkKind();           // link.* events
$event->payload->referenceKey();       // link.* events
$event->payload->occurredAt();         // link.* events
$event->payload->trafficClass();       // link.clicked and link.downloaded: human, bot or scanner traffic
$event->payload->requestMethod();      // link.clicked and link.downloaded
$event->payload->statusCode();         // link.clicked and link.downloaded
$event->payload->accessCountry();      // link.clicked and link.downloaded
$event->payload->device();             // link.clicked and link.downloaded
$event->payload->browser();            // link.clicked and link.downloaded
$event->payload->referrerHost();       // link.clicked and link.downloaded
$event->payload->bytesServed();        // link.clicked and link.downloaded
$event->payload->accessOutcome();      // link.clicked and link.downloaded
$event->payload->deliveryId;           // delivery ID header, stable across retries, or null
$event->payload->subType;              // raw event type string, e.g. message.delivered
$event->payload->timestamp;            // ISO 8601 timestamp
```

The inbound route dispatches a typed event for every webhook in the table above.
`Sent::webhooks()->listEvents()` returns the delivery history of an endpoint as the SDK's
`WebhookDelivery` items.

## How signature verification works

The `VerifySignature` middleware runs before your controller. Event webhooks are signed with the `webhook-signature`, `webhook-id` and `webhook-timestamp` headers, and voice call questions with `x-webhook-signature`, `x-webhook-id` and `x-webhook-timestamp`. It accepts both. It recomputes HMAC-SHA256 over `{webhook_id}.{timestamp}.{raw_body}`, accepts a matching signature during secret rotation, and rejects requests older than 5 minutes. Duplicate events are skipped, so retried deliveries are safe. Message events are keyed on the message ID and event type, call events on the call ID, event type and recording ID, and contact, template, channel and link events on the delivery ID header Sent keeps the same across retries. Set `SENT_WEBHOOK_DEDUP_TTL` to change the local duplicate window.

Unknown webhook event types are logged and dispatched as `UnknownWebhookEvent`, so your app can listen for new Sent.dm event families before this package adds first-class events for them.

## Managing webhooks from code

```php
// list
Sent::webhooks()->get();
Sent::webhooks()->page(2)->perPage(10)->get();

// read
Sent::webhooks()->find('webhook_id');

// create
// events() takes top-level categories ("message", "templates"), not granular event
// names. Subscribing to "message" delivers every message.* sub-event; the payload's
// own `event` field carries the specific one (e.g. "message.delivered") once it arrives.
// name() is required on both create and update: Sent.dm rejects the request without
// it even though the SDK types the field optional.
Sent::webhooks()->create()
    ->name('My app webhook')
    ->url('https://yourapp.com/sent/webhook')
    ->events(['message'])
    ->save();

// Use isInheritable() for organization-level delivery, so the webhook reaches
// your sender profiles.
Sent::webhooks()->create()
    ->name('Shared events')
    ->url('https://yourapp.com/sent/webhook')
    ->events(['message'])
    ->isInheritable()
    ->save();

// Every webhook is version 2. Retries run on a fixed schedule and the delivery
// timeout is fixed, so there is nothing to set for either.
// a webhook for one of your Sent agents receives only that agent's events and the messages it
// sent or received. Set the agent when you create it: update() cannot change it, and an agent
// webhook cannot be inheritable, so agent() with isInheritable() throws.
Sent::webhooks()->create()
    ->name('Agent events')
    ->url('https://yourapp.com/sent/webhook')
    ->events(['agent'])
    ->agent('agent_id')
    ->save();

// list the webhooks of one agent
Sent::webhooks()->agent('agent_id')->get();

// update
// The live API wants the full payload here too, not just the field being changed.
Sent::webhooks()->update('webhook_id')
    ->name('My app webhook')
    ->url('https://yourapp.com/new-path')
    ->events(['message'])
    ->save();

// enable / disable
Sent::webhooks()->enable('webhook_id');
Sent::webhooks()->disable('webhook_id');

// rotate the signing secret
Sent::webhooks()->rotateSecret('webhook_id');

// send a test event to the endpoint
Sent::webhooks()->test('webhook_id', 'message.delivered'); // the event type is required

// list delivery events for an endpoint (paginated)
Sent::webhooks()->listEvents('webhook_id');
Sent::webhooks()->listEvents('webhook_id', page: 2, pageSize: 25);

// list all supported event types (cached)
Sent::webhooks()->listEventTypes();

// delete
Sent::webhooks()->delete('webhook_id');
```
