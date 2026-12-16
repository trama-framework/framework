<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use LogicException;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Meta;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Pagination;
use Trama\Data\Source;

/**
 * The cities of the gallery: a source with no API, which a select of the
 * gallery takes its options from. It answers the first page of a list longer
 * than it, so the select says it shows the first ones.
 *
 * @internal
 *
 * @extends Source<GalleryCity>
 */
final class GalleryCitySource extends Source
{
    /** @var list<string> */
    private const array CITIES = ['Lisbon', 'London', 'Manchester', 'New York', 'Porto', 'Recife', 'Rotterdam', 'Turin'];

    /** How many cities a page has: fewer than there are, as an API that cuts its list. */
    private const int PAGE = 6;

    public function list(DataContext $context, Criteria $criteria): ModelCollection
    {
        $size = min(self::PAGE, $criteria->pageSize ?? self::PAGE);
        $cities = array_map(static fn (string $name): GalleryCity => new GalleryCity(strtolower(str_replace(' ', '-', $name)), $name, new Meta), array_slice(self::CITIES, 0, $size));

        return new ModelCollection($cities, new Pagination(count(self::CITIES), 1, $size, (int) ceil(count(self::CITIES) / $size)));
    }

    public function find(DataContext $context, string $id, Criteria $criteria): Model
    {
        foreach (self::CITIES as $name) {
            if (strtolower(str_replace(' ', '-', $name)) === $id) {
                return new GalleryCity($id, $name, new Meta);
            }
        }

        throw new LogicException("The gallery has no city [{$id}].");
    }
}
