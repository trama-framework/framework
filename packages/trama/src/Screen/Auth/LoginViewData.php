<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use Trama\Screen\Panel\PanelShellData;

/**
 * What the view of a login page receives.
 */
final readonly class LoginViewData
{
    /**
     * @param  string  $action  Where the form is sent, by POST, with "email" and "password". For a login made somewhere else, the address that takes the person there: a link to it. It is written whole, because its query carries the address the person was going to.
     * @param  string  $email  What the person typed, after an attempt that failed.
     * @param  ?string  $error  Why the last attempt failed, in the words of the API, or null.
     * @param  PanelShellData  $shell  The name, the logo and the theme of the panel.
     */
    public function __construct(
        public string $action,
        public string $email,
        public ?string $error,
        public PanelShellData $shell,
    ) {}
}
