<?php

test('health endpoint returns ok with checks', function () {
    $response = $this->getJson('/api/v1/health');

    $response
        ->assertOk()
        ->assertJsonStructure([
            'status',
            'timestamp',
            'checks' => ['database', 'redis', 'queue'],
        ]);
});

test('validation errors return problem json', function () {
    $response = $this->postJson('/api/v1/_dev/validation-probe', []);

    $response
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors']);
});

test('not found returns problem json', function () {
    $response = $this->getJson('/api/v1/does-not-exist');

    $response
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 404);
});
