<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            ['title' => 'الخيميائي', 'author' => 'باولو كويلو', 'description' => 'رواية عن البحث عن الكنز...', 'genres' => ['رواية', 'فلسفة']],
            ['title' => '1984', 'author' => 'جورج أورويل', 'description' => 'ديستوبيا كلاسيكية...', 'genres' => ['رواية', 'سياسة']],
            ['title' => 'قوة العادات', 'author' => 'تشارلز دوهيغ', 'description' => 'كتاب تطوير ذاتي...', 'genres' => ['تطوير ذاتي']],
            // أضف 20-30 كتاباً هنا
        ];
        foreach ($books as $book) {
            Book::updateOrCreate(['title' => $book['title']], $book);
        }
    }
}
