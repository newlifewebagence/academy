<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.public')]
#[Title('Formation en ligne')]
class Home extends Component
{
    public function render()
    {
        return view('livewire.home', [
            'featured' => Course::published()->with(['category', 'instructor'])->withCount('lessons')
                ->latest('published_at')->take(4)->get(),
            'categories' => Category::withCount(['courses' => fn ($q) => $q->published()])
                ->orderBy('position')->get(),
            'stats' => [
                'courses' => Course::published()->count(),
                'instructors' => User::where('role', Role::Formateur)->count(),
                'students' => User::where('role', Role::Etudiant)->count(),
            ],
        ]);
    }
}
