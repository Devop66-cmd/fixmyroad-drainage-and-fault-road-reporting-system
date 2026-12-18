<?php

namespace Tests\Unit;

use App\Support\Portal;
use PHPUnit\Framework\TestCase;

class PortalPermissionsTest extends TestCase
{
    public function test_supervisors_can_save_sla_settings_but_page_moderators_cannot(): void
    {
        $this->assertTrue(Portal::actionAllowed('Supervisor', 'save_sla_settings'));
        $this->assertFalse(Portal::actionAllowed('Page Moderator', 'save_sla_settings'));
    }
}
