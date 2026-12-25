<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Rating;
use App\Models\User;
use Database\Seeders\BookSeeder;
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
        Http::fake(['*/recommend' => Http::response(['recommendations' => [
            ['book_id' => 3, 'score' => 4.5],
            ['book_id' => 999, 'score' => 4.2],
            ['book_id' => 1],
        ]])]);
        $this->seed(BookSeeder::class);
        $this->asTokenUser();

        foreach (range(1, 2) as $ignored) {
            $this->getJson('/api/recommendations')->assertOk()
                ->assertJsonPath('data.*.id', [3, 1])
                ->assertJsonPath('data.*.score', [4.5, null])
                ->assertJsonPath('data.0.title', Book::find(3)->title)
                ->assertJsonPath('data.0.genres', Book::find(3)->genres);
        }
        Http::assertSentCount(1);
    }

    public function test_failures_return_an_empty_list_and_are_not_cached(): void
    {
        Http::fakeSequence()
            ->pushFailedConnection()
            ->push('error', 500)
            ->push(['recommendations' => [['book_id' => 2]]]);
        $this->seed(BookSeeder::class);
        $this->asTokenUser();

        $this->getJson('/api/recommendations')->assertOk()->assertJsonPath('data', []);
        $this->getJson('/api/recommendations')->assertOk()->assertJsonPath('data', []);
        $this->getJson('/api/recommendations')->assertOk()->assertJsonPath('data.*.id', [2]);
    }

    public function test_seeders_create_books_and_ratings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = fn () => [User::count(), Book::count(), Rating::count()];
        $first = $counts();

        $this->assertSame(['رواية', 'سياسة'], Book::where('title', '1984')->firstOrFail()->genres);
        $testUser = User::where('email', 'test@example.com')->firstOrFail();
        $rated = Rating::where('user_id', $testUser->id)->count();
        $this->assertGreaterThan(0, $rated);
        $this->assertLessThan(Book::count(), $rated);

        $this->seed(DatabaseSeeder::class); // safe to run again
        $this->assertSame($first, $counts());
    }
}
