<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Database\Seeder;

class RatingSeeder extends Seeder
{
    /**
     * Give every user a sample 1-5 rating for every book.
     */
    public function run(): void
    {
        $books = Book::all();

        foreach (User::all() as $user) {
            foreach ($books as $book) {
                Rating::firstOrCreate(
                    ['user_id' => $user->id, 'book_id' => $book->id],
                    ['rating' => random_int(1, 5)],
                );
            }
        }
    }
}
