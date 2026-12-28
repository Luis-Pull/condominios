<?php

use App\Billing\Models\Expense;
use App\Documents\Models\Document;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Unit;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\QueryException;
use Tests\Concerns\InteractsWithTenants;
use Tests\Support\UserReference;

use function Pest\Laravel\assertSoftDeleted;

uses(InteractsWithTenants::class);

beforeEach(function () {
    tenancy()->initialize(Tenant::factory()->create(['id' => 'acme']));
});

it('attaches a document to a record of another module', function () {
    $expense = Expense::factory()->create();
    $document = Document::factory()->for($expense->site()->firstOrFail())->for($expense, 'documentable')->create()->refresh();

    expect($document->tenant_id)->toBe('acme')
        ->and($document->documentable?->is($expense))->toBeTrue()
        ->and($document->unit)->toBeNull();
});

it('keeps a document that is private to a unit in the site of the unit', function () {
    $unit = Unit::factory()->create();
    $document = Document::factory()->for($unit)->create(['visibility' => Document::VISIBILITY_UNIT]);

    expect($document->unit?->is($unit))->toBeTrue()
        ->and($document->site_id)->toBe($unit->site_id)
        ->and(fn () => Document::factory()->for($unit)->for(Site::factory())->create())->toThrow(QueryException::class);
});

it('names only users of its tenant, which cannot be deleted', function () {
    UserReference::assertEnforced(Document::factory(), 'uploaded_by');
});

it('keeps the row of a deleted document', function () {
    $document = Document::factory()->create();
    $document->delete();

    assertSoftDeleted($document);
});
