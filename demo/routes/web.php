<?php

declare(strict_types=1);

use App\Panels\AcmePanel;
use App\Panels\AdminPanel;
use App\Panels\GitHubPanel;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::group([], AdminPanel::routes());
Route::group([], AcmePanel::routes());
Route::group([], GitHubPanel::routes());
