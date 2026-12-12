<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocalAccessTest extends TestCase
{
    public function test_local_loopback_host_and_address_are_allowed(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => '127.0.0.1:8000'])->get('/')->assertOk();
    }

    public function test_other_hosts_are_rejected_even_when_the_connection_is_local(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('http://example.com/')->assertForbidden();
    }

    public function test_remote_connection_is_rejected_even_with_a_local_forwarded_address(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.10', 'HTTP_HOST' => '127.0.0.1:8000', 'HTTP_X_FORWARDED_FOR' => '127.0.0.1'])->get('/')->assertForbidden();
    }
}
