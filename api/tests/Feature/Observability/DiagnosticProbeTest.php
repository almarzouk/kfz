<?php

test('the diagnostic boom probe is registered in non-production', function () {
    expect(app()->environment(['local', 'testing', 'staging']))->toBeTrue();

    $this->getJson('/api/v1/_diagnostics/boom')->assertStatus(500);
});

test('the diagnostic boom probe is environment-guarded and omitted from production', function () {
    $source = file_get_contents(base_path('routes/api.php'));

    expect($source)->toContain("app()->environment(['local', 'testing', 'staging'])")
        ->and($source)->toContain('/_diagnostics/boom')
        ->and(substr_count($source, '/_diagnostics/boom'))->toBe(1);
});
