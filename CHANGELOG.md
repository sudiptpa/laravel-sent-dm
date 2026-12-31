# Changelog

All notable changes to `laravel-sent-dm` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

## [Unreleased]

## [4.1.0] - 2026-12-31

### Added

- `agentId()` on `SentMessage` and bulk messages, passed to the SDK as `agent_id`.
- `idempotencyKey()`, `sandbox()`, and `for()` on `SentBulkDispatcher`, matching `SentMessage`. A
  bulk idempotency key is derived per recipient, so retrying the batch dedupes each recipient's
  send without every recipient colliding on the same key.
- Sent logs now retain `agent_id` and `scheduled_at` when message logging is enabled.
- `SentFake::assertSentWithAgent()` for agent handoff tests.
- `templates()->create()`/`update()`'s `definition()` accepts an SDK `StlDocument` as well as a
  `TemplateDefinition` or array, and a new `channelDefinitions()` sets per-channel STL overrides.
- `templates()->find()` takes an optional `$version` to read a past version of a template.

### Changed

- Updated `sentdm/sent-dm-php` from `^0.51` to `^0.53`.
- Scheduled message responses now expose `scheduledAt` through the SDK model.
- Number models from the SDK may expose `senderID` when the API returns it.

### Fixed

- `templates()->findByName()` and the `sent:templates` command match templates again. SDK 0.53
  changed what `templates()->get()` returns for each listed template from `Template` to a new
  `TemplateListItem` type, which left both checking for the wrong class and silently finding
  nothing. See UPGRADE.md if you type-hinted `findByName()`'s return value as `Template`.

## [4.0.0] - 2026-12-22

### Removed

- `webhookVersion()`, `senderProfile()`, `retryCount()` and `timeoutSeconds()` on the webhook builder. Sent.dm retired version 1 webhooks and ignores all four. Remove them from your calls. See UPGRADE.md.
- `inheritContacts()`, `inheritTemplates()`, `allowContactSharing()`, `allowTemplateSharing()`, `sendingPhoneNumberProfileId()` and `sendingWhatsappNumberProfileId()` on the `profiles()` builder. Sent.dm ignores all six. Remove them from your calls.
- `isWelcomePlayground()` on `templates()`. The API accepts the filter and ignores it. Remove it from your calls.

### Added

- `AgentStatus`, `AgentActivity` and `AgentDecision` events for the `agent.*` webhooks, with their fields on the payload.
- `parentMessageId()`, `sentAgentId()` and `sentInstanceId()` on the webhook payload.
- `media()`, `referral()` and `receivedAt()` on the webhook payload, for inbound messages.
- `MessageCharged` event for the `message.charged` webhook, with `segments()`, `currency()` and `chargeId()` on the payload.
- `agentTemplate()` on the sender profile builder.
- `conversations()->idFor($customerId, $contactId)` builds the id that `conversations()->messages()` takes.
- `channels()->addLocalNumbers()`, `replaceLocalNumbers()` and `replaceTenDlcNumbers()`.
- `templateSlug()` on `SentMessage` and `Sent::bulk()` sends a template by its slug, and `Sent::assertSentWithTemplateSlug()` asserts it in tests. A message log row for a send by slug records the slug as its template name.
- `webhooks()->create()->agent($agentId)` creates a webhook for one of your Sent agents, and `webhooks()->agent($agentId)->get()` lists the webhooks of one agent. An agent webhook cannot be inheritable, so `agent()` with `isInheritable()` throws `InvalidArgumentException`, and `agent()` throws on `update()`.
- `channels()->tenDlcCampaigns()` lists the campaigns of the US 10DLC market, and `channels()->smsMarketNumbers($country, $type, $campaignId = null)` lists the numbers of a market.

### Changed

- Updated the official `sentdm/sent-dm-php` dependency to `^0.51`.
- A resend now creates a new message with its own id. Read the new id from `recipients[0]->messageID` in the `resend()` response. Store it if you track messages by id.
- `smsMarkets()`, `findSmsMarket()`, `updateSmsMarket()`, `addSmsMarket()`, `tenDlcCompliance()` and the campaign and number calls now return the SDK's `ChannelMarket` response types. Update any type hints. See UPGRADE.md.
- `profiles()->complete()` always returns `APIResponseOfProfileCompletionResult`, never `null`.
- `tenDlcCompliance()` returns the US 10DLC market. The compliance, with its campaigns, is under `->data->compliance`.
- `addTenDlcCampaign()` and `tenDlcCampaign()->save()` throw `InvalidArgumentException` naming each field that is missing, because the API needs all twelve. Updating a campaign still takes any of them.

### Fixed

- A second `message.charged` webhook for the same message is no longer dropped as a duplicate.
- Calls that take an id now throw `InvalidArgumentException` when it is empty, instead of sending the request to the list address.

## [3.0.0] - 2026-11-15

### Added

- US 10DLC campaigns: `channels()->tenDlcCompliance()` reads the market's compliance, `addTenDlcCampaign()` and `updateTenDlcCampaign()` (or the `tenDlcCampaign()` and `updateTenDlcCampaignBuilder()` builders) add and change a campaign, and `addTenDlcNumbers()` adds numbers to a campaign. Pass your own idempotency key to the add calls so a retry cannot file a second campaign. Without one, a new key is made for each call.

### Changed

- An SMS market no longer has a market-level `senderValue`. Read it from `numbers[]` instead, where each number also has a `campaignID`. See UPGRADE.md.
- Updated the official `sentdm/sent-dm-php` dependency to `^0.49`.
- Compliance requirements, sender profiles, channels (SMS, WhatsApp, RCS) and message cancel use the SDK's typed methods and return its models. Read results from `->data`. See UPGRADE.md.
- The SDK renamed several response types, for example for `account()`, `lookup()` and `messages()->retrieve()`. Update any type hints. See UPGRADE.md.
- `addSmsMarket()` and `addRcs()` accept `number_type` and `agent_use_case` in any letter case, or as the SDK enum, and throw `InvalidArgumentException` for an unknown value, also on a document upload. `addWhatsapp()` throws when `waba_id` is missing.
- `addSmsMarket()`, `updateSmsMarket()`, `addWhatsapp()` and `addRcs()` throw `InvalidArgumentException` for a key they do not send, instead of dropping it. `official_address` accepts `postal_code` or `postalCode`.
- `addSmsMarket()` throws `InvalidArgumentException` when a document is sent together with `area_codes` or `numbers`.
- `addSmsMarket()`, `updateSmsMarket()`, `addWhatsapp()` and `addRcs()` throw `InvalidArgumentException` when `sandbox` is not `true` or `false`. Before, a value such as `'true'` was ignored and a real request was sent. They also throw when a document is named after a field, and `addRcs()` throws a clear error for an `agent_use_case` that is not a string.
- A sender profile document cannot be named `profile`, that name carries the profile data. It throws `InvalidArgumentException`.
- Sender profile, message and SMS market calls that take an id throw `InvalidArgumentException` for an empty id, instead of sending a request to the collection route.
- A document upload and an update that clears a value with `null` return the full SDK response, with `meta` set.
- Ids in sender profile, SMS market and message cancel requests are URL-encoded.
- The protected `Resource::raw()` is now `rawModel()`. It takes the model class as its first argument and returns that model. Only code that extends `Resource` is affected.

### Fixed

- A message with both a template name and a template id is now sent with the id only. Before, the API refused the request, because it accepts one or the other.
- `senderProfiles()->profile($id)` no longer sends the `x-profile-id` header. The API answers 400 when that header is sent to `/v3/sender-profiles`, so every call made through a scoped sender profiles resource failed.

### Removed

- The `Sujip\SentDm\Responses\*` classes and `Messages::statusResponseDataFromRawData()`. Use the SDK models these calls return.
- `SenderProfiles::submit()`. Use `senderProfiles()->create()` or `update()`, which end with `save()`.

## [2.6.0] - 2026-11-05

### Added

- `templates()->create()->name(...)` now sends the name when the template is created. The name is
  optional and up to 255 characters. When it is left out, Sent generates one. Before, calling
  `name()` on create threw an exception.

### Changed

- Updated the official `sentdm/sent-dm-php` dependency to `^0.46` (resolves to `0.46.0`).

## [2.5.0] - 2026-11-04

### Added

- With `SENT_OPT_OUT_ENABLED=true`, `contact.opt_in` and `contact.opt_out` webhooks are now
  recorded in the opt-out table through a new `ProcessContactConsentEvent` listener. Opt-outs
  that arrive without an inbound message, such as a network handling STOP for the contact, were
  never recorded before, so the send guard could still allow messages to those numbers.

## [2.4.0] - 2026-11-04

### Added

- First-class events for every webhook family Sent publishes besides messages. They used to
  arrive as `UnknownWebhookEvent`:
  - Calls: `CallInitiated`, `CallAnswered`, `CallAgentConnected`, `CallCompleted`, `CallFailed`,
    `CallRecordingReady`.
  - Contacts: `ContactOptedIn`, `ContactOptedOut`, `ContactHelpRequested`, `ContactCustomKeyword`.
  - Templates: `TemplateApproved`, `TemplateRejected`, `TemplatePending`, `TemplateDeleted`,
    `TemplateCategoryUpdated`, `TemplateQualityUpdated`, `TemplatePaused`, `TemplateDisabled`.
  - Channels: `ChannelSubmitted`, `ChannelChangesRequested`, `ChannelApproved`,
    `ChannelActivated`, `ChannelDeactivated`, `ChannelRejected`, `ChannelRemoved`. A milestone
    Sent adds later still reaches `UnknownWebhookEvent`.
  - Links: `LinkClicked`, `LinkDownloaded`, `LinkExpired`, `LinkRevoked`.
- `WebhookPayload` accessors for the new fields, and a `deliveryId` property holding the
  `webhook-id` (or `x-webhook-event-id`) header.
- `sent:webhook:setup --events` accepts the new categories: `call`, `channel`, `contact`, `link`.

### Changed

- Call, contact, template, channel and link webhooks no longer dispatch `UnknownWebhookEvent`.
  They dispatch their own typed events, listed above. Move any `UnknownWebhookEvent` listener
  that handled them. See [UPGRADE.md](UPGRADE.md).
- `profiles()->create()` now throws `InvalidArgumentException` when an update-only field is set
  (`sendingPhoneNumber`, `sendingPhoneNumberProfileId`, `sendingWhatsappNumberProfileId`,
  `whatsappPhoneNumber`, `allowNumberChangeDuringOnboarding`), and `profiles()->update()` throws for
  the create-only `whatsappBusinessAccount`. These values used to be dropped without a word. Template
  and contact builders already behave this way.

### Fixed

- `Rule::sentMobileNumber()` threw an exception when the lookup API answered 400 or 422 for a
  number it could not place (for example a well-formed `+1555...` value). It now fails validation
  with the usual message.
- `SyncMessageStatus` overwrote the log row's `recipient` and `channel` with `NULL` when a status
  webhook left them out. Absent values now keep what the send job stored.
- Non-message webhooks are now deduplicated by the delivery ID header when Sent sends one (it is
  the same on every retry), otherwise by a hash of the event type, timestamp and payload. Call
  webhooks use call ID, event type and recording ID. Before, anything without a `message_id` was
  hashed by payload alone, so two different events with matching payloads could be dropped as
  duplicates.

## [2.3.4] - 2026-11-04

### Changed

- Updated the official `sentdm/sent-dm-php` dependency to `^0.45` (resolves to `0.45.0`).
- `Messages::resend()` now calls the SDK's typed `resend()` method directly instead of a raw
  request with manual wire-name mapping, now that the SDK generates one (added in 0.44.0).

### Fixed

- Pagination metadata (`page`, `pageSize`, `totalCount`, `totalPages`) and `hasNextPage()`/
  `getNextPage()` now work correctly on every paginated list call (`contacts()`,
  `templates()`, `webhooks()`, `calls()`, `voiceAgents()`, `conversations()`). The SDK never
  hydrated these before 0.44.1/0.45.0, so `hasNextPage()` always returned `false` and reading
  `->pagination->page` threw. No package code change was needed; the fix ships purely from
  the dependency bump above. See the new [Pagination](docs/api-reference.md#pagination)
  section for usage.

## [2.3.3] - 2026-11-03

### Fixed

- `SendSentMessage` now checks whether its batch has been cancelled before sending. Previously,
  cancelling a `Sent::bulk()` batch did nothing: every already-queued job still sent its message,
  because the job used `Batchable` but never checked `$this->batch()->cancelled()`.

## [2.3.2] - 2026-11-03

### Fixed

- `Webhooks::delete()` dropped the `x-profile-id` header when it switched to the SDK's typed
  `delete()` method in 2.3.1, so a call scoped with `profile($id)` deleted against the
  org-level default instead of the named profile. Introduced in 2.3.1, fixed here.

## [2.3.1] - 2026-11-03

### Changed

- Updated the official `sentdm/sent-dm-php` dependency to `^0.43` (resolves to `0.43.2`).
- `Webhooks::delete()` now calls the SDK's typed `delete()` method directly instead of a raw
  request with a filler body, now that the SDK no longer sends a `Content-Type` header on a
  bodyless request. `SenderProfiles::delete()` (no typed SDK method exists yet) drops the
  filler body too.
- `Voice::update()` now calls the SDK's typed `update()` method directly for the `unbindAgent`
  case too, now that the SDK can send an explicit `null` for `agent_id` instead of stripping
  it. The hand-built PATCH request this used to need is gone.

## [2.3.0] - 2026-10-29

### Added

- Added voice agent management and voice catalogue access.
- Added voice-number agent routing and webhook v2 configuration and signature support.
- Added `mode()` and `agentId()` filters to `Sent::calls()`, matching the SDK's new call-list
  query params for agent-answered calls.
- Added `unbindAgent: true` to `voice()->update()` to detach a bound agent from a number: the
  SDK's generated `update()` cannot send the explicit `agent_id: null` the API documents for
  this, so the request is built by hand instead.
- Added `clear(field)` to `VoiceAgentBuilder` to reset an optional field (`websocketUrl`,
  `greeting`, `fallback`, `speech`, `audio`, `tools`, `limits`, `transcripts`,
  `transferTargets`) back to its default on update, for the same reason: the typed SDK method
  can't send the explicit null the API uses for this.

### Changed

- Updated the official `sentdm/sent-dm-php` dependency to `^0.41`.
- **Breaking:** dropped Laravel 11 support. Several Laravel framework security advisories
  (TokenGuard auth bypass, debug-page XSS, signed-URL path confusion, CRLF injection in the
  email validation rule) were never backported to the 11.x branch, so it can no longer resolve
  a secure dependency set. Minimum is now Laravel 12.

### Fixed

- Webhook signature verification compared the multi-signature v2 header with `in_array()`
  instead of a constant-time check per candidate, dropping timing-attack protection that the
  single-signature v1 path still had.

## [2.2.0] - 2026-10-27

### Added

- Added `messages()->cancel()` for scheduled messages and first-class `MessageCancelled` webhook handling.
- Added `SentMessage::channels()` and bulk send support for per-channel sender number selection.
- Added the SDK's call `mode` value to call responses.

### Changed

- Updated the official `sentdm/sent-dm-php` dependency to `^0.40` and moved call and voice-token requests to the SDK's new voice services.
- SDK call response classes now use the `SentDm\Voice\Calls` namespace, and voice-token responses use `SentDm\Voice\Tokens`. Consumers that import those SDK classes need to update their namespaces.
- Voice number updates now keep the current status when changing the callback URL. Set the status explicitly when the same update should activate the number.

## [2.1.0] - 2026-10-03

### Added

- Added Laravel wrappers for the current Sent.dm SDK surface, including call browsing, call hangup, call recording controls, and call participants.
- Added `Channels::voice()` for voice number onboarding, voice token creation, callback secret rotation, and callback tests.
- Added typed response data for voice numbers, SMS market numbers, MMS market state, and SMS market notes.
- Added SMS market `numbers()` support for local number requests.
- Added sender profile notification settings on create and update.
- Added `sent:webhook:test` to send a test event to a webhook endpoint.
- Added `sent:webhook:rotate-secret` to rotate a webhook signing secret and save it to a private local file without printing the secret.
- Added `UnknownWebhookEvent` so applications can listen for new Sent.dm webhook event families before this package adds first-class event classes.
- Added richer `SentFake` assertions for channel, profile, sandbox, and idempotency-key checks.
- Added local package diagnostics to `sent:health`, including queue, webhook, logging, opt-out, and table readiness checks.
- Added optional tenant-aware opt-out records and `tenant()` for multi-tenant applications.
- Added `messages()->resend()` for `POST /v3/messages/{id}/resend`.
- Added fluent builders for WhatsApp, RCS, and SMS market channel setup (`Channels::whatsapp()`, `rcs()`, `smsMarket()`, `updateSmsMarketBuilder()`), as an alternative to the existing array-based methods, which are unchanged.
- Channel responses now expose MMS market state and the SMS market `note` field from the current OpenAPI spec.
- `SentMessage` supports message media URLs, scheduled send time, and MMS subject.
- `WebhookPayload` now exposes helpers for message, template, inbound, and link webhook fields, including `requestId()`, `body()`, `templateName()`, `whatsappTemplateId()`, `updatedAt()`, `agentId()`, `scheduledAt()`, `scheduleReason()`, `autoReplyAction()`, and `reason()`.

### Fixed

- Fixed a rare caching bug that could show up when many requests ran at the same time.
- Fixed `Profiles::complete()` throwing a `TypeError`: the live endpoint replies `204`, not the `202` its own spec documents.
- Fixed `Messages::activities()` dropping a `SCHEDULED` activity's `scheduled_at` timestamp, which the base SDK's generated model has no field for.
- Fixed notification sending when the notifiable has no `routeNotificationForSent()` value but the returned `SentMessage` already has a recipient.
- Fixed queue retry settings so queued send jobs and bulk send jobs honor configured tries and fall back safely when config is invalid.

### Changed

- Updated the official `sentdm/sent-dm-php` dependency to `^0.36`.
- The package now uses the official SDK for the API surface it exposes and keeps Laravel wrappers where they add framework behavior or fill current SDK gaps.
- `sent:health` now checks both API connectivity and local package configuration.
- Webhook deduplication TTL is now configurable through `SENT_WEBHOOK_DEDUP_TTL`.
- Unknown webhook event types are still logged, and now also dispatch `UnknownWebhookEvent`.
- Split the old large API surface test into resource-focused tests under `tests/Unit/Resources`, leaving `ResourceFactoriesTest` as a small factory smoke test.
- Added more tests for webhook signature checks.

### Removed

- Removed `RcsAgentBuilder::hostingRegion()` and `RcsAgentBuilder::billingCategory()` because Sent.dm's current OpenAPI spec no longer accepts `hosting_region` or `billing_category` on `POST /v3/channels/rcs`.

## [2.0.0] - 2026-09-16

### Added

- `Resource::profile(string $id)`, a chainable method on every resource
  (`Sent::contacts()->profile($id)->get()`, etc.) that scopes a call to one child
  profile. `Sent::numbers()` added alongside the existing `Sent::lookup()` shortcut so
  `Numbers::lookup()` can take `profile()` too.
- `Sent::senderProfiles()`, `Sent::channels()`, `Sent::compliance()`, covering
  sender profiles, SMS/WhatsApp/RCS channel management, and compliance requirements.
  `SenderProfiles` replaces the now-deprecated `Profiles` resource.
- `Sent::me()`, a profile-scoped way to get account details.
- `Templates::search()`.
- `Templates::delete()` can now also remove the template from WhatsApp/Meta.
- `SentMessage::channel()` accepts an array to send on more than one channel at once.
- `SenderProfileBuilder::attach()` and `Channels::addSmsMarket()`, for uploading
  compliance documents.
- `idempotencyKey()` on every builder and write method that creates or updates
  something, not just message sends.

### Fixed

- Late or duplicate status webhooks no longer overwrite a later message-log status.
- README and message-log docs now distinguish immediate sends from queued sends and
  explain which sends create log entries.
- Composer's development branch alias now maps `dev-main` to `2.x-dev`.
- `LogSentMessage` only logged the first recipient of a send, dropping the rest when a
  message went to more than one channel. It now logs every one.
- Sandbox mode now works for contacts, templates, profiles, users, sender profiles,
  and channels, matching every other resource.
- `WebhookBuilder`/`SenderProfileBuilder` now require the fields Sent.dm actually
  requires (a name, a URL, a short name) before saving, instead of failing on the
  server. `SenderProfileBuilder::update()` and `Channels::addRcs()` reject
  unsupported or missing fields the same way.
- `WebhookBuilder` was missing `eventFilters()`, `retryCount()`, and `timeoutSeconds()`.
- `TemplateBuilder` was missing `creationSource()`.
- `Contacts` was missing a `phone` filter.
- `Webhooks` list methods were missing `search`/`isActive` filters.
- `Webhooks::test()` now requires an event type before sending the request.
- `Webhooks::delete()` and `SenderProfiles::delete()` no longer fail on Sent.dm's
  side over an empty request body.
- `Webhooks::rotateSecret()` no longer returns a secret for a webhook that doesn't
  exist.
- `Compliance::requirements()` now requires `country`/`type`, matching what Sent.dm
  actually requires.
- `sent:setup-webhook` now defaults to a valid event list and sets a webhook name.
- Docs moved from one long README into a `docs/` folder, organized by topic, with
  a couple of outdated examples and a broken link fixed along the way.
- `sent_logs.message_id` had no unique constraint, so two webhooks reconciling the
  same message before it was first logged could each insert their own row. Now
  enforced with a unique index; a migration deduplicates any row already on disk
  first. See `UPGRADE.md`.
- `send()` now rejects an empty recipient outright instead of reaching the API. A
  notifiable model with no phone attribute routed an empty string, not null, which
  the opt-out guard's own empty check let straight through.
- `Sent::fake()` now records `Sent::bulk(...)->dispatch()` like any other queued
  send instead of pushing a real job to the queue. See `UPGRADE.md`.
- `SenderProfiles::update()` now invalidates the cache `find()` writes, matching
  every other resource with the same create/update/cache pattern.
- Added indexes on `sent_logs.status`, `.recipient`, and `.created_at`, the columns
  `SentLog`'s own query scopes filter on.

### Changed

- Moved duplicated sandbox and idempotency-key code into two shared traits.
- Sandbox precedence and opt-out read/write logic, each duplicated across several
  resources, builders, and listeners, now live in one place (`Support\Sandbox` and
  `SentOptOut`'s own static methods).
- Dev dependencies bumped within existing constraints: `laravel/pint`, `phpstan/phpstan`,
  `larastan/larastan`, `orchestra/testbench`, `mockery/mockery`.
- Added `phpstan/phpstan-deprecation-rules` as a dev dependency.
- Bumped `sentdm/sent-dm-php` from `^0.29` to `^0.32`. Its own changelog claims v0.31.0
  only touches webhook responses; it actually consolidates per-operation response
  classes into one shared class each across Contacts, Templates, Users, Webhooks, and
  Conversations too (`WebhookGetResponse`/`WebhookNewResponse`/`WebhookUpdateResponse`
  → `APIResponseWebhook`, and the same pattern for the other four). The deprecated
  `Profiles`/`Campaigns` path also had its param shapes reunified, after v0.29.0 had
  split them apart. v0.30.0 was spec sync only. v0.32.0 changes `Contacts::get()`,
  `Templates::get()`, `Webhooks::get()`, `Webhooks::listEvents()`, `Conversations::get()`,
  and `Conversations::messages()` to return the SDK's new paginated page objects
  (`ContactsPage`, `TemplatesPage`, etc.) instead of a plain response, matching what
  `sentdm/sent-dm-php` itself now returns. `page()`/`perPage()` on this package's own
  resources are unaffected either way. See `UPGRADE.md`.

### Removed

- `->data->pagination->page`, `->pageSize`, `->totalCount`, `->totalPages`, and
  `->cursors` no longer work on the result of `Contacts::get()`, `Templates::get()`,
  `Webhooks::get()`, `Webhooks::listEvents()`, `Conversations::get()`, or
  `Conversations::messages()`, they now throw. This comes from the `sentdm/sent-dm-php`
  ^0.32 bump above: the SDK's own pagination object for these newly-paginated calls only
  declares `hasMore`, even though the Sent.dm API still sends the rest. `hasMore`
  is supported; the rest will be picked up once the official SDK exposes them.
  `->data->contacts`, `->data->templates`, etc. are unaffected, only the pagination
  metadata is gone. See `UPGRADE.md`.

### Deprecated

- `Sent::profiles()`, the `Profiles` and `Campaigns` resource classes, and
  `ProfileBuilder`. Sent.dm deprecated the underlying `profiles` service on their
  side; `SenderProfiles` is the replacement. Everything still works unchanged, no
  removal version set yet.

## [1.3.1] - 2026-09-05

### Deprecated

- `Templates::isWelcomePlayground()`. Sent.dm's August 2026 platform changelog removed this
  filter server-side; `GET /v3/templates` still accepts the parameter but ignores it, so
  calling this method is a silent no-op, not an error. Kept only because the SDK still
  declares the param.
- `Contacts::delete()`, in favor of `contacts()->update($id)->optOut(true)->save()`. The
  platform changelog deprecates `DELETE /v3/contacts/{id}`: opting out stops every send and
  keeps the record of who the contact was and that they asked, where a hard delete loses
  both. The endpoint and this method still work unchanged.

### Fixed

- `Campaigns::create()`/`update()`'s `$campaign` docblock now documents a silent-cost gotcha
  from the same platform changelog: omitting `volume` doesn't error, it registers the
  campaign at the standard (higher-fee) tier with nothing surfaced to flag it. No code
  change, this is a documentation fix so the behavior is visible before it costs money.

## [1.3.0] - 2026-09-04

### Changed

- Bumped `sentdm/sent-dm-php` from `^0.27` to `^0.29`. Its own changelog claims "no
  breaking changes" for v0.29.0 ("primarily maintenance"), but it silently renames the
  SDK's response classes package-wide: every `APIResponseOf*`/`APIResponseTemplate`/
  `APIResponseWebhook` collapsed into resource- and operation-specific names
  (`ContactGetResponse`, `WebhookNewResponse`, `ConversationListMessagesResponse`, etc.).
  PHPStan caught 105 errors against it before a single test ran. Do not trust this SDK's
  changelog for breaking-change detection. Same pattern as the `sub_type` to `event`
  webhook rename and the `CampaignListResponse` rename that hit `v0.27`; always diff
  PHPStan output version-by-version instead.
- Every method whose return type used to be a single `APIResponseOf*` class now returns a
  union of the operation-specific response classes it can actually produce (e.g.
  `ContactBuilder::save()` is now `ContactNewResponse|ContactUpdateResponse`). No behavior
  change: these are the exact objects the SDK always returned, just correctly typed now.
- `Profiles::billingContact()`/`brand()`/`paymentDetails()` and `Campaigns::create()`/
  `update()`'s `$campaign` parameter now take a plain array only. The SDK stopped exposing
  unified `BillingContactInfo`/`BrandsBrandData`/`PaymentDetails`/`CampaignData` types in
  v0.29.0. `create()` and `update()` each get their own nested params class now, and this
  builder doesn't know at call time which one `save()` will hit. **This is a breaking
  change if you were passing typed SDK objects into these methods.** Pass plain arrays
  matching the same shape instead (see `docs.sent.dm/reference/api`); array usage is
  unaffected.
- v0.28.0 (included in this bump) adds typed webhook payload models upstream
  (`MessageEvent`, `InboundMessageEvent`, `TemplateEvent`) and deprecates `csp_id` on the
  brand object (no replacement; this package doesn't reference it).

### Deprecated

- The SDK marks its entire `profiles` service (`create`/`retrieve`/`update`/`list`/
  `complete`) and the `campaigns` sub-service `@deprecated` as of v0.29.0. Still fully
  functional, no removal date given, but this strongly correlates with 13 new endpoints
  (`/v3/sender-profiles`, `/v3/channels/*`, `/v3/compliance/requirements`) that appeared on
  Sent.dm's live spec the same week and don't exist in any published SDK version yet. Read
  as: Sent.dm is migrating profiles to a new `sender-profiles` resource, the SDK has
  started marking the old one deprecated ahead of that, but hasn't generated the
  replacement client code yet. `Sent::profiles()`/`Sent::profiles()->campaigns()` keep
  working unchanged for now, nothing to migrate to yet. Tracked in `PROGRESS.md`.

### Fixed

- Sent.dm renamed the webhook envelope field from `sub_type` to `event` in May 2026. This package still read `sub_type`, so every webhook event was silently dropped. Webhooks now work again.
- An unrecognized webhook event type now logs a warning instead of being dropped with no trace.

### Added

- `MessageFiltered`, `MessageBlocked`, and `MessageScheduled` events, and matching `SentLogStatus` cases, for the three message statuses Sent.dm added in July 2026.
- A new CI check, `changelog_drift.py`, that compares Sent.dm's own changelog page against a saved copy and flags any change for review. This catches things the other checks cannot see, such as a renamed field or a new status value, since those never show up as a class or method change.

## [1.2.0] - 2026-08-15

### Added

- `Sent::conversations()` resource: `get()` lists conversations, `messages($id)` lists the messages within one. Both paginated via `page()`/`perPage()`, read-only, not cached.
- `Contacts::messageSummary($id)`: message count, first/last message timestamps, channels used, and per-channel scores for a contact. Cached like `find()`.

### Fixed

- `spec_drift.py` compared `openapi_spec_hash` between installed and latest `.stats.yml`, a field Stainless has since dropped from that file. Both sides silently resolved to `None`, so the check always reported "clean" even when the SDK was genuinely behind. It now falls back to comparing `configured_endpoints`, and refuses to report clean when neither field is comparable.
- `Campaigns::get()`/`create()`/`update()` return types updated to match SDK v0.27.0's renamed response classes (`CampaignListResponse` → `APIResponseOfListOfBrandCampaign`, `APIResponseOfTcrCampaignWithUseCases` → `APIResponseOfBrandCampaign`).
- `Contacts::delete()` now also evicts the `messageSummary()` cache entry, not just `find()`, so a deleted contact's message summary no longer keeps serving stale cached data until TTL expiry.

### Changed

- Bumped `sentdm/sent-dm-php` from `^0.26` to `^0.27`.

## [1.1.0] - 2026-07-15

### Added

- `SentMessage::message()` now sends as a plain-text message when no template is set, via the SDK's new `text` param. Template still takes priority when both are set.

### Fixed

- The scheduled SDK-drift audit (`spec_drift.py`) no longer crashes on `FileNotFoundError`. It now creates the `openapi/` directory before writing findings.

### Changed

- Bumped `sentdm/sent-dm-php` from `^0.23` to `^0.26`.
