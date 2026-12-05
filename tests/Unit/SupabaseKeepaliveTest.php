<?php

namespace Tests\Unit;

use Tests\TestCase;

class SupabaseKeepaliveTest extends TestCase
{
    public function test_it_runs_a_database_query_when_called_with_the_cron_secret(): void
    {
        config(['services.vercel.cron_secret' => 'test-cron-secret']);

        $this->withToken('test-cron-secret')
            ->getJson('/api/supabase-keepalive')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_it_rejects_calls_without_the_configured_cron_secret(): void
    {
        config(['services.vercel.cron_secret' => 'test-cron-secret']);

        $this->getJson('/api/supabase-keepalive')
            ->assertForbidden();
    }
}
