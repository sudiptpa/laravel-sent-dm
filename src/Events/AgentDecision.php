<?php

declare(strict_types=1);

namespace Sujip\SentDm\Events;

use Sujip\SentDm\Webhooks\WebhookPayload;

/** Fired from the `agent.decision` webhook. A decision an agent waits on changed state. */
final readonly class AgentDecision
{
    public function __construct(public WebhookPayload $payload) {}
}
