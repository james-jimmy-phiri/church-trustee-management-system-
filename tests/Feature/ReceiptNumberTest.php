<?php

namespace Tests\Feature;

use App\Services\ReceiptNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_numbers_are_sequential_and_never_reused(): void
    {
        $service = app(ReceiptNumberService::class);

        $first = $service->next('EN-PLG', 2026);
        $second = $service->next('EN-PLG', 2026);

        $this->assertSame('EN-PLG-2026-00001', $first);
        $this->assertSame('EN-PLG-2026-00002', $second);
    }
}
