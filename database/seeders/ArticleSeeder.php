<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ArticleSeeder extends Seeder
{
    /**
     * Seed sample articles and their tags.
     */
    public function run(): void
    {
        $writer = User::where('email', 'writer@aulab.it')->firstOrFail();

        $articles = [
            [
                'title' => 'Come proteggere i propri account online',
                'subtitle' => 'Le regole fondamentali per una maggiore sicurezza digitale.',
                'body' => 'Usare password uniche, attivare l’autenticazione a due fattori e mantenere aggiornati i dispositivi sono tre passi essenziali per proteggere i propri account online.',
                'image' => 'images/cybersecurity.jpg',
                'category' => 'tech',
                'tags' => ['cybersecurity', 'privacy'],
            ],
            [
                'title' => 'Phishing: come riconoscere una truffa',
                'subtitle' => 'Gli indizi che aiutano a smascherare un messaggio sospetto.',
                'body' => 'Link inattesi, richieste urgenti e indirizzi del mittente insoliti sono segnali tipici delle campagne di phishing. Prima di cliccare, verifica sempre la fonte.',
                'image' => 'images/phishing.jpg',
                'category' => 'tech',
                'tags' => ['phishing', 'sicurezza'],
            ],
            [
                'title' => 'La tecnologia che cambia il lavoro',
                'subtitle' => 'Opportunità e responsabilità nell’era digitale.',
                'body' => 'Le nuove tecnologie stanno trasformando il modo in cui lavoriamo. Formazione continua e consapevolezza aiutano a coglierne i vantaggi riducendo i rischi.',
                'image' => 'images/technology.jpg',
                'category' => 'economia',
                'tags' => ['tecnologia', 'lavoro'],
            ],
        ];

        foreach ($articles as $data) {
            $category = Category::where('name', $data['category'])->firstOrFail();

            $article = Article::updateOrCreate(
                ['slug' => Str::slug($data['title'])],
                [
                    'title' => $data['title'],
                    'subtitle' => $data['subtitle'],
                    'body' => $data['body'],
                    'image' => $data['image'],
                    'user_id' => $writer->id,
                    'category_id' => $category->id,
                    'is_accepted' => true,
                ]
            );

            $tagIds = collect($data['tags'])
                ->map(fn (string $name) => Tag::firstOrCreate(['name' => $name])->id)
                ->all();

            $article->tags()->sync($tagIds);
        }
    }
}
