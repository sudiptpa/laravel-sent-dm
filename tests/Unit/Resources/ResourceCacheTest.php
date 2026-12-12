<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use SentDm\Client;
use Sujip\SentDm\Resources\Resource;

function cachingResource(Repository $store, bool $enabled = true): object
{
    return new class(new Client(apiKey: 'test'), $store, $enabled) extends Resource
    {
        public function remember(Closure $callback): mixed
        {
            return $this->cached('sent.thing.1', $callback);
        }

        public function read(): mixed
        {
            return $this->readCached('sent.thing.1');
        }

        public function drop(): void
        {
            $this->forget('sent.thing.1');
        }
    };
}

function missingObject(): object
{
    return unserialize('O:7:"Missing":0:{}');
}

function buried(mixed $value, int $levels): mixed
{
    for ($i = 0; $i < $levels; $i++) {
        $value = [$value];
    }

    return $value;
}

it('leaves the store alone when caching is off', function () {
    $store = new Repository(new ArrayStore);
    cachingResource($store)->remember(fn () => 'kept');
    $off = cachingResource($store, enabled: false);

    expect($off->remember(fn () => 'fresh'))->toBe('fresh')
        ->and($off->read())->toBeNull();

    $off->drop();

    expect(cachingResource($store)->read())->toBe('kept');
});

it('fetches again when the cached value cannot be restored', function (Closure $value) {
    $resource = cachingResource(new Repository(new ArrayStore));
    $resource->remember(fn () => $value());

    expect($resource->read())->toBeNull()
        ->and($resource->remember(fn () => 'fresh'))->toBe('fresh')
        ->and($resource->read())->toBe('fresh');
})->with([
    'object' => [fn () => missingObject()],
    'inside an array' => [fn () => ['a' => missingObject()]],
    'inside an object' => [fn () => (object) ['a' => missingObject()]],
    'at the deepest level checked' => [fn () => buried(missingObject(), 20)],
]);

it('stops looking past twenty levels', function (Closure $value) {
    $resource = cachingResource(new Repository(new ArrayStore));
    $resource->remember(fn () => $value());

    expect($resource->read())->not->toBeNull();
})->with([
    'arrays' => [fn () => buried(missingObject(), 21)],
    'objects' => [function () {
        $value = missingObject();

        for ($i = 0; $i < 21; $i++) {
            $value = (object) ['a' => $value];
        }

        return $value;
    }],
]);
