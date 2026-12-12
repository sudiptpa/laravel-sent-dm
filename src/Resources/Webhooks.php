<?php

declare(strict_types=1);

namespace Sujip\SentDm\Resources;

use InvalidArgumentException;
use SentDm\WebhookEventsPage;
use SentDm\Webhooks\APIResponseOfWebhookEventTypesList;
use SentDm\Webhooks\APIResponseOfWebhookSecret;
use SentDm\Webhooks\APIResponseOfWebhookTest;
use SentDm\Webhooks\APIResponseWebhook;
use SentDm\Webhooks\WebhookDelivery;
use SentDm\Webhooks\WebhookResponse;
use SentDm\WebhooksPage;
use Sujip\SentDm\Builders\WebhookBuilder;
use Sujip\SentDm\Concerns\Paginatable;
use Sujip\SentDm\Support\Sandbox;

class Webhooks extends Resource
{
    use Paginatable;

    private ?string $search = null;

    private ?bool $isActive = null;

    private ?string $agentId = null;

    public function search(string $search): static
    {
        $clone = clone $this;
        $clone->search = $search;

        return $clone;
    }

    public function isActive(bool $isActive = true): static
    {
        $clone = clone $this;
        $clone->isActive = $isActive;

        return $clone;
    }

    /** Only the webhooks of one agent. */
    public function agent(string $agentId): static
    {
        $clone = clone $this;
        $clone->agentId = $this->requireId($agentId, 'agent id');

        return $clone;
    }

    /** @return WebhooksPage<WebhookResponse> */
    public function get(): WebhooksPage
    {
        return $this->client->webhooks->list(
            page: $this->page,
            pageSize: $this->pageSize,
            search: $this->search,
            isActive: $this->isActive,
            agentID: $this->agentId,
            xProfileID: $this->orgProfileId,
        );
    }

    public function find(string $id): APIResponseWebhook
    {
        $this->requireId($id);

        return $this->client->webhooks->retrieve(id: $id, xProfileID: $this->orgProfileId);
    }

    public function create(): WebhookBuilder
    {
        return new WebhookBuilder(client: $this->client, profileId: $this->orgProfileId, sandboxDefault: $this->sandbox);
    }

    public function update(string $id): WebhookBuilder
    {
        $this->requireId($id);

        return new WebhookBuilder(client: $this->client, id: $id, profileId: $this->orgProfileId, sandboxDefault: $this->sandbox);
    }

    public function delete(string $id): void
    {
        $this->requireId($id);

        $this->client->webhooks->delete(id: $id, xProfileID: $this->orgProfileId);
    }

    public function enable(string $id, ?string $idempotencyKey = null, ?bool $sandbox = null): APIResponseWebhook
    {
        $this->requireId($id);

        return $this->client->webhooks->toggleStatus(
            id: $id,
            isActive: true,
            sandbox: Sandbox::resolve($sandbox, $this->sandbox),
            idempotencyKey: $idempotencyKey,
            xProfileID: $this->orgProfileId,
        );
    }

    public function disable(string $id, ?string $idempotencyKey = null, ?bool $sandbox = null): APIResponseWebhook
    {
        $this->requireId($id);

        return $this->client->webhooks->toggleStatus(
            id: $id,
            isActive: false,
            sandbox: Sandbox::resolve($sandbox, $this->sandbox),
            idempotencyKey: $idempotencyKey,
            xProfileID: $this->orgProfileId,
        );
    }

    /**
     * rotate-secret doesn't check the webhook exists, so retrieve() runs first to fail on
     * an unknown id. Skipped when sandbox is on, since retrieve() has no sandbox mode and
     * would 404 an id that was never meant to persist.
     */
    public function rotateSecret(string $id, ?bool $sandbox = null, ?string $idempotencyKey = null): APIResponseOfWebhookSecret
    {
        $this->requireId($id);

        $sandbox = Sandbox::resolve($sandbox, $this->sandbox);

        if ($sandbox === null) {
            $this->client->webhooks->retrieve(id: $id, xProfileID: $this->orgProfileId);
        }

        return $this->client->webhooks->rotateSecret(
            id: $id,
            sandbox: $sandbox,
            idempotencyKey: $idempotencyKey,
            xProfileID: $this->orgProfileId,
        );
    }

    public function test(string $id, ?string $eventType = null, ?string $idempotencyKey = null, ?bool $sandbox = null): APIResponseOfWebhookTest
    {
        $this->requireId($id);

        if ($eventType === null) {
            throw new InvalidArgumentException('An event type is required. Pass one via the $eventType parameter.');
        }

        return $this->client->webhooks->test(
            id: $id,
            eventType: $eventType,
            sandbox: Sandbox::resolve($sandbox, $this->sandbox),
            idempotencyKey: $idempotencyKey,
            xProfileID: $this->orgProfileId,
        );
    }

    /** @return WebhookEventsPage<WebhookDelivery> */
    public function listEvents(string $id, int $page = 1, int $pageSize = 50, ?string $search = null): WebhookEventsPage
    {
        $this->requireId($id);

        return $this->client->webhooks->listEvents(
            id: $id,
            page: $page,
            pageSize: $pageSize,
            search: $search,
            xProfileID: $this->orgProfileId,
        );
    }

    public function listEventTypes(): APIResponseOfWebhookEventTypesList
    {
        return $this->cached(
            'sent.webhook.event-types',
            fn () => $this->client->webhooks->listEventTypes(xProfileID: $this->orgProfileId),
        );
    }
}
