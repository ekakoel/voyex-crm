<?php

namespace Tests\Unit;

use Tests\TestCase;

class HostingerRootHtaccessTest extends TestCase
{
    public function test_hostinger_project_root_protects_source_and_routes_requests_to_public(): void
    {
        $rules = file_get_contents(base_path('.htaccess'));

        $this->assertNotFalse($rules);
        $this->assertStringContainsString('RewriteRule (^|/)\.(?!well-known', $rules);
        $this->assertStringContainsString('app|bootstrap|config|database|docs|lang|resources|routes', $rules);
        $this->assertStringContainsString('RewriteRule ^storage/?(.*)$ public/storage/$1 [L]', $rules);
        $this->assertStringContainsString('composer\.(?:json|lock)', $rules);
        $this->assertStringContainsString('RewriteRule ^(.*)$ public/$1 [L]', $rules);
    }
}
