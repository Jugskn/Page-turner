<?php

namespace App\Concerns;

trait Shardable
{
    public function getShardKey(): ?string
    {
        $column = config('database.sharding.key_column', 'publication_year');

        return isset($this->{$column}) ? (string) $this->{$column} : null;
    }

    public function shardConnection(): string
    {
        $shard = $this->getShardKey();

        if ($shard === null || ! config('database.sharding.enabled', false)) {
            return config('database.default');
        }

        $map = config('database.sharding.connections', []);

        return $map[$shard] ?? config('database.default');
    }
}
