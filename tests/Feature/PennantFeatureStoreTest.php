<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;

uses(RefreshDatabase::class);

test('the database store persists an activated feature for a scope', function () {
    Feature::define('test-feature', false);

    Feature::for('scope-a')->activate('test-feature');

    $this->assertDatabaseHas('features', [
        'name'  => 'test-feature',
        'scope' => 'scope-a',
        'value' => json_encode(true),
    ]);

    Feature::flushCache();

    expect(Feature::for('scope-a')->active('test-feature'))->toBeTrue()
        ->and(Feature::for('scope-b')->active('test-feature'))->toBeFalse();
});
