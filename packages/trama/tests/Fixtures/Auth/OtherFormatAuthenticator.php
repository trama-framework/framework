<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use SensitiveParameter;
use Trama\Screen\Auth\FormAuthenticator;

/**
 * An authenticator for an API that does not follow the protocol: the token
 * travels in a header of its own, and an error is {"message": "..."}.
 */
final class OtherFormatAuthenticator extends FormAuthenticator
{
    protected function path(): string
    {
        return '/auth';
    }

    protected function headers(#[SensitiveParameter] string $token): array
    {
        return ['X-Token' => $token];
    }

    protected function readError(array $body): ?string
    {
        return is_string($body['message'] ?? null) ? $body['message'] : null;
    }
}
