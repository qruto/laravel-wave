<?php

namespace Qruto\Wave\Storage;

use Illuminate\Contracts\Redis\Connection;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Redis\Connections\PredisConnection;
use Illuminate\Support\Facades\Redis;
use UnitEnum;

trait InteractsWithBroadcastRedis
{
    private string|UnitEnum|null $connectionName;

    /** @var PhpRedisConnection|PredisConnection|null */
    private ?Connection $db = null;

    /** @return PhpRedisConnection|PredisConnection */
    private function connection(): Connection
    {
        if ($this->db === null) {
            /** @var PhpRedisConnection|PredisConnection $connection */
            $connection = Redis::connection($this->connectionName);
            $this->db = $connection;
        }

        return $this->db;
    }
}
