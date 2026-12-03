<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('portfolio:about', function (): void {
    $this->comment('Laravel Business API — independent portfolio demonstration.');
})->purpose('Display project information');
