<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Administration')]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.admin.dashboard', [
            'stats' => [
                'students' => User::where('role', Role::Etudiant)->count(),
                'instructors' => User::where('role', Role::Formateur)->count(),
                'courses' => Course::count(),
                'published' => Course::published()->count(),
                'lessons' => Lesson::count(),
                'enrollments' => Enrollment::count(),
                'enrollments_30' => Enrollment::where('enrolled_at', '>=', now()->subDays(30))->count(),
            ],
            'latestUsers' => User::latest()->take(6)->get(),
            'drafts' => Course::where('status', 'draft')->with('instructor')->withCount('lessons')->latest()->take(5)->get(),
        ]);
    }
}
