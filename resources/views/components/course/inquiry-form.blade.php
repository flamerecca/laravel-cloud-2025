@props(['course'])

<section id="contact" class="term-card flex flex-col gap-4 bg-surface p-6">
    <flux:heading size="lg" level="2">聯繫我上課</flux:heading>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle" heading="{{ session('success') }}" />
    @endif

    <form method="POST" action="{{ route($course->pageRoute().'.inquiries.store') }}" class="flex flex-col gap-4">
        @csrf
        <flux:input name="name" label="姓名" :value="is_string(old('name')) ? old('name') : ''" maxlength="100" required />
        <flux:input name="email" type="email" label="Email" :value="is_string(old('email')) ? old('email') : ''" maxlength="255" required />
        <flux:textarea name="message" label="想學什麼、目前程度" rows="5" maxlength="2000" required>{{ is_string(old('message')) ? old('message') : '' }}</flux:textarea>

        {{-- Honeypot: people never see it, form-filling bots do. --}}
        <div class="absolute -left-[9999px]" aria-hidden="true">
            <input type="text" name="hp_field" tabindex="-1" autocomplete="off">
        </div>

        <flux:button type="submit" variant="primary" class="self-start">聯繫我上課</flux:button>
        <flux:text class="text-sm text-ink-muted">資料只用於回覆課程詢問。</flux:text>
    </form>
</section>
