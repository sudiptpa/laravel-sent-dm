<?php

declare(strict_types=1);

namespace Sujip\SentDm\Builders;

use Closure;
use SentDm\Client;
use SentDm\Templates\APIResponseTemplate;
use SentDm\Templates\StlDocument;
use SentDm\Templates\TemplateDefinition;
use Sujip\SentDm\Concerns\HasIdempotencyKey;
use Sujip\SentDm\Concerns\HasSandbox;
use Sujip\SentDm\Concerns\NotifiesOnSave;
use Sujip\SentDm\Support\Sandbox;

/**
 * @phpstan-import-type TemplateDefinitionShape from TemplateDefinition
 * @phpstan-import-type StlDocumentShape from StlDocument
 */
class TemplateBuilder
{
    use HasIdempotencyKey, HasSandbox, NotifiesOnSave;

    private ?string $name = null;

    private ?string $category = null;

    private ?string $language = null;

    /** @var TemplateDefinition|TemplateDefinitionShape|StlDocument|StlDocumentShape|null */
    private TemplateDefinition|StlDocument|array|null $definition = null;

    /** @var array<string, mixed>|null */
    private ?array $channelDefinitions = null;

    private ?bool $submitForReview = null;

    private ?string $creationSource = null;

    private ?bool $autoCreateForSenderProfiles = null;

    public function __construct(
        private readonly Client $client,
        private readonly ?string $id = null,
        private readonly ?string $profileId = null,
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

    public function category(string $category): static
    {
        $clone = clone $this;
        $clone->category = $category;

        return $clone;
    }

    public function language(string $language): static
    {
        $clone = clone $this;
        $clone->language = $language;

        return $clone;
    }

    /**
     * An STL document (`StlDocument`, or an array with `body` and `stlVersion`) sends the
     * template's content as structured text instead of a per-channel definition.
     *
     * @param  TemplateDefinition|TemplateDefinitionShape|StlDocument|StlDocumentShape  $definition
     */
    public function definition(TemplateDefinition|StlDocument|array $definition): static
    {
        $clone = clone $this;
        $clone->definition = $definition;

        return $clone;
    }

    /**
     * Per-channel STL overrides, keyed by channel name (for example `sms`). Only meaningful
     * alongside an STL `definition()`; a null value for a channel gives it nothing of its own.
     *
     * @param  array<string, mixed>  $channelDefinitions
     */
    public function channelDefinitions(array $channelDefinitions): static
    {
        $clone = clone $this;
        $clone->channelDefinitions = $channelDefinitions;

        return $clone;
    }

    public function submitForReview(bool $submitForReview = true): static
    {
        $clone = clone $this;
        $clone->submitForReview = $submitForReview;

        return $clone;
    }

    /** Create-only, like name() is update-only. Defaults to `from-api` server-side. */
    public function creationSource(string $creationSource): static
    {
        $clone = clone $this;
        $clone->creationSource = $creationSource;

        return $clone;
    }

    public function autoCreateForSenderProfiles(bool $autoCreate = true): static
    {
        $clone = clone $this;
        $clone->autoCreateForSenderProfiles = $autoCreate;

        return $clone;
    }

    public function save(): APIResponseTemplate
    {
        $sandbox = Sandbox::resolve($this->sandbox, $this->sandboxDefault);

        if ($this->id !== null) {
            if ($this->creationSource !== null) {
                throw new \InvalidArgumentException(
                    'creationSource() is not supported when updating a template. The Sent.dm API only accepts it on create.'
                );
            }

            if ($this->autoCreateForSenderProfiles !== null) {
                throw new \InvalidArgumentException(
                    'autoCreateForSenderProfiles() is not supported when updating a template. The Sent.dm API only accepts it on create.'
                );
            }

            $result = $this->client->templates->update(
                id: $this->id,
                category: $this->category,
                channelDefinitions: $this->channelDefinitions,
                definition: $this->definition,
                language: $this->language,
                name: $this->name,
                submitForReview: $this->submitForReview,
                sandbox: $sandbox,
                idempotencyKey: $this->idempotencyKey,
                xProfileID: $this->profileId,
            );

            $this->notifySaved();

            return $result;
        }

        $result = $this->client->templates->create(
            category: $this->category,
            channelDefinitions: $this->channelDefinitions,
            definition: $this->definition,
            language: $this->language,
            name: $this->name,
            submitForReview: $this->submitForReview,
            creationSource: $this->creationSource,
            autoCreateForSp: $this->autoCreateForSenderProfiles,
            sandbox: $sandbox,
            idempotencyKey: $this->idempotencyKey,
            xProfileID: $this->profileId,
        );

        $this->notifySaved();

        return $result;
    }
}
