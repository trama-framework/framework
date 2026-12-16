<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Source;

/**
 * The looms of Acme, written by hand. One loom is found by the workshop and
 * the name its page reads from its address, and says what the context it was
 * asked with knew of that address.
 *
 * @extends Source<Loom>
 */
final class LoomSource extends Source
{
    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        return new ModelCollection([
            new Loom('1', 'north', 'jacquard', new Meta(null, [])),
            new Loom('2', 'north', 'wide warp', new Meta(null, [])),
            new Loom('3', 'south', 'retired', new Meta(null, [])),
        ]);
    }

    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        config()->set('looms.found', [...(array) config('looms.found', []), $id]);

        [$workshop, $name] = [...explode('/', $id, 2), ''];

        return new Loom($id, $workshop, $name, new Meta(null, []), "asked from {$context->route('workshop')} for {$context->route('loom')}");
    }
}
