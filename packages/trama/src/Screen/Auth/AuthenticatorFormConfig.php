<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use Trama\ConfigException;

/**
 * The choices about the form of a login made on the panel, in the
 * configuration of a FormAuthenticator. A login made somewhere else has no
 * form, and does not change them.
 */
final class AuthenticatorFormConfig
{
    /** @var list<string> */
    private array $requiredFields = ['email', 'password'];

    private bool $written = false;

    /**
     * The fields of the login page that have to be filled before the API is
     * asked. The default is the email and the password. A login page that
     * asks for something else, such as one token, says so here.
     */
    public function requiredFields(string ...$names): static
    {
        foreach ($names as $name) {
            if (trim($name) === '') {
                throw new ConfigException('A field of the login has a name of at least one character, and it was given an empty one.');
            }
        }

        $this->requiredFields = array_values(array_unique($names));
        $this->written = true;

        return $this;
    }

    /**
     * The fields of the login page that have to be filled.
     *
     * @return list<string>
     */
    public function resolvedRequiredFields(): array
    {
        return $this->requiredFields;
    }

    /**
     * Whether the fields were written in config().
     *
     * @internal
     */
    public function isWritten(): bool
    {
        return $this->written;
    }
}
