<?php

declare(strict_types=1);

test('health endpoint returns version and Kampala time', function () {
    $response = $this->getJson('/api/v1/health');

    $response->assertOk()
        ->assertJsonPath('data.version', config('app.version'))
        ->assertJsonStructure(['data' => ['version', 'time'], 'meta']);
});

test('api errors use the shared plain language shape', function () {
    $this->getJson('/api/v1/missing')
        ->assertNotFound()
        ->assertJsonStructure(['message', 'code', 'errors'])
        ->assertJsonPath('code', 'not_found')
        ->assertJsonPath('errors', []);
});
