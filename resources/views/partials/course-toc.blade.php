{{--
    Programme du cours (barre latérale du lecteur et des QCM).
    Variables : $items (Course::curriculum()), $stats (Course::progressStats()), $canLearn, $currentType ('lesson'|'quiz'), $currentId
--}}
<aside class="player-side" aria-label="Programme du cours">
    <h2>Programme du cours</h2>
    <nav class="toc">
        @php $lastSection = null; @endphp
        @foreach ($items as $item)
            @if ($item['section']->id !== $lastSection)
                <div class="toc-section">{{ $item['section']->title }}</div>
                @php $lastSection = $item['section']->id; @endphp
            @endif
            @php
                $isQuiz = $item['type'] === 'quiz';
                $done = in_array($item['model']->id, $isQuiz ? $stats['quizIds'] : $stats['lessonIds'], true);
                $current = $item['type'] === $currentType && $item['model']->id === $currentId;
                $open = $canLearn || (! $isQuiz && $item['model']->is_preview);
            @endphp
            @if ($open)
                <a href="{{ $item['url'] }}" @class(['on' => $current, 'toc-quiz' => $isQuiz]) @if ($current) aria-current="page" @endif>
            @else
                <a aria-disabled="true" @class(['toc-quiz' => $isQuiz]) style="color:#9AA8B6;cursor:not-allowed">
            @endif
                <span @class(['toc-state', 'done' => $done, 'current' => $current && ! $done])>
                    @if ($done)<x-icon name="check" class="icon-sm" />@elseif (! $open)<x-icon name="lock" class="icon-sm" />@endif
                </span>
                <span class="grow">
                    @if ($isQuiz)<span class="badge badge-orange" style="margin-right:6px">QCM</span>@endif{{ $item['title'] }}
                </span>
                @if ($isQuiz)
                    <span class="xs muted">{{ $item['model']->questions_count }} q.</span>
                @elseif ($item['model']->durationLabel())
                    <span class="xs muted">{{ $item['model']->durationLabel() }}</span>
                @endif
            </a>
        @endforeach
    </nav>
</aside>
