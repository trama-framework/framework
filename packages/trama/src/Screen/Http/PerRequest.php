<?php

declare(strict_types=1);

namespace Trama\Screen\Http;

use Closure;
use Illuminate\Http\Request;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\UnauthenticatedException;

/**
 * What is read once in a request and kept for the rest of it: a record that
 * several blocks show, the options of a source that several selects offer.
 * A failure of the API is kept too, and thrown again, so the same call is
 * not made twice; a person who is not signed in is never kept, so signing in
 * again in the same request is seen.
 *
 * @internal
 */
final readonly class PerRequest
{
    /**
     * What $read answers, read once for this key in this request.
     *
     * @template T
     *
     * @param  Closure(): T  $read
     * @return T
     */
    public static function once(Request $request, string $key, Closure $read): mixed
    {
        $kept = 'trama.once.'.$key;

        if ($request->attributes->has($kept)) {
            $value = $request->attributes->get($kept);

            if ($value instanceof ApiException) {
                throw $value;
            }

            /** @var T $value */
            return $value;
        }

        try {
            $value = $read();
        } catch (UnauthenticatedException $refused) {
            throw $refused;
        } catch (ApiException $failed) {
            $request->attributes->set($kept, $failed);

            throw $failed;
        }

        $request->attributes->set($kept, $value);

        return $value;
    }
}
