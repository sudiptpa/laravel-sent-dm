<?php

declare(strict_types=1);

namespace Sujip\SentDm\Resources;

use Illuminate\Support\Str;
use InvalidArgumentException;
use SentDm\ConversationsPage;
use SentDm\Messages\Message;
use Sujip\SentDm\Concerns\Paginatable;

class Conversations extends Resource
{
    use Paginatable;

    /** Fixed namespace from https://docs.sent.dm/reference/two-way-messaging#conversation-ids */
    private const ID_NAMESPACE = '9f4e6a2c-0b1d-4c3e-8a5f-2d7e6c1b0a99';

    /** @return ConversationsPage<Message> */
    public function get(): ConversationsPage
    {
        return $this->client->conversations->list(
            page: $this->page,
            pageSize: $this->pageSize,
            xProfileID: $this->orgProfileId,
        );
    }

    /** @return ConversationsPage<Message> */
    public function messages(string $id): ConversationsPage
    {
        $this->requireId($id);

        return $this->client->conversations->listMessages(
            id: $id,
            page: $this->page,
            pageSize: $this->pageSize,
            xProfileID: $this->orgProfileId,
        );
    }

    /**
     * The API takes a conversation id but never returns one. It is a version 5 UUID of the customer id
     * and contact id, both found on every message.
     */
    public function idFor(string $customerId, string $contactId): string
    {
        foreach (['customer id' => $customerId, 'contact id' => $contactId] as $label => $id) {
            if (! Str::isUuid($id)) {
                throw new InvalidArgumentException("The {$label} must be a UUID.");
            }
        }

        $hash = sha1((string) hex2bin(str_replace('-', '', self::ID_NAMESPACE)).strtolower("{$customerId}:{$contactId}"));

        return sprintf(
            '%s-%s-5%s-%x%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 13, 3),
            (int) hexdec($hash[16]) & 0x3 | 0x8,
            substr($hash, 17, 3),
            substr($hash, 20, 12),
        );
    }
}
