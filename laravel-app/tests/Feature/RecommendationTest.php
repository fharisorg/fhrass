<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Rating;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    use RefreshDatabase;

    private function asTokenUser(): static
    {
        return $this->withToken(User::factory()->create()->createToken('test')->plainTextToken);
    }

    public function test_guests_get_a_json_401(): void
    {
        $this->get('/api/recommendations')->assertUnauthorized()->assertJsonStructure(['message']);
    }

    public function test_recommendations_are_returned_and_cached(): void
    {
        Http::fake(['*/recommend' => Http::response(['recommendations' => [['id' => 1]]])]);
        $this->asTokenUser();

        $expected = ['success' => true, 'data' => [['id' => 1]]];
        $this->getJson('/api/recommendations')->assertOk()->assertExactJson($expected);
        $this->getJson('/api/recommendations')->assertOk()->assertExactJson($expected);
        Http::assertSentCount(1);
    }

    public function test_failures_return_an_empty_list_and_are_not_cached(): void
    {
        Http::fakeSequence()
            ->pushFailedConnection()
            ->push('error', 500)
            ->push(['recommendations' => [['id' => 2]]]);
        $this->asTokenUser();

        $this->getJson('/api/recommendations')->assertOk()->assertJsonPath('data', []);
        $this->getJson('/api/recommendations')->assertOk()->assertJsonPath('data', []);
        $this->getJson('/api/recommendations')->assertOk()->assertJsonPath('data', [['id' => 2]]);
    }

    public function test_seeders_create_books_and_ratings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['رواية', 'سياسة'], Book::where('title', '1984')->firstOrFail()->genres);
        $this->assertSame(Book::count(), Rating::count());
    }
}
