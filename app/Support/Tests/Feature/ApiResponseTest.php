<?php

use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\getJson;

beforeEach(function () {
    $controller = new class extends ApiController
    {
        public function successful(): JsonResponse
        {
            return $this->success(['id' => 1], 'Found');
        }

        public function store(): JsonResponse
        {
            return $this->created(['id' => 1], 'Created');
        }

        public function page(): JsonResponse
        {
            return $this->paginated(new LengthAwarePaginator([['id' => 3]], total: 3, perPage: 2, currentPage: 2), 'Listed');
        }

        public function failed(): JsonResponse
        {
            return $this->error('Period closed', 409, ['period' => '2026-12']);
        }

        public function destroy(): JsonResponse
        {
            return $this->noContent();
        }
    };

    foreach (['successful', 'store', 'page', 'failed', 'destroy'] as $action) {
        Route::get('api/testing/' . $action, fn (): JsonResponse => $controller->{$action}());
    }
});

it('puts the data of a success in the envelope', function () {
    getJson('/api/testing/successful')
        ->assertOk()
        ->assertExactJson(['success' => true, 'message' => 'Found', 'data' => ['id' => 1], 'errors' => null]);
});

it('answers 201 with the envelope for a created record', function () {
    getJson('/api/testing/store')
        ->assertCreated()
        ->assertExactJson(['success' => true, 'message' => 'Created', 'data' => ['id' => 1], 'errors' => null]);
});

it('adds the position of the page to the envelope of a paginated list', function () {
    getJson('/api/testing/page')
        ->assertOk()
        ->assertExactJson([
            'success' => true,
            'message' => 'Listed',
            'data'    => [['id' => 3]],
            'errors'  => null,
            'meta'    => ['current_page' => 2, 'last_page' => 2, 'per_page' => 2, 'total' => 3],
        ]);
});

it('puts the details of an error in the envelope', function () {
    getJson('/api/testing/failed')
        ->assertConflict()
        ->assertExactJson(['success' => false, 'message' => 'Period closed', 'data' => null, 'errors' => ['period' => '2026-12']]);
});

it('answers 204 without a body', function () {
    getJson('/api/testing/destroy')->assertNoContent();
});
