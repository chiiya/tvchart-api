<?php declare(strict_types=1);

namespace App\Domain\Tests\Feature\Pipelines;

use App\Domain\DTOs\UpdateTvShowData;
use App\Domain\Models\Country;
use App\Domain\Models\Language;
use App\Domain\Models\TvEpisode;
use App\Domain\Models\TvShow;
use App\Domain\Models\WatchProvider;
use App\Domain\Pipelines\UpdateTvShowPipeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class UpdateTvShowPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_does_not_call_trakt_when_disabled(): void
    {
        config()->set('tv-chart.trakt.enabled', false);
        $this->fakeSources();

        UpdateTvShowPipeline::run(new UpdateTvShowData(id: 1_399, show: new TvShow));

        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'api.trakt.tv'));
        $this->assertSame('Game of Thrones', TvShow::query()->where('tmdb_id', '=', 1_399)->firstOrFail()->name);
    }

    public function test_persists_show_when_trakt_summary_lacks_optional_fields(): void
    {
        config()->set('tv-chart.trakt.enabled', true);
        Http::fake(['api.trakt.tv/*' => Http::response(['collectors' => 500_000])]);
        $this->fakeSources();

        UpdateTvShowPipeline::run(new UpdateTvShowData(id: 1_399, show: new TvShow));

        $this->assertSame(500_000, TvShow::query()->where('tmdb_id', '=', 1_399)->firstOrFail()->trakt_members);
    }

    public function test_persists_tmdb_data_when_trakt_is_unavailable(): void
    {
        config()->set('tv-chart.trakt.enabled', true);
        $this->fakeSources(traktStatus: 500);

        UpdateTvShowPipeline::run(new UpdateTvShowData(id: 1_399, show: new TvShow));

        $show = TvShow::query()->where('tmdb_id', '=', 1_399)->firstOrFail();
        $this->assertSame('Game of Thrones', $show->name);
        $this->assertDatabaseHas('tv_show_watch_provider', [
            'tv_show_id' => 1_399,
            'watch_provider_id' => 384,
            'region' => 'US',
        ]);
    }

    public function test_persists_tmdb_data_when_omdb_is_unavailable(): void
    {
        $this->fakeSources(omdbStatus: 500);

        UpdateTvShowPipeline::run(new UpdateTvShowData(id: 1_399, show: new TvShow));

        $show = TvShow::query()->where('tmdb_id', '=', 1_399)->firstOrFail();
        $this->assertSame('Game of Thrones', $show->name);
        $this->assertDatabaseHas('tv_show_watch_provider', [
            'tv_show_id' => 1_399,
            'watch_provider_id' => 384,
            'region' => 'US',
        ]);
    }

    public function test_refreshes_watch_providers_on_subsequent_runs(): void
    {
        $this->fakeSources(traktStatus: 500);
        $stale = WatchProvider::factory()->create(['tmdb_id' => 8]);
        $show = TvShow::factory()->create(['tmdb_id' => 1_399]);
        $show->watchProviders()->attach([
            ['watch_provider_id' => $stale->tmdb_id, 'region' => 'US'],
        ]);

        UpdateTvShowPipeline::run(new UpdateTvShowData(id: 1_399, show: new TvShow));

        $this->assertDatabaseMissing('tv_show_watch_provider', [
            'tv_show_id' => 1_399,
            'watch_provider_id' => 8,
        ]);
        $this->assertDatabaseHas('tv_show_watch_provider', [
            'tv_show_id' => 1_399,
            'watch_provider_id' => 384,
        ]);
    }

    public function test_creates_companies_and_networks_missing_from_the_exports(): void
    {
        $this->fakeSources(show: [
            'networks' => [['id' => 49, 'name' => 'HBO', 'origin_country' => 'US']],
            'production_companies' => [['id' => 3_268, 'name' => 'HBO Entertainment']],
        ]);

        UpdateTvShowPipeline::run(new UpdateTvShowData(id: 1_399, show: new TvShow));

        $show = TvShow::query()->findOrFail(1_399);
        $this->assertSame(['HBO'], $show->networks->pluck('name')->all());
        $this->assertSame(['HBO Entertainment'], $show->companies->pluck('name')->all());
    }

    public function test_moves_episodes_that_tmdb_lists_under_another_season(): void
    {
        // TMDB can list two seasons with the same number; both then fetch the same episodes.
        $this->fakeSources(
            show: ['seasons' => [['id' => 100, 'season_number' => 1], ['id' => 200, 'season_number' => 1]]],
            season: ['episodes' => [$this->episode(id: 5_000, runtime: 62)]],
        );

        UpdateTvShowPipeline::run(new UpdateTvShowData(id: 1_399, show: new TvShow));

        $this->assertSame(200, TvEpisode::query()->findOrFail(5_000)->tv_season_id);
    }

    public function test_ignores_implausible_runtimes(): void
    {
        $this->fakeSources(
            show: ['episode_run_time' => [6_700_000_000_000], 'seasons' => [['id' => 200, 'season_number' => 1]]],
            season: ['episodes' => [$this->episode(id: 5_000, runtime: 6_700_000_000_000)]],
        );

        UpdateTvShowPipeline::run(new UpdateTvShowData(id: 1_399, show: new TvShow));

        $this->assertNull(TvShow::query()->findOrFail(1_399)->runtime);
        $this->assertNull(TvEpisode::query()->findOrFail(5_000)->runtime);
    }

    private function episode(int $id, int $runtime): array
    {
        return [
            'id' => $id,
            'episode_number' => 1,
            'season_number' => 1,
            'vote_count' => 0,
            'name' => 'Winter Is Coming',
            'air_date' => '2011-04-17',
            'runtime' => $runtime,
        ];
    }

    private function fakeSources(
        int $traktStatus = 200,
        int $omdbStatus = 200,
        array $show = [],
        array $season = [],
    ): void {
        Country::factory()->create(['country_code' => 'US']);
        Language::query()->create(['language_code' => 'en', 'name' => 'English']);
        WatchProvider::factory()->create(['tmdb_id' => 384]);

        Http::fake([
            // Registered before the show endpoint, whose pattern also matches season URLs.
            'api.themoviedb.org/3/tv/1399/season/*' => Http::response([
                'id' => 200,
                'season_number' => 1,
                'name' => 'Season 1',
                'air_date' => '2011-04-17',
                'episodes' => [],
                ...$season,
            ]),
            'api.themoviedb.org/3/tv/1399*' => Http::response([...$this->showResponse(), ...$show]),
            'www.omdbapi.com*' => $omdbStatus === 200
                ? Http::response(['Plot' => 'Seven noble families.', 'Genre' => 'Drama', 'Response' => 'True'])
                : Http::response(null, $omdbStatus),
            'api.trakt.tv/*' => $traktStatus === 200
                ? Http::response(['collectors' => 500_000, 'runtime' => 60, 'genres' => ['drama']])
                : Http::response(null, $traktStatus),
        ]);
    }

    private function showResponse(): array
    {
        return [
            'id' => 1_399,
            'status' => 'Ended',
            'vote_count' => 12_000,
            'name' => 'Game of Thrones',
            'original_name' => 'Game of Thrones',
            'origin_country' => ['US'],
            'adult' => false,
            'number_of_seasons' => 0,
            'type' => 'Scripted',
            'in_production' => false,
            'first_air_date' => '2011-04-17',
            'overview' => 'Seven noble families fight for control.',
            'original_language' => 'en',
            'episode_run_time' => [60],
            'languages' => ['en'],
            'seasons' => [],
            'networks' => [],
            'production_companies' => [],
            'production_countries' => [],
            'genres' => [['id' => 18, 'name' => 'Drama']],
            'external_ids' => ['imdb_id' => 'tt0944947'],
            'content_ratings' => ['results' => [['iso_3166_1' => 'US', 'rating' => 'TV-MA']]],
            'watch/providers' => [
                'results' => [
                    'US' => [
                        'link' => 'https://www.themoviedb.org/tv/1399/watch',
                        'flatrate' => [[
                            'display_priority' => 1,
                            'logo_path' => '/logo.jpg',
                            'provider_name' => 'Max',
                            'provider_id' => 384,
                        ]],
                    ],
                ],
            ],
        ];
    }
}
