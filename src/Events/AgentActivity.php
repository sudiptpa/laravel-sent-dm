<?php

declare(strict_types=1);

namespace Sujip\SentDm\Events;

use Sujip\SentDm\Webhooks\WebhookPayload;

/** Fired from the `agent.activity` webhook. Something a Sent agent did, such as messaging or calling. */
final readonly class AgentActivity
{
    public function __construct(public WebhookPayload $payload) {}
}
