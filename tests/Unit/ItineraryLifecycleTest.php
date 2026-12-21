<?php

namespace Tests\Unit;

use App\Models\Itinerary;
use Tests\TestCase;

class ItineraryLifecycleTest extends TestCase
{
    public function test_create_and_duplicate_use_a_supported_draft_status(): void
    {
        $controllerSource = file_get_contents(app_path('Http/Controllers/Admin/ItineraryController.php'));

        $this->assertNotFalse($controllerSource);
        $this->assertSame('draft', Itinerary::STATUS_DRAFT);
        $this->assertContains(Itinerary::STATUS_DRAFT, Itinerary::STATUS_OPTIONS);
        $this->assertStringNotContainsString('Itinerary::STATUS_PENDING', $controllerSource);
        $this->assertTrue(Itinerary::canTransition(Itinerary::STATUS_DRAFT, Itinerary::STATUS_IN_REVIEW));
    }
}
