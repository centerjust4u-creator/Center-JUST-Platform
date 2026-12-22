<?php

namespace Tests\Feature;

use Tests\TestCase;

class ScheduleTest extends TestCase
{
    public function test_background_work_only_runs_with_the_secret(): void
    {
        $this->get('/internal/schedule', ['Authorization' => 'Bearer '])->assertNotFound();

        config(['services.cron.secret' => 'test-secret']);
        $this->get('/internal/schedule')->assertNotFound();
        $this->get('/internal/schedule', ['Authorization' => 'Bearer wrong'])->assertNotFound();
        $this->get('/internal/schedule', ['Authorization' => 'Bearer test-secret'])->assertNoContent();
    }
}
