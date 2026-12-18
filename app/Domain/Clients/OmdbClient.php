<?php declare(strict_types=1);

namespace App\Domain\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

readonly class OmdbClient
{
    /**
     * Get show details for the given IMDB id from the OMDB API.
     *
     * @throws RequestException
     * @throws ConnectionException
     */
    public function getShow(string $imdbId): array
    {
        $key = (string) config('tv-chart.omdb.key');

        try {
            $response = Http::get('https://www.omdbapi.com?'.http_build_query([
                'apikey' => $key,
                'i' => $imdbId,
                'plot' => 'short',
            ]));
        } catch (ConnectionException $exception) {
            // cURL errors end with the full request URL, which would carry the API key into logs and Sentry.
            throw new ConnectionException(str_replace($key, '***', $exception->getMessage()));
        }

        $response->throw();
        $genres = $response->json('Genre');

        return [
            'summary' => $response->json('Plot') ?: null,
            'genres' => $genres ? explode(', ', $genres) : [],
        ];
    }
}
