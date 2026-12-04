<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\Api\ApiError;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** A page whose own code is told by an API that the token is no longer good. */
final class RefusedPage extends Page
{
    public function title(DataContext $context): string
    {
        if ($context->session !== null && $context->session->token === config('refused')) {
            throw new UnauthenticatedException(401, new ApiError('This token is no longer good.'));
        }

        return 'Read by '.($context->session === null ? 'nobody in particular' : $context->session->user->name);
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [];
    }
}
