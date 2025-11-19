<?php

namespace Tests\Feature\Listeners;

use App\Events\FirstProductScanned;
use App\Events\StandardProductScanned;
use App\Listeners\AchievementListener;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AchievementListenerTest extends TestCase
{
    /** @test */
    public function it_is_correctly_registered_for_product_scan_events(): void
    {
        Event::fake();

        Event::assertListening(
            \App\Events\StandardProductScanned::class,
            \App\Listeners\AchievementListener::class
        );

        Event::assertListening(
            \App\Events\FirstProductScanned::class,
            \App\Listeners\AchievementListener::class
        );
    }
}