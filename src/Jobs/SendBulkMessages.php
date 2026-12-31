<?php

declare(strict_types=1);

namespace Sujip\SentDm\Jobs;

use Illuminate\Bus\Dispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Sujip\SentDm\Events\MessageFailed;
use Sujip\SentDm\Messages\SentMessage;

class SendBulkMessages implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @param array<int, string> $recipients */
    public function __construct(
        private readonly array $recipients,
        private readonly SentMessage $template,
        private readonly ?string $sentConnection = null,
    ) {
        $queueConnection = config('sent.queue.connection');
        $name = config('sent.queue.name', 'default');
        $tries = config('sent.queue.tries', 3);

        $this->onConnection(is_string($queueConnection) ? $queueConnection : null);
        $this->onQueue(is_string($name) ? $name : 'default');
        $this->tries = is_numeric($tries) ? max(1, (int) $tries) : 3;
        $this->afterCommit();
    }

    public function handle(Dispatcher $bus): void
    {
        $key = $this->template->getIdempotencyKey();

        $jobs = array_map(
            fn (string $recipient) => new SendSentMessage($this->messageFor($recipient, $key), $this->sentConnection),
            $this->recipients,
        );

        $bus->batch($jobs)
            ->allowFailures()
            ->dispatch();
    }

    private function messageFor(string $recipient, ?string $key): SentMessage
    {
        $message = $this->template->to($recipient);

        // A single idempotency key shared across every recipient would make the API
        // return recipient one's cached response to everyone else. Deriving a
        // per-recipient key keeps a retry of the whole batch idempotent per recipient.
        return $key === null ? $message : $message->idempotencyKey(hash('sha256', $key.'|'.$recipient));
    }

    public function failed(\Throwable $exception): void
    {
        event(new MessageFailed(null, $exception));
    }
}
