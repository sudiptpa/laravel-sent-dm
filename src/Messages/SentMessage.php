<?php

declare(strict_types=1);

namespace Sujip\SentDm\Messages;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use LogicException;
use Sujip\SentDm\Concerns\HasIdempotencyKey;
use Sujip\SentDm\Concerns\HasSandbox;
use Sujip\SentDm\Contracts\SentDriverInterface;
use Sujip\SentDm\Support\SentTenant;

final class SentMessage
{
    use HasIdempotencyKey, HasSandbox;

    private ?string $recipient = null;

    private ?string $content = null;

    /** @var list<string> */
    private array $channels = [];

    /** @var array<string, list<array{country?: string|null, from?: list<string>|null, strategy?: string|null}>> */
    private array $channelOptions = [];

    private ?string $templateName = null;

    private ?string $templateId = null;

    private ?string $templateSlug = null;

    /** @var array<string, string> */
    private array $templateData = [];

    /** @var list<string> */
    private array $mediaUrls = [];

    private ?string $scheduledAt = null;

    private ?string $agentId = null;

    private ?string $subject = null;

    private ?string $profileId = null;

    private ?string $tenant = null;

    private ?string $loggableType = null;

    private ?string $loggableId = null;

    private ?SentDriverInterface $manager = null;

    public static function create(): static
    {
        return new self;
    }

    /** @internal */
    public function withManager(SentDriverInterface $manager): static
    {
        $clone = clone $this;
        $clone->manager = $manager;

        return $clone;
    }

    /** @internal */
    public function withoutManager(): static
    {
        $clone = clone $this;
        $clone->manager = null;

        return $clone;
    }

    public function to(string $recipient): static
    {
        $clone = clone $this;
        $clone->recipient = $recipient;

        return $clone;
    }

    public function message(string $content): static
    {
        $clone = clone $this;
        $clone->content = $content;

        return $clone;
    }

    /**
     * One channel, or several to fan out on: each channel produces a separate,
     * separately-tracked message to the same recipient. "sms" and "whatsapp" send on
     * both if configured; "sent" (the default when this is never called) auto-detects.
     *
     * @param  string|list<string>  $channel
     */
    public function channel(string|array $channel): static
    {
        $clone = clone $this;
        $clone->channels = is_array($channel) ? $channel : [$channel];

        return $clone;
    }

    /**
     * Limit which owned sender numbers may be used per channel.
     *
     * @param  array<string, list<array{country?: string|null, from?: list<string>|null, strategy?: string|null}>>  $channels
     */
    public function channels(array $channels): static
    {
        foreach ($channels as $entries) {
            foreach ($entries as $entry) {
                if (($entry['from'] ?? []) === []) {
                    throw new InvalidArgumentException('Each channel option entry must include at least one sender number in from.');
                }
            }
        }

        $clone = clone $this;
        $clone->channelOptions = $channels;

        return $clone;
    }

    public function template(string $name, ?string $id = null): static
    {
        $clone = clone $this;
        $clone->templateName = $name;
        $clone->templateId = $id;
        $clone->templateSlug = null;

        return $clone;
    }

    /** Sends a template by its slug, as `GET /v3/templates` lists it. The last of `template()` and `templateSlug()` wins. */
    public function templateSlug(string $slug): static
    {
        $clone = clone $this;
        $clone->templateName = null;
        $clone->templateId = null;
        $clone->templateSlug = $slug;

        return $clone;
    }

    /** @param array<string, string> $data */
    public function with(array $data): static
    {
        $clone = clone $this;
        $clone->templateData = $data;

        return $clone;
    }

    /** @param  list<string>  $urls */
    public function mediaUrls(array $urls): static
    {
        $clone = clone $this;
        $clone->mediaUrls = $urls;

        return $clone;
    }

    public function scheduledAt(DateTimeInterface|string $scheduledAt): static
    {
        $clone = clone $this;
        $clone->scheduledAt = $scheduledAt instanceof DateTimeInterface ? $scheduledAt->format(DateTimeInterface::ATOM) : $scheduledAt;

        return $clone;
    }

    public function agentId(string $agentId): static
    {
        $clone = clone $this;
        $clone->agentId = $agentId;

        return $clone;
    }

    public function subject(string $subject): static
    {
        $clone = clone $this;
        $clone->subject = $subject;

        return $clone;
    }

    public function usingProfile(string $profileId): static
    {
        $clone = clone $this;
        $clone->profileId = $profileId;

        return $clone;
    }

    public function tenant(string $tenant): static
    {
        $clone = clone $this;
        $clone->tenant = SentTenant::validate($tenant);

        return $clone;
    }

    public function for(Model $model): static
    {
        $clone = clone $this;
        $clone->loggableType = $model->getMorphClass();
        $key = $model->getKey();
        $clone->loggableId = is_scalar($key) ? (string) $key : null;

        return $clone;
    }

    public function getSandbox(): ?bool
    {
        return $this->sandbox;
    }

    public function getLoggableType(): ?string
    {
        return $this->loggableType;
    }

    public function getLoggableId(): ?string
    {
        return $this->loggableId;
    }

    public function send(): mixed
    {
        if ($this->manager === null) {
            throw new LogicException(
                'Call send() via the Sent facade or inject the Sent manager directly.'
            );
        }

        return $this->manager->send($this);
    }

    public function sendLater(): void
    {
        if ($this->manager === null) {
            throw new LogicException(
                'Call sendLater() via the Sent facade or inject the Sent manager directly.'
            );
        }

        $this->manager->dispatch($this);
    }

    public function getRecipient(): ?string
    {
        return $this->recipient;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    /** First channel set, or null if none. Kept for callers that only ever set one. */
    public function getChannel(): ?string
    {
        return $this->channels[0] ?? null;
    }

    /** @return list<string> */
    public function getChannels(): array
    {
        return $this->channels;
    }

    /** @return array<string, list<array{country?: string|null, from?: list<string>|null, strategy?: string|null}>> */
    public function getChannelOptions(): array
    {
        return $this->channelOptions;
    }

    public function getTemplateName(): ?string
    {
        return $this->templateName;
    }

    public function getTemplateId(): ?string
    {
        return $this->templateId;
    }

    public function getTemplateSlug(): ?string
    {
        return $this->templateSlug;
    }

    /** @return array<string, string> */
    public function getTemplateData(): array
    {
        return $this->templateData;
    }

    /** @return list<string> */
    public function getMediaUrls(): array
    {
        return $this->mediaUrls;
    }

    public function getScheduledAt(): ?string
    {
        return $this->scheduledAt;
    }

    public function getAgentId(): ?string
    {
        return $this->agentId;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function getProfileId(): ?string
    {
        return $this->profileId;
    }

    public function getTenant(): ?string
    {
        return $this->tenant;
    }

    public function getIdempotencyKey(): ?string
    {
        return $this->idempotencyKey;
    }

    /**
     * @return array{
     *     recipient: string|null,
     *     content: string|null,
     *     channels: list<string>,
     *     channelOptions: array<string, list<array{country?: string|null, from?: list<string>|null, strategy?: string|null}>>,
     *     templateName: string|null,
     *     templateId: string|null,
     *     templateSlug: string|null,
     *     templateData: array<string, string>,
     *     mediaUrls: list<string>,
     *     scheduledAt: string|null,
     *     agentId: string|null,
     *     subject: string|null,
     *     profileId: string|null,
     *     tenant: string|null,
     *     idempotencyKey: string|null,
     *     sandbox: bool|null,
     *     loggableType: string|null,
     *     loggableId: string|null,
     * }
     */
    public function __serialize(): array
    {
        return [
            'recipient' => $this->recipient,
            'content' => $this->content,
            'channels' => $this->channels,
            'channelOptions' => $this->channelOptions,
            'templateName' => $this->templateName,
            'templateId' => $this->templateId,
            'templateSlug' => $this->templateSlug,
            'templateData' => $this->templateData,
            'mediaUrls' => $this->mediaUrls,
            'scheduledAt' => $this->scheduledAt,
            'agentId' => $this->agentId,
            'subject' => $this->subject,
            'profileId' => $this->profileId,
            'tenant' => $this->tenant,
            'idempotencyKey' => $this->idempotencyKey,
            'sandbox' => $this->sandbox,
            'loggableType' => $this->loggableType,
            'loggableId' => $this->loggableId,
        ];
    }

    /**
     * @param array{
     *     recipient: string|null,
     *     content: string|null,
     *     channels?: list<string>,
     *     channel?: string|null,
     *     channelOptions?: array<string, list<array{country?: string|null, from?: list<string>|null, strategy?: string|null}>>,
     *     templateName: string|null,
     *     templateId: string|null,
     *     templateSlug?: string|null,
     *     templateData: array<string, string>,
     *     mediaUrls?: list<string>,
     *     scheduledAt?: string|null,
     *     agentId?: string|null,
     *     subject?: string|null,
     *     profileId: string|null,
     *     tenant?: string|null,
     *     idempotencyKey: string|null,
     *     sandbox: bool|null,
     *     loggableType: string|null,
     *     loggableId: string|null,
     * } $data
     */
    public function __unserialize(array $data): void
    {
        $this->recipient = $data['recipient'];
        $this->content = $data['content'];
        // Falls back to the old single-`channel` shape for a job already queued (and not
        // yet run) from before this version, so a mid-deploy queue doesn't lose it.
        $this->channels = $data['channels'] ?? (($data['channel'] ?? null) !== null ? [$data['channel']] : []);
        $this->channelOptions = $data['channelOptions'] ?? [];
        $this->templateName = $data['templateName'];
        $this->templateId = $data['templateId'];
        $this->templateSlug = $data['templateSlug'] ?? null;
        $this->templateData = $data['templateData'];
        $this->mediaUrls = $data['mediaUrls'] ?? [];
        $this->scheduledAt = $data['scheduledAt'] ?? null;
        $this->agentId = $data['agentId'] ?? null;
        $this->subject = $data['subject'] ?? null;
        $this->profileId = $data['profileId'];
        $this->tenant = $data['tenant'] ?? null;
        $this->idempotencyKey = $data['idempotencyKey'];
        $this->sandbox = $data['sandbox'];
        $this->loggableType = $data['loggableType'];
        $this->loggableId = $data['loggableId'];
        $this->manager = null;
    }
}
