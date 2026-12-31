<?php

declare(strict_types=1);

namespace Sujip\SentDm;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Sujip\SentDm\Contracts\SentDriverInterface;
use Sujip\SentDm\Messages\SentMessage;

class SentBulkDispatcher
{
    private SentMessage $template;

    /** @param array<int, string> $recipients */
    public function __construct(
        private readonly SentDriverInterface $manager,
        private readonly array $recipients,
        private readonly ?string $connection = null,
    ) {
        $this->template = SentMessage::create();
    }

    public function message(string $content): static
    {
        $clone = clone $this;
        $clone->template = $this->template->message($content);

        return $clone;
    }

    public function template(string $name, ?string $id = null): static
    {
        $clone = clone $this;
        $clone->template = $this->template->template($name, $id);

        return $clone;
    }

    public function templateSlug(string $slug): static
    {
        $clone = clone $this;
        $clone->template = $this->template->templateSlug($slug);

        return $clone;
    }

    /** @param array<string, string> $data */
    public function with(array $data): static
    {
        $clone = clone $this;
        $clone->template = $this->template->with($data);

        return $clone;
    }

    /** @param  string|list<string>  $channel */
    public function channel(string|array $channel): static
    {
        $clone = clone $this;
        $clone->template = $this->template->channel($channel);

        return $clone;
    }

    /**
     * @param  array<string, list<array{country?: string|null, from?: list<string>|null, strategy?: string|null}>>  $channels
     */
    public function channels(array $channels): static
    {
        $clone = clone $this;
        $clone->template = $this->template->channels($channels);

        return $clone;
    }

    /** @param  list<string>  $urls */
    public function mediaUrls(array $urls): static
    {
        $clone = clone $this;
        $clone->template = $this->template->mediaUrls($urls);

        return $clone;
    }

    public function scheduledAt(DateTimeInterface|string $scheduledAt): static
    {
        $clone = clone $this;
        $clone->template = $this->template->scheduledAt($scheduledAt);

        return $clone;
    }

    public function subject(string $subject): static
    {
        $clone = clone $this;
        $clone->template = $this->template->subject($subject);

        return $clone;
    }

    public function usingProfile(string $profileId): static
    {
        $clone = clone $this;
        $clone->template = $this->template->usingProfile($profileId);

        return $clone;
    }

    public function tenant(string $tenant): static
    {
        $clone = clone $this;
        $clone->template = $this->template->tenant($tenant);

        return $clone;
    }

    public function agentId(string $agentId): static
    {
        $clone = clone $this;
        $clone->template = $this->template->agentId($agentId);

        return $clone;
    }

    /**
     * 1-255 alphanumeric characters, hyphens, or underscores. Each recipient's send still
     * gets its own key derived from this one, so a retry of the whole batch dedupes per
     * recipient instead of every recipient colliding on the same key.
     */
    public function idempotencyKey(string $key): static
    {
        $clone = clone $this;
        $clone->template = $this->template->idempotencyKey($key);

        return $clone;
    }

    public function sandbox(bool $sandbox = true): static
    {
        $clone = clone $this;
        $clone->template = $this->template->sandbox($sandbox);

        return $clone;
    }

    public function for(Model $model): static
    {
        $clone = clone $this;
        $clone->template = $this->template->for($model);

        return $clone;
    }

    public function dispatch(): void
    {
        if (empty($this->recipients)) {
            throw new InvalidArgumentException('SentBulkDispatcher requires at least one recipient.');
        }

        $this->manager->dispatchBulk($this->recipients, $this->template, $this->connection);
    }
}
