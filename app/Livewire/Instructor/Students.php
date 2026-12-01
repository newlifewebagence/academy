<?php

namespace App\Livewire\Instructor;

use App\Livewire\Concerns\Paginates;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Mes étudiants')]
class Students extends Component
{
    use Paginates;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'cours', except: '')]
    public string $course = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $courses = Auth::user()->courses()->orderBy('title')->get(['id', 'title']);

        $enrollments = Enrollment::whereIn('course_id', $courses->pluck('id'))
            ->when($this->course !== '', fn ($q) => $q->where('course_id', (int) $this->course))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->with(['user', 'course'])
            ->latest('enrolled_at')
            ->paginate(15);

        return view('livewire.instructor.students', [
            'courses' => $courses,
            'enrollments' => $enrollments,
        ]);
    }
}
