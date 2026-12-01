@props(['course'])
<a href="{{ route('courses.show', $course) }}" {{ $attributes->merge(['class' => 'course-card']) }}>
    <x-course-thumb :course="$course">
        @if ($course->category)
            <span class="badge"
                style="background:#fff;color:{{ $course->category->color }}">{{ $course->category->name }}</span>
        @endif
    </x-course-thumb>
    <div class="course-body">
        <h3>{{ $course->title }}</h3>
        @if ($course->subtitle)
            <p class="small muted mb-0">{{ \Illuminate\Support\Str::limit($course->subtitle, 90) }}</p>
        @endif
        <div class="course-meta">
            <span><x-icon name="play" class="icon-sm" /> {{ $course->lessons_count ?? $course->lessons()->count() }}
                leçons</span>
            <span><x-icon name="layers" class="icon-sm" /> {{ $course->levelLabel() }}</span>
        </div>
        <div class="course-foot">
            <span class="small muted truncate">{{ $course->instructor->name }}</span>
            <span class="price">{{ $course->priceLabel() }}</span>
        </div>
    </div>
</a>
