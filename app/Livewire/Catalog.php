<?php

namespace App\Livewire;

use App\Livewire\Concerns\Paginates;
use App\Models\Category;
use App\Models\Course;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.public')]
#[Title('Catalogue des cours')]
class Catalog extends Component
{
    use Paginates;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'categorie', except: '')]
    public string $category = '';

    #[Url(as: 'niveau', except: '')]
    public string $level = '';

    #[Url(as: 'prix', except: '')]
    public string $price = '';

    #[Url(as: 'tri', except: 'recents')]
    public string $sort = 'recents';

    public function updated(string $property): void
    {
        $this->resetPage();
    }

    public function setCategory(string $slug): void
    {
        $this->category = $slug;
        $this->resetPage();
    }

    public function render()
    {
        $courses = Course::published()
            ->with(['category', 'instructor'])
            ->withCount(['lessons', 'enrollments'])
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($this->search)).'%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)
                    ->orWhere('subtitle', 'like', $term)
                    ->orWhere('description', 'like', $term));
            })
            ->when($this->category !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $this->category)))
            ->when(array_key_exists($this->level, Course::LEVELS), fn ($q) => $q->where('level', $this->level))
            ->when($this->price === 'gratuit', fn ($q) => $q->where('price', 0))
            ->when($this->price === 'payant', fn ($q) => $q->where('price', '>', 0));

        $courses = match ($this->sort) {
            'populaires' => $courses->orderByDesc('enrollments_count'),
            'prix-croissant' => $courses->orderBy('price'),
            'prix-decroissant' => $courses->orderByDesc('price'),
            default => $courses->latest('published_at'),
        };

        return view('livewire.catalog', [
            'courses' => $courses->paginate(12),
            'categories' => Category::orderBy('position')->get(),
        ]);
    }
}
