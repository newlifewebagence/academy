<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\VideoEmbed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // --- Administrateur : identifiants lus dans .env (ADMIN_EMAIL / ADMIN_PASSWORD)
        $adminEmail = env('ADMIN_EMAIL');
        $adminPassword = env('ADMIN_PASSWORD');

        if (! $adminEmail || ! $adminPassword) {
            if (! app()->environment('local', 'testing')) {
                $this->command?->error('Définissez ADMIN_EMAIL et ADMIN_PASSWORD dans .env avant de lancer le seeder.');

                return;
            }
            $adminEmail = $adminEmail ?: 'support@newlife-webagence.com';
            $adminPassword = $adminPassword ?: 'password';
        }

        tap(User::updateOrCreate(['email' => $adminEmail], [
            'name' => 'Administrateur NewLife',
            'role' => Role::Admin,
            'password' => Hash::make($adminPassword),
        ]))->markEmailAsVerified();

        // --- Catégories
        $categories = collect([
            ['Marketing digital', '#0B4DA2'],
            ['Développement web', '#1597CF'],
            ['Photographie & vidéo', '#F39200'],
            ['Graphisme & design', '#7A3FB8'],
            ['Community management', '#0E7A4B'],
        ])->mapWithKeys(fn ($c, $i) => [$c[0] => Category::updateOrCreate(
            ['slug' => Str::slug($c[0])],
            ['name' => $c[0], 'color' => $c[1], 'position' => $i + 1],
        )]);

        // Les comptes et cours de démonstration ne sont créés qu'en local.
        if (! app()->environment('local')) {
            return;
        }

        $formateur = tap(User::updateOrCreate(['email' => 'formateur@newlife-webagence.com'], [
            'name' => 'Formateur Démo',
            'role' => Role::Formateur,
            'password' => Hash::make('password'),
            'bio' => "Formateur NewLife Academy (compte de démonstration).",
        ]))->markEmailAsVerified();

        $etudiant = tap(User::updateOrCreate(['email' => 'etudiant@newlife-webagence.com'], [
            'name' => 'Étudiant Démo',
            'role' => Role::Etudiant,
            'password' => Hash::make('password'),
        ]))->markEmailAsVerified();

        // Vidéo de démonstration publique (lecteur Vimeo) — à remplacer par vos propres vidéos.
        $demoVideo = 'https://vimeo.com/76979871';
        $video = VideoEmbed::parse($demoVideo);

        $courses = [
            [
                'title' => 'Les fondamentaux du marketing digital',
                'subtitle' => 'Comprendre les leviers en ligne pour attirer et fidéliser vos clients.',
                'category' => 'Marketing digital', 'level' => 'debutant', 'price' => 0,
                'sections' => [
                    'Bienvenue' => ['Présentation de la formation', 'Le parcours client en ligne'],
                    'Les leviers essentiels' => ['Référencement naturel (SEO)', 'Publicité en ligne', 'E-mailing'],
                ],
            ],
            [
                'title' => 'Créer un site vitrine avec WordPress',
                'subtitle' => "De l'hébergement à la mise en ligne, pas à pas.",
                'category' => 'Développement web', 'level' => 'intermediaire', 'price' => 45000,
                'sections' => [
                    'Préparer son projet' => ['Nom de domaine et hébergement', 'Installer WordPress'],
                    'Construire le site' => ['Choisir et configurer un thème', 'Créer ses pages', 'Mettre en ligne'],
                ],
            ],
            [
                'title' => 'Photographie événementielle',
                'subtitle' => 'Réussir ses photos de cérémonies, conférences et remises de diplômes.',
                'category' => 'Photographie & vidéo', 'level' => 'debutant', 'price' => 30000,
                'sections' => [
                    'Les bases' => ['Régler son appareil', 'La lumière en intérieur'],
                    'Sur le terrain' => ['Composer un portrait de groupe', 'Le tri et la retouche'],
                ],
            ],
        ];

        foreach ($courses as $data) {
            $course = Course::updateOrCreate(['slug' => Str::slug($data['title'])], [
                'user_id' => $formateur->id,
                'category_id' => $categories[$data['category']]->id,
                'title' => $data['title'],
                'subtitle' => $data['subtitle'],
                'description' => $data['subtitle']."\n\nCours de démonstration : remplacez les vidéos par vos propres contenus depuis l'espace formateur.",
                'level' => $data['level'],
                'price' => $data['price'],
                'status' => 'published',
                'published_at' => now(),
            ]);

            if ($course->sections()->exists()) {
                continue;
            }

            $sp = 0;
            foreach ($data['sections'] as $sectionTitle => $lessons) {
                $section = $course->sections()->create(['title' => $sectionTitle, 'position' => ++$sp]);
                foreach ($lessons as $lp => $lessonTitle) {
                    $section->lessons()->create([
                        'title' => $lessonTitle,
                        'video_provider' => $video['provider'],
                        'video_url' => $demoVideo,
                        'video_id' => $video['id'],
                        'video_hash' => $video['hash'],
                        'duration_seconds' => (8 + $lp * 3) * 60,
                        'is_preview' => $sp === 1 && $lp === 0,
                        'position' => $lp + 1,
                    ]);
                }
            }
        }

        Enrollment::firstOrCreate(
            ['user_id' => $etudiant->id, 'course_id' => Course::where('slug', Str::slug($courses[0]['title']))->value('id')],
            ['enrolled_at' => now()],
        );
    }
}
