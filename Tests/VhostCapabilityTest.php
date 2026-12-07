<?php

namespace App\Apps\CmsproVhost\Tests;

use App\Apps\CmsproVhost\Services\VhostApiClient;
use App\Apps\CmsproVhost\Services\VhostCapability;
use PHPUnit\Framework\TestCase;

class VhostCapabilityTest extends TestCase
{
    public function testDescriptorDeclaresCmsProPcDriver(): void
    {
        $descriptor = VhostCapability::descriptor();

        $this->assertSame('cmspropc', $descriptor['panel_name']);
        $this->assertSame('windows', $descriptor['panel_os']);
        $this->assertSame('http://127.0.0.1:9502', $descriptor['default_api_url']);
        $this->assertSame(VhostApiClient::class, $descriptor['client']);
    }

    public function testEndpointsCoverCoreLifecycle(): void
    {
        $endpoints = VhostCapability::ENDPOINTS;

        foreach (['siteAdd', 'siteDelete', 'siteStart', 'siteStop', 'databaseAdd', 'filesUnzip', 'ping'] as $key) {
            $this->assertArrayHasKey($key, $endpoints);
            $this->assertStringStartsWith('/host/v1/', $endpoints[$key]);
        }
    }

    public function testClientCanBeBuiltFromPanelNode(): void
    {
        $panel = new \stdClass();
        $panel->api_url = 'http://127.0.0.1:9502';
        $panel->api_sk = 'test-api-key';

        $this->assertInstanceOf(VhostApiClient::class, VhostCapability::client($panel));
    }
}
