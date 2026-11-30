<?php

declare(strict_types=1);

use Dashed\DashedCore\Models\User;
use Dashed\DashedCore\Filament\Pages\IntegrationsDashboard;

uses(\Tests\TestCase::class, \Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Superadmin is een vlag (core v4.124.0). De lege koppelingenpagina vroeg
 * nog om hasRole('super-admin'), een methode die User niet heeft, en bleef
 * dus voor iedereen dicht.
 */
it('laat een superadmin de lege koppelingenpagina zien en een beheerder niet', function () {
    cms()->integrationRegistry()->flush();

    test()->actingAs(User::factory()->create(['is_superadmin' => true]));
    expect(IntegrationsDashboard::canAccess())->toBeTrue();

    test()->actingAs(metBeheerdersrol(User::factory()->create(), ['view_order']));
    expect(IntegrationsDashboard::canAccess())->toBeFalse();
});
