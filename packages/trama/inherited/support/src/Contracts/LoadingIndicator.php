<?php

namespace Trama\Inherited\Support\Contracts;

use Illuminate\View\ComponentAttributeBag;

interface LoadingIndicator
{
    public function toHtml(ComponentAttributeBag $attributes): string;
}
