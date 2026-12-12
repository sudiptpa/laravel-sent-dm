<?php

declare(strict_types=1);

namespace Sujip\SentDm\Resources;

use SentDm\Profiles\APIResponseOfProfileDetail;
use SentDm\Profiles\APIResponseOfProfilesList;
use Sujip\SentDm\Builders\ProfileBuilder;
use Sujip\SentDm\Support\Sandbox;

/**
 * @deprecated Sent.dm deprecated the `profiles` sub-service in its August 2026 platform
 * changelog. `Sent::senderProfiles()` is the supported replacement. Still fully
 * functional, no removal version set.
 */
class Profiles extends Resource
{
    public function get(): APIResponseOfProfilesList
    {
        return $this->cached(
            'sent.profiles.all',
            fn () => $this->client->profiles->list(xProfileID: $this->orgProfileId),
        );
    }

    public function find(string $id): APIResponseOfProfileDetail
    {
        $this->requireId($id);

        return $this->client->profiles->retrieve(profileID: $id, xProfileID: $this->orgProfileId);
    }

    public function create(): ProfileBuilder
    {
        return new ProfileBuilder(
            client: $this->client,
            profileId: $this->orgProfileId,
            onSaved: fn () => $this->forget('sent.profiles.all'),
            sandboxDefault: $this->sandbox,
        );
    }

    public function update(string $id): ProfileBuilder
    {
        $this->requireId($id);

        return new ProfileBuilder(
            client: $this->client,
            id: $id,
            profileId: $this->orgProfileId,
            onSaved: fn () => $this->forget('sent.profiles.all'),
            sandboxDefault: $this->sandbox,
        );
    }

    public function complete(string $profileId, string $webHookUrl, ?string $idempotencyKey = null, ?bool $sandbox = null): mixed
    {
        $this->requireId($profileId, 'profile id');

        $resolvedSandbox = Sandbox::resolve($sandbox, $this->sandbox);

        $params = ['webHookURL' => $webHookUrl];

        if ($resolvedSandbox !== null) {
            $params['sandbox'] = $resolvedSandbox;
        }

        if ($idempotencyKey !== null) {
            $params['idempotencyKey'] = $idempotencyKey;
        }

        if ($this->orgProfileId !== null) {
            $params['xProfileID'] = $this->orgProfileId;
        }

        $response = $this->client->profiles->raw->complete($profileId, params: $params);

        return $response->getStatusCode() === 204 ? null : $response->parse();
    }

    public function campaigns(string $profileId): Campaigns
    {
        $this->requireId($profileId, 'profile id');

        $campaigns = new Campaigns($this->client, $profileId, $this->cache, $this->cacheEnabled, $this->cacheTtl, $this->sandbox, $this->connectionName);

        return $this->orgProfileId !== null ? $campaigns->profile($this->orgProfileId) : $campaigns;
    }

    public function delete(string $id, ?bool $sandbox = null): void
    {
        $this->requireId($id);

        $this->client->profiles->delete(
            profileID: $id,
            sandbox: Sandbox::resolve($sandbox, $this->sandbox),
            xProfileID: $this->orgProfileId,
        );
        $this->forget('sent.profiles.all');
    }
}
