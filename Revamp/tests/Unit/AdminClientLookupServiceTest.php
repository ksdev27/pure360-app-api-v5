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
        try {
            $this->service->checkExisting([]);
            $this->fail('Expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(ErrorCode::MISSING_PARAMETERS, $e->errorCode);
        }
    }

    #[Test]
    public function zoom_account_isbind_requires_fields(): void
    {
        try {
            $this->service->zoomAccountIsBound(['region_id' => 1]);
            $this->fail('Expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(ErrorCode::MISSING_PARAMETERS, $e->errorCode);
        }
    }
}
