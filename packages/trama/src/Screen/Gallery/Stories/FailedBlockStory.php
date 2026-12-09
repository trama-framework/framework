<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiException;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class FailedBlockStory extends Story
{
    public function title(): string
    {
        return 'A block that failed';
    }

    public function description(): string
    {
        return 'What a block shows in its place when the API it reads fails, while the other blocks of the page draw. The message the API wrote when it says what happened; otherwise a generic one, with the code to quote to support. Always a button that asks again for this block alone.';
    }

    public function cases(): array
    {
        return [
            StoryCase::failedBlock('Not found, forbidden, a conflict or a validation: the message of the API', fn () => ApiException::ofStatus(404, new ApiError('This customer does not exist.'))),
            StoryCase::failedBlock('A status nobody expects, such as a 500: the generic message and the code', fn () => ApiException::ofStatus(500, new ApiError('SQLSTATE[HY000]: General error'))),
            StoryCase::failedBlock('No answer: the generic message and the code', fn () => ApiException::ofStatus(0, new ApiError('The service did not answer. Try again in a moment.'))),
        ];
    }
}
