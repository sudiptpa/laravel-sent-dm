<?php

declare(strict_types=1);

namespace Sujip\SentDm\Builders;

use Closure;
use InvalidArgumentException;
use SentDm\Channels\SMS\MarketCompliance;
use SentDm\Core\FileParam;
use SentDm\SenderProfiles\APIResponseOfSenderProfile;
use SentDm\SenderProfiles\SenderProfileBillingRequest;
use SentDm\SenderProfiles\SenderProfileChannels;
use Sujip\SentDm\Concerns\HasIdempotencyKey;
use Sujip\SentDm\Concerns\HasSandbox;
use Sujip\SentDm\Concerns\NotifiesOnSave;
use Sujip\SentDm\Resources\SenderProfiles;
use Sujip\SentDm\Support\Sandbox;

/**
 * Holds the owning `SenderProfiles` resource, not a `Client`, so saves go through its
 * `submit*()` methods.
 *
 * The PATCH schema for update() marks `name` as required in Sent.dm's own OpenAPI spec,
 * but the endpoint's own description says "omitting a field leaves it alone", describing
 * a partial update where every field, `name` included, is optional per call, only an
 * empty body is refused. That contradicts the schema's `required` list. This builder
 * follows the description, not the schema: `name` is required on create() only, optional
 * on update().
 *
 * @phpstan-import-type MarketComplianceShape from MarketCompliance
 * @phpstan-import-type SenderProfileBillingRequestShape from SenderProfileBillingRequest
 * @phpstan-import-type SenderProfileChannelsShape from SenderProfileChannels
 */
class SenderProfileBuilder
{
    use HasIdempotencyKey, HasSandbox, NotifiesOnSave;

    private ?string $name = null;

    private ?string $shortName = null;

    private ?string $description = null;

    /** @var SenderProfileBillingRequestShape|null */
    private ?array $billing = null;

    private ?string $notifications = null;

    /** @var SenderProfileChannelsShape|null */
    private ?array $channels = null;

    /** @var MarketComplianceShape|null */
    private ?array $compliance = null;

    /** @var array<string, FileParam> */
    private array $attachments = [];

    private ?string $agentTemplateId = null;

    public function __construct(
        private readonly SenderProfiles $resource,
        private readonly string $mode,
        private readonly ?string $id = null,
        ?Closure $onSaved = null,
        private readonly bool $sandboxDefault = false,
    ) {
        $this->onSaved = $onSaved;
    }

    public function name(string $name): static
    {
        $clone = clone $this;
        $clone->name = $name;

        return $clone;
    }

    public function shortName(string $shortName): static
    {
        $clone = clone $this;
        $clone->shortName = $shortName;

        return $clone;
    }

    public function description(string $description): static
    {
        $clone = clone $this;
        $clone->description = $description;

        return $clone;
    }

    /**
     * `{"inherit": true}` to bill the organization, or the profile's own billing fields.
     * Omit entirely to leave the profile on the storage default (the profile pays).
     *
     * @param  SenderProfileBillingRequestShape  $billing
     */
    public function billing(array $billing): static
    {
        $clone = clone $this;
        $clone->billing = $billing;

        return $clone;
    }

    public function notifications(string $notifications): static
    {
        $clone = clone $this;
        $clone->notifications = $notifications;

        return $clone;
    }

    /**
     * `{"sms": {...}, "whatsapp": {...}, "rcs": {...}}`, each optional. Shape matches
     * `POST /v3/channels/sms`/`/whatsapp`/`/rcs`'s own request bodies (see `Channels`).
     *
     * @param  SenderProfileChannelsShape  $channels
     */
    public function channels(array $channels): static
    {
        $clone = clone $this;
        $clone->channels = $channels;

        return $clone;
    }

    /**
     * Members are declared by the market itself. Call `Sent::compliance()->requirements()`
     * for the authoritative set before building this.
     *
     * @param  MarketComplianceShape  $compliance
     */
    public function compliance(array $compliance): static
    {
        $clone = clone $this;
        $clone->compliance = $compliance;

        return $clone;
    }

    /**
     * Make a draft agent on the new profile from one of the organization's agent templates.
     * Create only, and agents must be enabled for the organization.
     */
    public function agentTemplate(string $templateId): static
    {
        $clone = clone $this;
        $clone->agentTemplateId = $templateId;

        return $clone;
    }

    /**
     * A document a market requires, keyed by the compliance field name it satisfies.
     * Create only. Switches `save()` to a `multipart/form-data` request.
     */
    public function attach(string $complianceKey, FileParam $file): static
    {
        $clone = clone $this;
        $clone->attachments[$complianceKey] = $file;

        return $clone;
    }

    public function save(): APIResponseOfSenderProfile
    {
        if ($this->mode === 'create' && $this->name === null) {
            throw new InvalidArgumentException('A name is required to create a sender profile. Call name() before save().');
        }

        if ($this->mode === 'create' && $this->shortName === null) {
            throw new InvalidArgumentException('A short name is required to create a sender profile. Call shortName() before save().');
        }

        if ($this->mode === 'update' && ($this->billing !== null || $this->channels !== null || $this->compliance !== null)) {
            throw new InvalidArgumentException(
                'billing(), channels(), and compliance() are not supported on update(). The Sent.dm API rejects them there as unrecognized fields, each has its own endpoint: Channels for channels, and there is no update path for billing or compliance once the profile exists.'
            );
        }

        if ($this->mode === 'update' && $this->attachments !== []) {
            throw new InvalidArgumentException('attach() is not supported on update(). Sent.dm only accepts documents on create.');
        }

        if ($this->mode === 'update' && $this->agentTemplateId !== null) {
            throw new InvalidArgumentException('agentTemplate() is not supported on update(). Sent.dm only makes the agent when the profile is created.');
        }

        // Same precedence as Sent::send(): an explicit sandbox(false) call always wins over
        // the global SENT_SANDBOX default, and both normalize to omitted (not `false`) when
        // sandbox is off, so the request body never carries a pointless `sandbox: false`.
        $data = array_filter([
            'name' => $this->name,
            'shortName' => $this->shortName,
            'description' => $this->description,
            'billing' => $this->billing,
            'notifications' => $this->notifications,
            'channels' => $this->channels,
            'compliance' => $this->compliance,
            'agentTemplateID' => $this->agentTemplateId,
            'sandbox' => Sandbox::resolve($this->sandbox, $this->sandboxDefault),
        ], fn (mixed $value): bool => $value !== null);

        if ($this->mode === 'update' && $this->id !== null) {
            $result = $this->resource->submitUpdate($this->id, $data, $this->idempotencyKey);

            $this->notifySaved();

            return $result;
        }

        if ($this->attachments !== []) {
            return $this->resource->submitMultipart($data, $this->attachments, $this->idempotencyKey);
        }

        return $this->resource->submitCreate($data, $this->idempotencyKey);
    }
}
