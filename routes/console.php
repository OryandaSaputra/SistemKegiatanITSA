<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('itsa:about', function () {
    $this->info('Sistem Kegiatan ITSA - Laravel 13');
})->purpose('Display ITSA application information');
