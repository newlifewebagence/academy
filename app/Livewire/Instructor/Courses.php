<?php

namespace App\Livewire\Instructor;

use App\Livewire\Concerns\Paginates;
use App\Models\Category;
use App\Models\Course;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Mes cours')]
class Courses extends Component
{
    use Paginates;

    #[Url(as: 'nouveau', except: false)]
    public bool $showCreate = false;

    public string $title = '';

    public $category_id = null;

    public string $level = 'debutant';

    public $price = 0;

    public ?int $confirmingDelete = null;

    public function create()
    {
        $data = $this->validate([
            'title' => ['required', 'string', 'min:4', 'max:160'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'level' => ['required', 'in:'.implode(',', array_keys(Course::LEVELS))],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], [], ['title' => 'titre', 'category_id' => 'catégorie', 'level' => 'niveau', 'price' => 'prix']);

        $data['category_id'] = $data['category_id'] ?: null;

        $course = Auth::user()->courses()->create($data + [
            'slug' => Course::uniqueSlug($data['title']),
            'status' => 'draft',
        ]);

        return $this->redirectRoute('formateur.courses.edit', $course);
    }

    public function delete(int $id): void
    {
        $course = Course::findOrFail($id);
        $this->authorize('delete', $course);
        $course->delete();
        $this->confirmingDelete = null;
        $this->dispatch('notify', message: 'Cours supprimé.');
    }

    public function render()
    {
        return view('livewire.instructor.courses', [
            'courses' => Auth::user()->courses()->with('category')->withCount(['lessons', 'enrollments'])
                ->latest()->paginate(10),
            'categories' => Category::orderBy('position')->get(),
        ]);
    }
}
