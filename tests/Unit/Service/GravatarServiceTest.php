<?php

namespace App\Tests\Unit\Service;

use App\Service\GravatarService;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
class GravatarServiceTest extends TestCase
{
    public function testTheUrlHashesTheTrimmedLowercasedEmail(): void
    {
        $service = new GravatarService();

        $this->assertSame(
            'https://secure.gravatar.com/avatar/' . md5('someone@example.org') . '?s=80&r=g',
            $service->getUrl("  SomeOne@Example.ORG \n")
        );
    }

    public function testTheConfiguredDefaultsAreApplied(): void
    {
        $service = new GravatarService(80, 'g', 'robohash');

        $this->assertSame(
            'https://secure.gravatar.com/avatar/' . md5('a@b.c') . '?s=80&r=g&d=robohash',
            $service->getUrl('a@b.c')
        );
    }

    public function testTheArgumentsOverrideTheDefaults(): void
    {
        $service = new GravatarService(80, 'g', 'robohash');

        $this->assertSame(
            'https://secure.gravatar.com/avatar/' . md5('a@b.c') . '?s=100&r=pg&d=mp',
            $service->getUrl('a@b.c', 100, 'pg', 'mp')
        );
    }

    public function testAMissingEmailStillGivesAUrl(): void
    {
        $this->assertSame(
            'https://secure.gravatar.com/avatar/' . md5('') . '?s=40&r=g',
            (new GravatarService())->getUrl(null, 40)
        );
    }
}
