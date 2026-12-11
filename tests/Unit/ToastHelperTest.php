<?php

namespace Tests\Unit;

use Tests\TestCase;

class ToastHelperTest extends TestCase
{
    public function test_it_flashes_the_message_and_its_type(): void
    {
        toast('Saved', 'success');

        $this->assertSame(['message' => 'Saved', 'type' => 'success'], session('toast'));
    }

    public function test_the_type_defaults_to_success(): void
    {
        toast('Done');
        $this->assertSame('success', session('toast.type'));

        toast('Done', null);
        $this->assertSame('success', session('toast.type'));
    }

    public function test_a_newer_message_replaces_the_older_one(): void
    {
        toast('First', 'info');
        toast('Second', 'error');

        $this->assertSame(['message' => 'Second', 'type' => 'error'], session('toast'));
    }
}
