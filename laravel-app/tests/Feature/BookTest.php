<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Rating;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BookSeeder::class);
        $this->user = User::factory()->create();
    }

    public function test_guests_cannot_list_or_rate(): void
    {
        $this->getJson('/api/books')->assertUnauthorized();
        $this->putJson('/api/books/1/rating', ['rating' => 5])->assertUnauthorized();
        $this->deleteJson('/api/books/1/rating')->assertUnauthorized();
    }

    public function test_books_are_paginated_with_my_rating_and_the_average(): void
    {
        $book = Book::orderBy('title')->first();
        Rating::create(['user_id' => $this->user->id, 'book_id' => $book->id, 'rating' => 5]);
        Rating::create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'rating' => 2]);
        Sanctum::actingAs($this->user);

        $this->getJson('/api/books')->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('total', Book::count())
            ->assertJsonPath('data.0.id', $book->id)
            ->assertJsonPath('data.0.my_rating', 5)
            ->assertJsonPath('data.0.average_rating', 3.5)
            ->assertJsonPath('data.0.ratings_count', 2)
            ->assertJsonPath('data.1.my_rating', null)
            ->assertJsonPath('data.1.average_rating', null);
        $this->getJson('/api/books?page=3')->assertJsonCount(Book::count() - 24, 'data');
    }

    public function test_search_matches_title_and_author(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/books?search='.urlencode('أجاثا'))->assertJsonPath('total', 2);
        $this->getJson('/api/books?search=1984')->assertJsonPath('total', 1);
        $this->getJson('/api/books?search=zzz')->assertOk()->assertJsonPath('data', []);
    }

    public function test_rating_can_be_set_changed_and_removed_without_touching_others(): void
    {
        $other = Rating::create(['user_id' => User::factory()->create()->id, 'book_id' => 1, 'rating' => 1]);
        Sanctum::actingAs($this->user);

        $this->putJson('/api/books/1/rating', ['rating' => 5])->assertOk()
            ->assertExactJson(['my_rating' => 5, 'ratings_count' => 2, 'average_rating' => 3]);
        $this->putJson('/api/books/1/rating', ['rating' => 2])->assertOk()
            ->assertExactJson(['my_rating' => 2, 'ratings_count' => 2, 'average_rating' => 1.5]);
        $this->deleteJson('/api/books/1/rating')->assertOk()
            ->assertExactJson(['my_rating' => null, 'ratings_count' => 1, 'average_rating' => 1]);
        $this->assertModelExists($other);
    }

    public function test_invalid_ratings_are_rejected(): void
    {
        Sanctum::actingAs($this->user);

        foreach ([0, 6, 2.5, 'x', null] as $rating) {
            $this->putJson('/api/books/1/rating', ['rating' => $rating])->assertUnprocessable();
        }
        $this->putJson('/api/books/9999/rating', ['rating' => 3])->assertNotFound();
        $this->assertSame(0, Rating::count());
    }

    public function test_rating_refreshes_recommendations(): void
    {
        Http::fakeSequence()
            ->push(['recommendations' => [['book_id' => 1]]])
            ->push(['recommendations' => [['book_id' => 2]]])
            ->push(['recommendations' => [['book_id' => 3]]]);
        Sanctum::actingAs($this->user);

        $this->getJson('/api/recommendations')->assertJsonPath('data.*.id', [1]);
        $this->putJson('/api/books/1/rating', ['rating' => 5]);
        $this->getJson('/api/recommendations')->assertJsonPath('data.*.id', [2]);
        $this->deleteJson('/api/books/1/rating');
        $this->getJson('/api/recommendations')->assertJsonPath('data.*.id', [3]);
    }
}
