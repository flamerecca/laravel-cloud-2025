@props(['topic'])

<a
    href="{{ route('newsletter.show', $topic->slug()) }}"
    class="term-card topic-card flex h-full items-center gap-4 p-4"
    style="--topic-accent: {{ $topic->accent() }}"
>
    <img src="{{ Vite::asset($topic->logo()) }}" alt="" class="size-12 shrink-0 rounded-sm" />
    <div class="flex flex-1 flex-col gap-1">
        <flux:heading level="2">{{ $topic->title() }}</flux:heading>
        <flux:text>{{ $topic->description() }}</flux:text>
    </div>
    <span class="topic-card-arrow text-xl text-phosphor" aria-hidden="true">→</span>
</a>
