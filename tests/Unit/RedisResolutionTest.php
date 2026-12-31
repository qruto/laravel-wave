<?php

use Illuminate\Support\Facades\Redis;
use Qruto\Wave\Storage\BroadcastEventHistory;
use Qruto\Wave\Storage\PresenceChannelUsersRepository;

it('resolves storage without connecting to Redis', function (string $storage) {
    Redis::shouldReceive('connection')->never();

    expect(app($storage))->toBeInstanceOf($storage);
})->with([BroadcastEventHistory::class, PresenceChannelUsersRepository::class]);

it('opens the configured connection once on first use', function (string $storage, Closure $read) {
    config(['broadcasting.connections.redis.connection' => 'wave']);
    $connection = app('redis');
    Redis::shouldReceive('connection')->once()->with('wave')->andReturn($connection);

    $repository = app($storage);
    $read($repository);
    $read($repository);
})->with([
    'history' => [BroadcastEventHistory::class, fn ($history) => $history->lastEventTimestamp()],
    'presence' => [PresenceChannelUsersRepository::class, fn ($presence) => $presence->getUsers('presence-test')],
]);
