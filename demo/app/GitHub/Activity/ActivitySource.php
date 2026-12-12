<?php

declare(strict_types=1);

namespace App\GitHub\Activity;

use App\GitHub\GitHubLogin;
use App\GitHub\GitHubSearchApiContract;
use LogicException;
use Trama\Data\Api\ApiRecord;
use Trama\Data\Api\Apis;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;

/**
 * The activity of whoever is signed in, counted by the search of GitHub: its
 * open pull requests, the reviews asked of it, and its commits of the last
 * seven days. Three searches, each asked for one item: only "total_count" is
 * read, so each answer is small. The search counts in every repository the
 * account sees.
 *
 * @extends ApiSource<Activity>
 */
final class ActivitySource extends ApiSource
{
    /** The session of whoever is signed in, kept as the source is built: its username is the login the searches ask by. */
    public function __construct(private readonly Apis $apisOfTheRequest)
    {
        parent::__construct($apisOfTheRequest);
    }

    protected function apiContract(): string
    {
        return GitHubSearchApiContract::class;
    }

    public function find(string $id, Criteria $criteria): Model
    {
        $login = GitHubLogin::of($this->apisOfTheRequest->session, self::class);
        $since = now()->subDays(7)->format('Y-m-d');

        return $this->modelFrom(new ApiRecord([
            'id' => $login,
            'openPullRequests' => $this->count('/search/issues', "type:pr is:open author:{$login}"),
            'reviewsAskedOfMe' => $this->count('/search/issues', "type:pr is:open review-requested:{$login}"),
            'commitsInSevenDays' => $this->count('/search/commits', "author:{$login} author-date:>{$since}"),
        ]));
    }

    public function list(Criteria $criteria): ModelCollection
    {
        throw new LogicException('There is one activity: the one of whoever signed in. Ask for it with find().');
    }

    /** How many a search finds: its "total_count", asked with one item a page. */
    private function count(string $path, string $q): int
    {
        $total = $this->api->getOne($path, ['q' => $q, 'per_page' => 1])->attributes['total_count'] ?? null;

        return is_int($total) ? $total : throw new LogicException("GitHub answered the search [{$q}] with no total_count.");
    }

    protected function toModel(Payload $payload): Activity
    {
        return new Activity(
            id: $payload->string('id'),
            openPullRequests: $payload->int('openPullRequests'),
            reviewsAskedOfMe: $payload->int('reviewsAskedOfMe'),
            commitsInSevenDays: $payload->int('commitsInSevenDays'),
            meta: $payload->meta(),
        );
    }
}
