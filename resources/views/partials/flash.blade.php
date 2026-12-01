{{-- Notification éphémère : déclenchée côté Livewire par $this->dispatch('notify', message: '...') ou par session('status') --}}
<div x-data="{ show: false, message: '', timer: null,
        open(msg) { this.message = msg; this.show = true; clearTimeout(this.timer); this.timer = setTimeout(() => this.show = false, 3500); } }"
     x-init="@if (session('status')) open(@js(session('status'))) @endif"
     x-on:notify.window="open($event.detail.message)"
     x-show="show" x-cloak x-transition.opacity
     class="flash toast" role="status" aria-live="polite">
    <x-icon name="check-circle" />
    <span x-text="message"></span>
</div>
