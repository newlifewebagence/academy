<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Paginates;
use App\Models\Course;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Tous les cours')]
class Courses extends Component
{
    use Paginates;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'statut', except: '')]
    public string $status = '';

    public ?int $confirmingDelete = null;

    public function updated(): void
    {
        $this->resetPage();
    }

    public function togglePublish(int $id): void
    {
        $course = Course::findOrFail($id);
        $publish = ! $course->isPublished();
        $course->update([
            'status' => $publish ? 'published' : 'draft',
            'published_at' => $publish ? ($course->published_at ?? now()) : $course->published_at,
        ]);
        $this->dispatch('notify', message: $publish ? 'Cours publié.' : 'Cours dépublié.');
    }

    public function delete(int $id): void
    {
        Course::findOrFail($id)->delete();
        $this->confirmingDelete = null;
        $this->dispatch('notify', message: 'Cours supprimé.');
    }

    public function render()
    {
        return view('livewire.admin.courses', [
            'courses' => Course::with(['instructor', 'category'])->withCount(['lessons', 'enrollments'])
                ->when(trim($this->search) !== '', fn ($q) => $q->where('title', 'like', '%'.trim($this->search).'%'))
                ->when(array_key_exists($this->status, Course::STATUSES), fn ($q) => $q->where('status', $this->status))
                ->latest()->paginate(15),
        ]);
    }
}
