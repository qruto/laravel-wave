<?php

namespace Qruto\Wave\Storage;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Redis\Connections\PredisConnection;
use Illuminate\Support\Collection;

use function array_keys;
use function get_object_vars;

class BroadcastEventHistoryRedisStream implements BroadcastEventHistory
{
    use InteractsWithBroadcastRedis;

    protected int $lifetime;

    public function __construct(ConfigRepository $config)
    {
        $this->connectionName = config('broadcasting.connections.redis.connection');
        $this->lifetime = $config->get('wave.resume_lifetime', 60);
    }

    public function getEventsFrom(string $id): Collection
    {
        [$timestamp, $sequence] = explode('-', $id);
        $sequence = (int) $sequence + 1;

        return collect($this->connection()->xRange(
            'broadcasted_events',
            $timestamp.'-'.$sequence,
            '+'
        ))->map(function ($event, $id) {
            $event['data'] = json_decode(
                $event['data'],
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            return new BroadcastingEvent(...['id' => $id] + $event);
        })->values();
    }

    public function lastEventTimestamp(): int
    {
        $keys = array_keys($this->connection()->xRevRange(
            'broadcasted_events',
            '-',
            '+',
            1
        ));

        return $keys === [] ? 0 : explode('-', reset($keys))[0];
    }

    public function pushEvent(BroadcastingEvent $event)
    {
        $this->removeOldEvents();

        $eventData = get_object_vars($event);
        $eventData['data'] = json_encode(
            $eventData['data'],
            JSON_THROW_ON_ERROR
        );

        $db = $this->connection();
        if ($db instanceof PredisConnection) {
            // @phpstan-ignore argument.type
            $id = $db->xAdd('broadcasted_events', $eventData, '*'); // @phpstan-ignore argument.type
        } else {
            $id = $db->xAdd('broadcasted_events', '*', $eventData);
        }

        $event->id = $id;

        return $id;
    }

    public function removeOldEvents()
    {
        // Calculate the threshold timestamp. Events older than this should be removed.
        $thresholdTimestamp = now()->subSeconds($this->lifetime)->getPreciseTimestamp(3);

        // Fetch all events up to the threshold
        $oldEvents = $this->connection()->xRange(
            'broadcasted_events',
            '-',
            $thresholdTimestamp.'-0'
        );

        if ($oldEvents === []) {
            return;
        }

        $this->connection()->xDel('broadcasted_events', array_keys($oldEvents));
    }
}
