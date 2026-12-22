<?php

declare(strict_types=1);

namespace Sujip\SentDm\Resources;

use DateTimeInterface;
use InvalidArgumentException;
use SentDm\CallsPage;
use SentDm\Voice\Calls\APIResponseOfCall;
use SentDm\Voice\Calls\APIResponseOfCallRecordings;
use SentDm\Voice\Calls\Call;
use Sujip\SentDm\Concerns\Paginatable;
use Sujip\SentDm\Support\Sandbox;

class Calls extends Resource
{
    use Paginatable;

    private ?string $direction = null;

    private ?DateTimeInterface $from = null;

    private ?DateTimeInterface $to = null;

    private ?string $number = null;

    private ?string $status = null;

    private ?string $mode = null;

    private ?string $agentId = null;

    public function direction(string $direction): static
    {
        $clone = clone $this;
        $clone->direction = $direction;

        return $clone;
    }

    public function mode(string $mode): static
    {
        $clone = clone $this;
        $clone->mode = $mode;

        return $clone;
    }

    public function agentId(string $agentId): static
    {
        $clone = clone $this;
        $clone->agentId = $agentId;

        return $clone;
    }

    public function from(DateTimeInterface $from): static
    {
        $clone = clone $this;
        $clone->from = $from;

        return $clone;
    }

    public function to(DateTimeInterface $to): static
    {
        $clone = clone $this;
        $clone->to = $to;

        return $clone;
    }

    public function number(string $number): static
    {
        $clone = clone $this;
        $clone->number = $number;

        return $clone;
    }

    public function status(string $status): static
    {
        $clone = clone $this;
        $clone->status = $status;

        return $clone;
    }

    /** @return CallsPage<Call> */
    public function get(): CallsPage
    {
        return $this->client->voice->calls->list(
            agentID: $this->agentId,
            direction: $this->direction,
            from: $this->from,
            mode: $this->mode,
            number: $this->number,
            page: $this->page,
            pageSize: $this->pageSize,
            status: $this->status,
            to: $this->to,
            xProfileID: $this->orgProfileId,
        );
    }

    public function retrieve(string $id): APIResponseOfCall
    {
        $this->requireId($id);

        return $this->client->voice->calls->retrieve(id: $id, xProfileID: $this->orgProfileId);
    }

    public function hangup(string $id, ?bool $sandbox = null, ?string $idempotencyKey = null): mixed
    {
        $this->requireId($id);

        return $this->client->voice->calls->hangup(
            id: $id,
            sandbox: Sandbox::resolve($sandbox, $this->sandbox),
            idempotencyKey: $idempotencyKey,
            xProfileID: $this->orgProfileId,
        );
    }

    public function listRecordings(string $id): APIResponseOfCallRecordings
    {
        $this->requireId($id);

        return $this->client->voice->calls->listRecordings(id: $id, xProfileID: $this->orgProfileId);
    }

    public function record(string $id, string $action, ?bool $sandbox = null, ?string $idempotencyKey = null): mixed
    {
        $this->requireId($id);

        if (! in_array($action, ['start', 'stop'], true)) {
            throw new InvalidArgumentException('record() action must be start or stop.');
        }

        return $this->client->voice->calls->record(
            id: $id,
            action: $action,
            sandbox: Sandbox::resolve($sandbox, $this->sandbox),
            idempotencyKey: $idempotencyKey,
            xProfileID: $this->orgProfileId,
        );
    }

    public function participants(string $callId): CallParticipants
    {
        $this->requireId($callId, 'call id');

        $participants = new CallParticipants($this->client, $callId, $this->cache, $this->cacheEnabled, $this->cacheTtl, $this->sandbox, $this->connectionName);

        return $this->orgProfileId !== null ? $participants->profile($this->orgProfileId) : $participants;
    }
}
