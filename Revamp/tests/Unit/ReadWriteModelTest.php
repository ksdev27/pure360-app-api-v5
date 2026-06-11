<?php

namespace Tests\Unit;

use App\Models\General\Region;
use App\Models\LegacyUser;
use App\Models\Pure360\ClassBooking;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReadWriteModelTest extends TestCase
{
    #[Test]
    public function default_query_uses_read_connection(): void
    {
        $this->assertSame('pure360_ro', ClassBooking::query()->getConnection()->getName());
        $this->assertSame('general_ro', Region::query()->getConnection()->getName());
        $this->assertSame('pure360_ro', LegacyUser::query()->getConnection()->getName());
    }

    #[Test]
    public function on_write_uses_write_connection(): void
    {
        $this->assertSame('pure360', ClassBooking::onWrite()->getConnection()->getName());
        $this->assertSame('general', Region::onWrite()->getConnection()->getName());
        $this->assertSame('pure360', LegacyUser::onWrite()->getConnection()->getName());
    }

    #[Test]
    public function on_read_is_explicit_read_connection(): void
    {
        $this->assertSame('pure360_ro', ClassBooking::onRead()->getConnection()->getName());
    }

    #[Test]
    public function instance_can_switch_between_read_and_write(): void
    {
        $model = ClassBooking::useReadConnection();

        $this->assertTrue($model->isReadConnection());
        $this->assertSame('pure360_ro', $model->getConnectionName());

        $model->useWrite();
        $this->assertTrue($model->isWriteConnection());
        $this->assertSame('pure360', $model->getConnectionName());

        $model->useRead();
        $this->assertTrue($model->isReadConnection());
        $this->assertSame('pure360_ro', $model->getConnectionName());
    }

    #[Test]
    public function use_read_and_use_write_connection_factory_methods(): void
    {
        $read = Region::useReadConnection();
        $write = Region::useWriteConnection();

        $this->assertTrue($read->isReadConnection());
        $this->assertTrue($write->isWriteConnection());
    }

    #[Test]
    public function new_instance_defaults_to_read_connection(): void
    {
        $model = new ClassBooking;

        $this->assertTrue($model->isReadConnection());
    }

    #[Test]
    public function save_switches_to_write_connection(): void
    {
        $model = ClassBooking::useReadConnection();
        $model->exists = true;

        try {
            $model->save();
        } catch (\Throwable) {
            // DB may be unavailable in unit tests; we only assert connection switch.
        }

        $this->assertTrue($model->isWriteConnection());
    }
}
