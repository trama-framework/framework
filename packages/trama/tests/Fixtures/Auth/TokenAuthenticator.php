<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Data\Session;
use Trama\Screen\Auth\AuthenticatorConfig;
use Trama\Screen\Auth\Credentials;
use Trama\Screen\Auth\FormAuthenticator;

/** A login whose form has one field: a token the person already has. */
final class TokenAuthenticator extends FormAuthenticator
{
    protected function path(): string
    {
        return '/auth';
    }

    public function config(AuthenticatorConfig $config): AuthenticatorConfig
    {
        $config->form->requiredFields('token');

        return $config;
    }

    public function login(Credentials $credentials): Session
    {
        return $this->current($credentials->string('token'));
    }
}
