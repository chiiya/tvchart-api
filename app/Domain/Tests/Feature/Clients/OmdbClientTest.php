<?php declare(strict_types=1);

namespace App\Domain\Tests\Feature\Clients;

use App\Domain\Clients\OmdbClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class OmdbClientTest extends TestCase
{
    public function test_connection_failures_do_not_expose_the_api_key(): void
    {
        config(['tv-chart.omdb.key' => 'secret-omdb-key']);
        // The default failure message ends with the full request URL, like real cURL errors.
        Http::fake(['www.omdbapi.com*' => Http::failedConnection()]);

        try {
            resolve(OmdbClient::class)->getShow('tt0944947');
            $this->fail('Expected a connection failure.');
        } catch (ConnectionException $exception) {
            $this->assertStringContainsString('www.omdbapi.com', $exception->getMessage());
            $this->assertStringNotContainsString('secret-omdb-key', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }
    }
}
