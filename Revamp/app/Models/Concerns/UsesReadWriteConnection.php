<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Default queries use the read replica; writes use the write endpoint.
 * Instances can switch connection via useRead() / useWrite().
 *
 * @property static string $readConnection
 * @property static string $writeConnection
 *
 * @mixin Model
 */
trait UsesReadWriteConnection
{
    public static function readConnection(): string
    {
        return static::$readConnection;
    }

    public static function writeConnection(): string
    {
        return static::$writeConnection;
    }

    public static function onRead(): Builder
    {
        return static::useReadConnection()->newQuery();
    }

    public static function onWrite(): Builder
    {
        return static::useWriteConnection()->newQuery();
    }

    public static function query(): Builder
    {
        return static::onRead();
    }

    /**
     * New model instance bound to the read connection.
     */
    public static function useReadConnection(): static
    {
        return (new static)->useRead();
    }

    /**
     * New model instance bound to the write connection.
     */
    public static function useWriteConnection(): static
    {
        return (new static)->useWrite();
    }

    /**
     * Switch this instance to the read connection.
     */
    public function useRead(): static
    {
        return $this->setConnection(static::readConnection());
    }

    /**
     * Switch this instance to the write connection.
     */
    public function useWrite(): static
    {
        return $this->setConnection(static::writeConnection());
    }

    public function isReadConnection(): bool
    {
        return $this->getConnectionName() === static::readConnection();
    }

    public function isWriteConnection(): bool
    {
        return $this->getConnectionName() === static::writeConnection();
    }

    public function getConnectionName(): ?string
    {
        return $this->connection ?? static::readConnection();
    }

    public function save(array $options = []): bool
    {
        $this->useWrite();

        return parent::save($options);
    }

    public function delete(): ?bool
    {
        $this->useWrite();

        return parent::delete();
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        $this->useWrite();

        return parent::update($attributes, $options);
    }

    public function fresh($with = [])
    {
        $this->useRead();

        return parent::fresh($with);
    }

    public function refresh()
    {
        $this->useRead();

        return parent::refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function newInstance($attributes = [], $exists = false): static
    {
        /** @var static $instance */
        $instance = parent::newInstance($attributes, $exists);
        $instance->useRead();

        return $instance;
    }
}
