<?php declare(strict_types=1);

namespace App\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * App\Domain\Models\TvEpisode.
 *
 * @property array<array-key, mixed>|null $locked_fields
 * @property Carbon|null $created_at
 * @property CarbonImmutable|null $first_air_date
 * @property string|null $name
 * @property int $number
 * @property string|null $overview
 * @property int|null $runtime
 * @property TvSeason $show
 * @property string|null $still
 * @property int $tmdb_id
 * @property int $tv_season_id
 * @property int|null $tvdb_id
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static>|TvEpisode newModelQuery()
 * @method static Builder<static>|TvEpisode newQuery()
 * @method static Builder<static>|TvEpisode query()
 *
 * @mixin \Eloquent
 */
class TvEpisode extends Model
{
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

    /**
     * One-To-Many: One TV episode belongs to one TV season.
     *
     * @return BelongsTo<TvSeason, $this>
     */
    public function show(): BelongsTo
    {
        return $this->belongsTo(TvSeason::class, 'tv_season_id');
    }
}
