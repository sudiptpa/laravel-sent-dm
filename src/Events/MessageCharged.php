<?php

declare(strict_types=1);

namespace Sujip\SentDm\Events;

use Sujip\SentDm\Webhooks\WebhookPayload;

/** Fired from the `message.charged` webhook. Read price(), currency(), segments() and chargeId(). */
final readonly class MessageCharged
{
    public function __construct(public WebhookPayload $payload) {}
}
