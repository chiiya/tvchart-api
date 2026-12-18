<?php declare(strict_types=1);

namespace App\Domain\Database\Factories;

use App\Domain\Enumerators\Status;
use App\Domain\Models\Genre;
use App\Domain\Models\Network;
use App\Domain\Models\TvSeason;
use App\Domain\Models\TvShow;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TvShow>
 */
class TvShowFactory extends Factory
{
    protected $model = TvShow::class;

    /**
     * {@inheritDoc}
     */
    public function definition(): array
    {
        $firstAirDate = $this->faker->dateTimeBetween('-3 years', '+2 months');

        return [
            'tmdb_id' => $this->faker->unique()->numberBetween(1, 10_000_000),
            'original_name' => $this->faker->sentence(3),
            'name' => $this->faker->sentence(3),
            'poster' => $this->faker->uuid().'.jpg',
            'overview' => $this->faker->paragraph(),
            'first_air_date' => $firstAirDate,
            'release_year' => (int) $firstAirDate->format('Y'),
            'primary_language' => 'en',
            'imdb_votes' => 0,
            'trakt_members' => 0,
            'status' => Status::UNREVIEWED,
        ];
    }

    /**
     * Non-english show from a non-whitelisted country.
     */
    public function foreign(): self
    {
        return $this->state(fn (): array => [
            'primary_language' => 'de',
        ]);
    }

    /**
     * Aired a while ago without ever gaining traction.
     */
    public function stale(): self
    {
        return $this->state(fn (): array => [
            'first_air_date' => now()->subMonths(18),
            'imdb_votes' => 50,
            'trakt_members' => 50,
        ]);
    }

    /**
     * Matches the pending review queue criteria.
     */
    public function pendingReview(): self
    {
        return $this->state(fn (): array => [
            'status' => Status::UNREVIEWED,
            'flagged_for_review' => false,
            'first_air_date' => now()->addWeeks(2),
        ])->afterCreating(function (TvShow $show): void {
            // The review-queue scope requires at least one genre and network.
            $show->genres()->attach(Genre::factory()->create());
            $show->networks()->attach(Network::factory()->create());
        });
    }

    /**
     * Popular show with high traction metrics.
     */
    public function popular(): self
    {
        return $this->state(fn (): array => [
            'imdb_votes' => 50_000,
            'trakt_members' => 50_000,
        ]);
    }

    /**
     * Attach a season with the given air date, which drives review priority.
     */
    public function withSeason(DateTimeInterface $airDate, int $number = 1): self
    {
        return $this->afterCreating(function (TvShow $show) use ($airDate, $number): void {
            TvSeason::factory()->create([
                'tv_show_id' => $show->tmdb_id,
                'number' => $number,
                'first_air_date' => $airDate,
            ]);
        });
    }
}
