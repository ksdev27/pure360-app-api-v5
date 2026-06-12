<?php

namespace Tests\Unit;

use App\Exceptions\ApiException;
use App\Services\Admin\AdminClientLookupService;
use App\Support\ErrorCode;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminClientLookupServiceTest extends TestCase
{
    private AdminClientLookupService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AdminClientLookupService;
    }

    #[Test]
    public function check_existing_requires_email_or_contact_no(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionCode(ErrorCode::MISSING_PARAMETERS);

        $this->service->checkExisting([]);
    }

    #[Test]
    public function zoom_account_isbind_requires_fields(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionCode(ErrorCode::MISSING_PARAMETERS);

        $this->service->zoomAccountIsBound(['region_id' => 1]);
    }
}
