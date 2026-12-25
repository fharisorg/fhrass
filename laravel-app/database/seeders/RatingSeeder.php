<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample ratings so the recommender has something to learn from. Every sample
 * reader likes one genre best. Real users are never touched.
 */
class RatingSeeder extends Seeder
{
    private const GENRES = ['خيال علمي', 'تطوير ذاتي', 'جريمة', 'فلسفة', 'سياسة', 'تاريخ', 'أدب عربي'];

    private const READERS_PER_GENRE = 4;

    public function run(): void
    {
        $books = Book::all();

        if ($testUser = User::where('email', 'test@example.com')->first()) {
            $this->rate($testUser, $books, 'خيال علمي');
        }

        foreach (self::GENRES as $g => $genre) {
            for ($i = 1; $i <= self::READERS_PER_GENRE; $i++) {
                $number = $g * self::READERS_PER_GENRE + $i;
                $reader = User::firstOrCreate(
                    ['email' => "reader{$number}@example.com"],
                    ['name' => "Sample Reader {$number}", 'password' => Str::random(40)],
                );
                $this->rate($reader, $books, $genre);
            }
        }
    }

    /**
     * Rates about 40% of the books. Choices come from a hash, not a random
     * number, so seeding again gives the same ratings instead of adding more.
     */
    private function rate(User $user, iterable $books, string $favourite): void
    {
        foreach ($books as $book) {
            $hash = crc32("{$user->email}|{$book->title}");

            if ($hash % 10 >= 4) {
                continue;
            }

            $variation = intdiv($hash, 10);
            $rating = in_array($favourite, $book->genres, true) ? 4 + $variation % 2 : 1 + $variation % 3;

            Rating::firstOrCreate(['user_id' => $user->id, 'book_id' => $book->id], ['rating' => $rating]);
        }
    }
}
