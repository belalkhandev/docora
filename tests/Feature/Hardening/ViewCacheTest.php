<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;

it('registers only view folders that exist, so the server can cache the views', function () {
    $missing = collect(View::getFinder()->getHints())
        ->flatten()
        ->filter(fn (string $folder) => str_starts_with($folder, app_path()))
        ->reject(fn (string $folder) => File::isDirectory($folder));

    expect($missing->all())->toBe([]);
});
