<?php declare(strict_types=1);

namespace App\Domain\Actions\TvSeasons;

use App\Domain\DTOs\UpdateTvSeasonData;
use App\Domain\Models\TvEpisode;
use Chiiya\Tmdb\Entities\Television\TvSeasonDetails;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

readonly class UpdateEpisodes
{
    /**
     * Update our tv episode records in database.
     */
    public function handle(UpdateTvSeasonData $data, Closure $next): mixed
    {
        if (! $data->tmdb instanceof TvSeasonDetails) {
            return $next($data);
        }

        $this->deleteMissingEpisodes($data->tmdb);

        foreach ($data->tmdb->episodes as $attributes) {
            $episode = $this->fetchOrCreateEpisode($data, $attributes->id);
            $episode->fill([
                'name' => $attributes->name ? Str::limit($attributes->name, 252) : null,
                'number' => $attributes->episode_number,
                'first_air_date' => $attributes->air_date,
                'overview' => $attributes->overview,
                // TMDB is user-edited: vandalised runtimes would overflow the integer column.
                'runtime' => $attributes->runtime > 0 && $attributes->runtime <= 1_440 ? $attributes->runtime : null,
                'still' => $attributes->still_path,
            ])->save();
        }

        return $next($data);
    }

    /**
     * Fetch episode from database or create a new one if missing.
     */
    private function fetchOrCreateEpisode(UpdateTvSeasonData $data, int $id): TvEpisode
    {
        if (($episode = $data->season->episodes->firstWhere('tmdb_id', '=', $id)) instanceof Model) {
            return $episode;
        }

        // TMDB can move an episode to another season, so look beyond this one before creating it.
        return TvEpisode::query()->findOrNew($id)->fill([
            'tmdb_id' => $id,
            'tv_season_id' => $data->season->tmdb_id,
        ]);
    }

    /**
     * Delete all tv episodes from database that are no longer returned by TMDB.
     */
    private function deleteMissingEpisodes(TvSeasonDetails $season): void
    {
        $ids = Arr::pluck($season->episodes, 'id');
        TvEpisode::query()
            ->where('tv_season_id', '=', $season->id)
            ->whereNotIn('tmdb_id', $ids)
            ->delete();
    }
}
