<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use App\GitHub\GitHubApiContract;
use LogicException;
use Trama\Data\Api\NotFoundException;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * The README of one repository: GET /repos/{owner}/{name}/readme, which
 * GitHub answers with the file in base64. A repository with no README is
 * answered with 404: it has a README with no text.
 *
 * @extends ApiSource<Readme>
 */
final class ReadmeSource extends ApiSource
{
    protected function apiContract(): string
    {
        return GitHubApiContract::class;
    }

    /** Its id is the owner and the name of its repository, "acme/loom", as the page of the repository reads them from its address. */
    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        [$owner, $name] = [...explode('/', $id, 2), ''];

        try {
            $readme = $this->modelFrom($this->api->getOne('/repos/'.rawurlencode($owner).'/'.rawurlencode($name).'/readme'));
        } catch (NotFoundException) {
            return new Readme($id, null, new Meta);
        }

        return new Readme($id, $readme->text, $readme->meta);
    }

    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        throw new LogicException('A repository has one README. Ask for it with find().');
    }

    /** GitHub sends the file in base64, in lines: the text is what it decodes to. */
    protected function toModel(Payload $payload): Readme
    {
        $text = base64_decode(str_replace(["\n", "\r"], '', $payload->string('content')), true);

        return new Readme($payload->string('path'), $text === false ? null : $text, $payload->meta());
    }
}
