<?php

use App\FeatureFlags\FeatureScope;

it('is stored as the path of its ids', function (FeatureScope $scope, string $stored) {
    expect($scope->featureScopeSerialize())->toBe($stored);
})->with([
    'tenant'     => [new FeatureScope('acme'), 'tenant:acme'],
    'site'       => [new FeatureScope('acme', 12), 'tenant:acme|site:12'],
    'department' => [new FeatureScope('acme', 12, 7), 'tenant:acme|site:12|department:7'],
]);

it('has the level above as its parent', function () {
    expect((new FeatureScope('acme', 12, 7))->parent())->toEqual(new FeatureScope('acme', 12))
        ->and((new FeatureScope('acme', 12))->parent())->toEqual(new FeatureScope('acme'))
        ->and((new FeatureScope('acme'))->parent())->toBeNull();
});

it('rejects a department without its site', function () {
    new FeatureScope('acme', department: 7);
})->throws(InvalidArgumentException::class, 'The scope of the department [7] needs its site.');
