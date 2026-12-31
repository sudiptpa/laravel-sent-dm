<?php

declare(strict_types=1);

namespace Sujip\SentDm\Facades;

use Illuminate\Support\Facades\Facade;
use SentDm\Me\APIResponseOfAccount;
use SentDm\Numbers\APIResponseOfNumberLookupResult;
use Sujip\SentDm\Messages\SentMessage;
use Sujip\SentDm\Resources\Account;
use Sujip\SentDm\Resources\Calls;
use Sujip\SentDm\Resources\Channels;
use Sujip\SentDm\Resources\Compliance;
use Sujip\SentDm\Resources\Contacts;
use Sujip\SentDm\Resources\Conversations;
use Sujip\SentDm\Resources\Messages;
use Sujip\SentDm\Resources\Numbers;
use Sujip\SentDm\Resources\Profiles;
use Sujip\SentDm\Resources\SenderProfiles;
use Sujip\SentDm\Resources\Templates;
use Sujip\SentDm\Resources\Users;
use Sujip\SentDm\Resources\Webhooks;
use Sujip\SentDm\Sent as SentDriver;
use Sujip\SentDm\SentBulkDispatcher;
use Sujip\SentDm\SentFake;
use Sujip\SentDm\SentManager;

/**
 * @method static SentDriver connection(?string $name = null)
 *
 * // Messaging
 * @method static SentMessage to(string $recipient)
 * @method static SentBulkDispatcher bulk(array<int, string> $recipients)
 * @method static mixed send(SentMessage $message)
 * @method static void dispatch(SentMessage $message)
 *
 * // Account
 * @method static APIResponseOfAccount account()
 * @method static Account me()
 *
 * // Number lookup
 * @method static APIResponseOfNumberLookupResult lookup(string $phoneNumber)
 * @method static Numbers numbers()
 *
 * // Resources
 * @method static Messages messages()
 * @method static Contacts contacts()
 * @method static Conversations conversations()
 * @method static Calls calls()
 * @method static Templates templates()
 * @method static Webhooks webhooks()
 * @method static Profiles profiles()
 * @method static SenderProfiles senderProfiles()
 * @method static Channels channels()
 * @method static Compliance compliance()
 * @method static Users users()
 *
 * // Testing
 * @method static SentFake fake()
 * @method static void assertSent(callable $callback)
 * @method static void assertSentTo(string $recipient, ?callable $callback = null)
 * @method static void assertSentWithTemplate(string $name, ?callable $callback = null)
 * @method static void assertSentOnChannel(string $channel, ?callable $callback = null)
 * @method static void assertQueuedOnChannel(string $channel, ?callable $callback = null)
 * @method static void assertSentUsingProfile(string $profileId, ?callable $callback = null)
 * @method static void assertQueuedUsingProfile(string $profileId, ?callable $callback = null)
 * @method static void assertSentWithSandbox(bool $sandbox = true, ?callable $callback = null)
 * @method static void assertSentWithIdempotencyKey(string $key, ?callable $callback = null)
 * @method static void assertSentWithAgent(string $agentId, ?callable $callback = null)
 * @method static void assertSentCount(int $count)
 * @method static void assertNothingSent()
 * @method static void assertQueued(callable $callback)
 * @method static void assertQueuedTo(string $recipient, ?callable $callback = null)
 * @method static void assertQueuedCount(int $count)
 * @method static void assertNothingQueued()
 *
 * @see SentManager
 */
class Sent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SentManager::class;
    }

    public static function fake(): SentFake
    {
        $fake = new SentFake;

        static::swap($fake);

        return $fake;
    }
}
