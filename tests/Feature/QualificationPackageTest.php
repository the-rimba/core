<?php

use Illuminate\Support\Facades\Event;
use Rimba\Qualification\Events\QualificationAttemptSubmitted;
use Rimba\Qualification\OperationsQualificationPlugin;

$loader = require __DIR__.'/../../vendor/autoload.php';
$qualificationDirectory = __DIR__.'/../../rimba/qualification';
$manifest = json_decode(file_get_contents($qualificationDirectory.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($manifest['autoload']['psr-4'] as $namespace => $path) {
    $loader->addPsr4($namespace, $qualificationDirectory.'/'.$path, true);
}

test('qualification package registers its listener through its declared provider', function () use ($manifest) {
    $this->app->register($manifest['extra']['laravel']['providers'][0]);

    expect(Event::hasListeners(QualificationAttemptSubmitted::class))->toBeTrue()
        ->and(OperationsQualificationPlugin::make()->getId())->toBe('rimba-operations-qualification');
});
