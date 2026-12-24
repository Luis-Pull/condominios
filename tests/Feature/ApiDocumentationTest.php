<?php

beforeEach(function () {
    config([
        'l5-swagger.defaults.generate_always' => true,
        'l5-swagger.defaults.paths.docs'      => storage_path('framework/testing/api-docs'),
    ]);
});

it('generates the documentation with the name of the application as its title', function () {
    $this->getJson('/api/docs')
        ->assertOk()
        ->assertJsonPath('info.title', config('app.name'));
});

it('documents the health endpoint', function () {
    $this->getJson('/api/docs')
        ->assertOk()
        ->assertJsonPath('paths./api/health.get.responses.200.description', 'The application answers requests');
});

it('renders the page of the documentation', function () {
    $this->get('/api/documentation')
        ->assertOk()
        ->assertSee('api/docs');
});
