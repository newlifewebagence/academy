<?php

namespace App\Livewire\Instructor;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use App\Rules\ValidVideoUrl;
use App\Support\VideoEmbed;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class CourseEditor extends Component
{
    use WithFileUploads;

    public Course $course;

    #[Url(as: 'onglet', except: 'programme')]
    public string $tab = 'programme';

    // --- Informations du cours
    public string $title = '';

    public string $subtitle = '';

    public string $description = '';

    public $category_id = null;

    public string $level = 'debutant';

    public $price = 0;

    public $thumbnail = null;

    // --- Sections
    public string $newSection = '';

    public ?int $editingSectionId = null;

    public string $editingSectionTitle = '';

    // --- Leçon (création / modification)
    public bool $showLessonForm = false;

    public ?int $lessonId = null;

    public $lessonSectionId = null;

    public string $lessonTitle = '';

    public string $lessonUrl = '';

    public string $lessonDescription = '';

    public $lessonMinutes = null;

    public bool $lessonPreview = false;

    // --- Inscription d'un étudiant
    public string $studentEmail = '';

    public function mount(Course $course): void
    {
        $this->authorize('update', $course);
        $this->course = $course;
        $this->fillCourseForm();
    }

    private function fillCourseForm(): void
    {
        $this->title = $this->course->title;
        $this->subtitle = (string) $this->course->subtitle;
        $this->description = (string) $this->course->description;
        $this->category_id = $this->course->category_id;
        $this->level = $this->course->level;
        $this->price = $this->course->price;
    }

    // ===================================================== Informations

    public function saveCourse(): void
    {
        $this->authorize('update', $this->course);

        $data = $this->validate([
            'title' => ['required', 'string', 'min:4', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'level' => ['required', 'in:'.implode(',', array_keys(Course::LEVELS))],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [], [
            'title' => 'titre', 'subtitle' => 'sous-titre', 'category_id' => 'catégorie',
            'level' => 'niveau', 'price' => 'prix', 'thumbnail' => 'image de couverture',
        ]);

        unset($data['thumbnail']);
        $data['category_id'] = $data['category_id'] ?: null;

        if ($data['title'] !== $this->course->title) {
            $data['slug'] = Course::uniqueSlug($data['title'], $this->course->id);
        }

        if ($this->thumbnail) {
            if ($this->course->thumbnail_path) {
                Storage::disk('public')->delete($this->course->thumbnail_path);
            }
            $data['thumbnail_path'] = $this->thumbnail->store('courses', 'public');
            $this->thumbnail = null;
        }

        $this->course->update($data);
        $this->dispatch('notify', message: 'Informations du cours enregistrées.');
    }

    public function togglePublish(): void
    {
        $this->authorize('update', $this->course);

        if (! $this->course->isPublished() && $this->course->lessons()->count() === 0) {
            $this->addError('publish', 'Ajoutez au moins une leçon avant de publier le cours.');

            return;
        }

        $publish = ! $this->course->isPublished();
        $this->course->update([
            'status' => $publish ? 'published' : 'draft',
            'published_at' => $publish ? ($this->course->published_at ?? now()) : $this->course->published_at,
        ]);
        $this->dispatch('notify', message: $publish ? 'Cours publié : il est visible dans le catalogue.' : 'Cours repassé en brouillon.');
    }

    // ===================================================== Sections

    private function section(int $id): Section
    {
        return $this->course->sections()->findOrFail($id);
    }

    public function addSection(): void
    {
        $this->authorize('update', $this->course);
        $this->validate(['newSection' => ['required', 'string', 'max:160']], [], ['newSection' => 'titre de la section']);

        $this->course->sections()->create([
            'title' => $this->newSection,
            'position' => (int) $this->course->sections()->max('position') + 1,
        ]);
        $this->newSection = '';
    }

    public function editSection(int $id): void
    {
        $section = $this->section($id);
        $this->editingSectionId = $section->id;
        $this->editingSectionTitle = $section->title;
    }

    public function updateSection(): void
    {
        $this->authorize('update', $this->course);
        $this->validate(['editingSectionTitle' => ['required', 'string', 'max:160']], [], ['editingSectionTitle' => 'titre de la section']);

        $this->section($this->editingSectionId)->update(['title' => $this->editingSectionTitle]);
        $this->reset('editingSectionId', 'editingSectionTitle');
    }

    public function deleteSection(int $id): void
    {
        $this->authorize('update', $this->course);
        $this->section($id)->delete();
        $this->dispatch('notify', message: 'Section supprimée.');
    }

    public function moveSection(int $id, int $direction): void
    {
        $this->authorize('update', $this->course);
        $this->swap($this->course->sections()->get(), $id, $direction);
    }

    // ===================================================== Leçons

    private function lesson(int $id): Lesson
    {
        return Lesson::whereIn('section_id', $this->course->sections()->select('id'))->findOrFail($id);
    }

    public function newLesson(?int $sectionId = null): void
    {
        $this->authorize('update', $this->course);
        $this->resetLessonForm();

        // Premier ajout : on crée une section par défaut pour ne pas bloquer le formateur.
        if (! $this->course->sections()->exists()) {
            $this->course->sections()->create(['title' => 'Introduction', 'position' => 1]);
        }

        $this->lessonSectionId = $sectionId ?? $this->course->sections()->value('id');
        $this->showLessonForm = true;
    }

    public function editLesson(int $id): void
    {
        $lesson = $this->lesson($id);
        $this->resetValidation();
        $this->lessonId = $lesson->id;
        $this->lessonSectionId = $lesson->section_id;
        $this->lessonTitle = $lesson->title;
        $this->lessonUrl = $lesson->video_url;
        $this->lessonDescription = (string) $lesson->description;
        $this->lessonMinutes = $lesson->duration_seconds ? intdiv($lesson->duration_seconds, 60) : null;
        $this->lessonPreview = $lesson->is_preview;
        $this->showLessonForm = true;
    }

    public function closeLessonForm(): void
    {
        $this->resetLessonForm();
    }

    private function resetLessonForm(): void
    {
        $this->reset('showLessonForm', 'lessonId', 'lessonSectionId', 'lessonTitle', 'lessonUrl', 'lessonDescription', 'lessonMinutes', 'lessonPreview');
        $this->resetValidation();
    }

    public function saveLesson(): void
    {
        $this->authorize('update', $this->course);

        $this->validate([
            'lessonSectionId' => ['required', 'integer'],
            'lessonTitle' => ['required', 'string', 'max:160'],
            'lessonUrl' => ['required', 'string', 'max:500', new ValidVideoUrl],
            'lessonDescription' => ['nullable', 'string', 'max:5000'],
            'lessonMinutes' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'lessonPreview' => ['boolean'],
        ], [], [
            'lessonSectionId' => 'section', 'lessonTitle' => 'titre', 'lessonUrl' => 'lien de la vidéo',
            'lessonDescription' => 'description', 'lessonMinutes' => 'durée',
        ]);

        $section = $this->section((int) $this->lessonSectionId);
        $video = VideoEmbed::parse($this->lessonUrl);

        $data = [
            'section_id' => $section->id,
            'title' => $this->lessonTitle,
            'description' => $this->lessonDescription ?: null,
            'video_provider' => $video['provider'],
            'video_url' => trim($this->lessonUrl),
            'video_id' => $video['id'],
            'video_hash' => $video['hash'],
            'duration_seconds' => $this->lessonMinutes !== null && $this->lessonMinutes !== '' ? (int) $this->lessonMinutes * 60 : null,
            'is_preview' => $this->lessonPreview,
        ];

        if ($this->lessonId) {
            $lesson = $this->lesson($this->lessonId);
            if ($lesson->section_id !== $section->id) {
                $data['position'] = (int) $section->lessons()->max('position') + 1;
            }
            $lesson->update($data);
            $message = 'Leçon mise à jour.';
        } else {
            Lesson::create($data + ['position' => (int) $section->lessons()->max('position') + 1]);
            $message = 'Leçon ajoutée.';
        }

        $this->resetLessonForm();
        $this->dispatch('notify', message: $message);
    }

    public function deleteLesson(int $id): void
    {
        $this->authorize('update', $this->course);
        $this->lesson($id)->delete();
        $this->dispatch('notify', message: 'Leçon supprimée.');
    }

    public function moveLesson(int $id, int $direction): void
    {
        $this->authorize('update', $this->course);
        $lesson = $this->lesson($id);
        $this->swap($lesson->section->lessons()->get(), $id, $direction);
    }

    /** Échange la position d'un élément avec son voisin, puis renumérote. */
    private function swap($items, int $id, int $direction): void
    {
        $items = $items->values();
        $index = $items->search(fn ($item) => $item->id === $id);
        $target = $index === false ? null : $index + ($direction < 0 ? -1 : 1);

        if ($target === null || $target < 0 || $target >= $items->count()) {
            return;
        }

        $ordered = $items->all();
        [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];

        foreach ($ordered as $position => $item) {
            $item->update(['position' => $position + 1]);
        }
    }

    /** Détection en direct du fournisseur vidéo pendant la saisie. */
    #[Computed]
    public function detectedVideo(): ?array
    {
        if (trim($this->lessonUrl) === '') {
            return null;
        }

        try {
            return VideoEmbed::parse($this->lessonUrl);
        } catch (InvalidArgumentException) {
            return ['provider' => null, 'id' => null, 'hash' => null];
        }
    }

    // ===================================================== Étudiants

    public function enrollStudent(): void
    {
        $this->authorize('update', $this->course);
        $this->validate(['studentEmail' => ['required', 'email']], [], ['studentEmail' => 'adresse e-mail']);

        $student = User::where('email', $this->studentEmail)->first();

        if (! $student) {
            $this->addError('studentEmail', "Aucun compte n'existe avec cette adresse. Demandez à l'administrateur de le créer.");

            return;
        }

        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => $student->id, 'course_id' => $this->course->id],
            ['enrolled_at' => now()],
        );

        $this->studentEmail = '';
        $this->dispatch('notify', message: $enrollment->wasRecentlyCreated
            ? "{$student->name} est inscrit(e) au cours."
            : "{$student->name} était déjà inscrit(e).");
    }

    public function unenroll(int $enrollmentId): void
    {
        $this->authorize('update', $this->course);
        $this->course->enrollments()->findOrFail($enrollmentId)->delete();
        $this->dispatch('notify', message: 'Inscription retirée.');
    }

    public function render()
    {
        $this->course->refresh();

        $enrollments = $this->course->enrollments()->with('user')->latest('enrolled_at')->get();
        $lessonCount = $this->course->lessons()->count();

        return view('livewire.instructor.course-editor', [
            'sections' => $this->course->sections()->with(['lessons', 'quiz' => fn ($q) => $q->withCount('questions')])->get(),
            'categories' => Category::orderBy('position')->get(),
            'enrollments' => $enrollments,
            'lessonCount' => $lessonCount,
            'progress' => $enrollments->mapWithKeys(fn ($e) => [$e->id => $this->course->progressFor($e->user)]),
            'studentSuggestions' => User::where('role', Role::Etudiant)
                ->whereNotIn('id', $enrollments->pluck('user_id'))->orderBy('name')->limit(200)->get(['name', 'email']),
        ])->title('Modifier · '.$this->course->title);
    }
}
