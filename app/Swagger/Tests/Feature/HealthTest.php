<?php

use function Pest\Laravel\getJson;

it('returns 200 with the status ok', function () {
    getJson('/api/health')
        ->assertOk()
        ->assertExactJson([
            'success' => true,
            'message' => 'OK',
            'data'    => ['status' => 'ok'],
            'errors'  => null,
        ]);
});
