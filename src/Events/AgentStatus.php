<?php

declare(strict_types=1);

namespace Sujip\SentDm\Events;

use Sujip\SentDm\Webhooks\WebhookPayload;

/** Fired from the `agent.status` webhook. A Sent agent went live, or was paused, stopped, archived or deleted. */
final readonly class AgentStatus
{
    public function __construct(public WebhookPayload $payload) {}
}
