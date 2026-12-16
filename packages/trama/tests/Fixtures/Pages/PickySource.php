<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use LogicException;
use Trama\Data\Api\ApiError;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Session;
use Trama\Data\Source;
use Trama\Tests\Fixtures\Data\Group;

/**
 * A source written by hand, for anybody: it greets who is signed in, or
 * nobody. It refuses the token a test told it to refuse, as an API would.
 *
 * @extends Source<Group>
 */
final class PickySource extends Source
{
    public function __construct(private readonly ?Session $session) {}

    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        if ($this->session !== null && $this->session->token === config('refused')) {
            throw new UnauthenticatedException(401, new ApiError('This token is no longer good.'));
        }

        return new ModelCollection([new Group('1', 'Hello, '.($this->session === null ? 'whoever you are' : $this->session->user->name), new Meta(null, []))]);
    }

    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        throw new LogicException('Not used.');
    }
}
