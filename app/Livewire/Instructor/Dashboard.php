<?php

namespace App\Livewire\Instructor;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Espace formateur')]
class Dashboard extends Component
{
    public function render()
    {
        $user = Auth::user();
        $courseIds = $user->courses()->pluck('id');

        return view('livewire.instructor.dashboard', [
            'user' => $user,
            'stats' => [
                'courses' => $courseIds->count(),
                'published' => $user->courses()->published()->count(),
                'lessons' => Lesson::whereHas('section', fn ($q) => $q->whereIn('course_id', $courseIds))->count(),
                'students' => Enrollment::whereIn('course_id', $courseIds)->distinct('user_id')->count('user_id'),
            ],
            'recent' => Enrollment::whereIn('course_id', $courseIds)->with(['user', 'course'])
                ->latest('enrolled_at')->take(6)->get(),
            'courses' => $user->courses()->withCount(['lessons', 'enrollments'])->latest()->take(5)->get(),
        ]);
    }
}
