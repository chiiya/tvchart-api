<?php declare(strict_types=1);

namespace App\Filament\Tests\Feature;

use App\Domain\Models\TvShow;
use App\Filament\Resources\TvShowResource\Pages\ShowTvShow;
use Chiiya\FilamentAccessControl\Models\FilamentUser;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

final class ShowTvShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_escapes_imported_show_names(): void
    {
        $show = TvShow::factory()->create([
            'name' => '<script>alert(1)</script>',
            'original_name' => '<img src=x onerror=alert(2)>',
        ]);

        Livewire::test(ShowTvShow::class, ['record' => $show->getRouteKey()])
            ->assertOk()
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->assertDontSeeHtml('<img src=x onerror=alert(2)>')
            ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
            ->assertSeeHtml('(<em>&lt;img src=x onerror=alert(2)&gt;</em>)');
    }

    public function test_omits_original_name_when_it_matches_the_name(): void
    {
        $show = TvShow::factory()->create([
            'name' => 'Dark',
            'original_name' => 'Dark',
        ]);

        Livewire::test(ShowTvShow::class, ['record' => $show->getRouteKey()])
            ->assertOk()
            ->assertDontSeeHtml('<em>Dark</em>');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        // Not the package factory: it has no generics, so PHPStan types its results as a bare Model.
        $user = FilamentUser::query()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $user->givePermissionTo(Permission::create([
            'name' => 'shows.view',
            'guard_name' => 'filament',
        ]));
        $this->actingAs($user, 'filament');
    }
}
