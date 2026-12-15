<?php

declare(strict_types=1);

use Sujip\SentDm\Sent;

it('refuses an empty id before it reaches the collection route', function (Closure $resource, string $method) {
    $target = $resource(sentApi());
    $arguments = [];

    foreach ((new ReflectionMethod($target, $method))->getParameters() as $index => $parameter) {
        if ($parameter->isOptional()) {
            break;
        }

        $arguments[] = $index === 0 ? ' ' : match ((string) $parameter->getType()) {
            'bool' => true,
            'array' => [],
            default => 'value',
        };
    }

    expect(fn () => $target->{$method}(...$arguments))->toThrow(InvalidArgumentException::class, 'cannot be empty');
})->with(function () {
    $resources = [
        'calls' => [fn (Sent $sent) => $sent->calls(), ['retrieve', 'hangup', 'listRecordings', 'record', 'participants']],
        'participants' => [fn (Sent $sent) => $sent->calls()->participants('call_1'), ['update', 'remove']],
        'campaigns' => [fn (Sent $sent) => $sent->profiles()->campaigns('profile_1'), ['update', 'delete']],
        'contacts' => [fn (Sent $sent) => $sent->contacts(), ['find', 'update', 'delete', 'messageSummary']],
        'conversations' => [fn (Sent $sent) => $sent->conversations(), ['messages']],
        'profiles' => [fn (Sent $sent) => $sent->profiles(), ['find', 'update', 'complete', 'campaigns', 'delete']],
        'templates' => [fn (Sent $sent) => $sent->templates(), ['update', 'find', 'delete']],
        'users' => [fn (Sent $sent) => $sent->users(), ['find', 'updateRole', 'remove']],
        'voice agents' => [fn (Sent $sent) => $sent->voiceAgents(), ['find', 'update', 'delete', 'rotateSecret']],
        'webhooks' => [fn (Sent $sent) => $sent->webhooks(), ['find', 'update', 'delete', 'enable', 'disable', 'rotateSecret', 'test', 'listEvents']],
    ];

    foreach ($resources as $name => [$resource, $methods]) {
        foreach ($methods as $method) {
            yield "{$name} {$method}" => [$resource, $method];
        }
    }
});
