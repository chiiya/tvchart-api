<?php declare(strict_types=1);

namespace App\Domain\Models;

use App\Domain\Database\Factories\TvSeasonFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * App\Domain\Models\TvSeason.
 *
 * @property array<array-key, mixed>|null $locked_fields
 * @property Collection<int, TvEpisode> $episodes
 * @property Carbon|null $created_at
 * @property int|null $episodes_count
 * @property CarbonImmutable|null $first_air_date
 * @property string|null $name
 * @property int $number
 * @property string|null $overview
 * @property string|null $poster
 * @property int|null $release_year
 * @property TvShow $show
 * @property int $tmdb_id
 * @property string $trakt_score
 * @property int $tv_show_id
 * @property int|null $tvdb_id
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static>|TvSeason newModelQuery()
 * @method static Builder<static>|TvSeason newQuery()
 * @method static Builder<static>|TvSeason query()
 *
 * @mixin \Eloquent
 */
class TvSeason extends Model
{
    /** @use HasFactory<TvSeasonFactory> */
    use HasFactory;

    /** {@inheritDoc} */
    public $incrementing = false;

    /** {@inheritDoc} */
    protected $primaryKey = 'tmdb_id';

    /** {@inheritDoc} */
    protected $guarded = ['created_at', 'updated_at'];
    protected $casts = [
        'first_air_date' => 'immutable_date',
        'locked_fields' => 'array',
    ];

    protected static function newFactory(): TvSeasonFactory
    {
        return TvSeasonFactory::new();
    }

    /**
     * One-To-Many: One TV season belongs to one TV show.
     *
     * @return BelongsTo<TvShow, $this>
     */
    public function show(): BelongsTo
    {
        return $this->belongsTo(TvShow::class, 'tv_show_id');
    }

    /**
     * One-To-Many: One TV season has many TV episodes.
     *
     * @return HasMany<TvEpisode, $this>
     */
    public function episodes(): HasMany
    {
        return $this->hasMany(TvEpisode::class, 'tv_season_id', 'tmdb_id');
    }

    public function getYear(): ?int
    {
        return $this->first_air_date?->year;
    }

    public function getMonthName(): ?string
    {
        return $this->first_air_date?->format('F');
    }
}
