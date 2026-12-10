<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', [
            'title' => 'Laravel 基礎課程',
            'description' => '從路由、Blade、Eloquent 到自動化測試，用 Laravel 做出第一個網站。',
            'canonical' => route('courses.laravel'),
        ])
    </head>
    <body class="min-h-screen bg-terminal text-ink antialiased">
        <main class="mx-auto flex min-h-svh w-full max-w-2xl flex-col gap-12 px-6 py-12">
            <x-home-button />

            <header class="flex flex-col gap-3">
                <div class="flex items-center gap-4">
                    <img src="{{ Vite::asset('resources/images/Laravel.png') }}" alt="Laravel" class="size-12 shrink-0 rounded-sm" />
                    <flux:heading size="xl" level="1" class="term-title">Laravel 基礎</flux:heading>
                </div>
                <flux:text>從路由、Blade、Eloquent 到自動化測試，用 Laravel 做出第一個網站。</flux:text>
            </header>

            <section class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">適合對象</flux:heading>
                <flux:text>學過基本 PHP 與 HTML，想開始用 Laravel 做網站的人。</flux:text>
            </section>

            <section class="flex flex-col gap-4">
                <flux:heading size="lg" level="2">課程大綱</flux:heading>
                <ol class="grid gap-3 sm:grid-cols-2">
                    @foreach (['路由與控制器', 'Blade', '資料庫遷移與 Eloquent', '表單確認', '認證', '自動化測試'] as $unit)
                        <li class="term-card flex items-center gap-3 p-4">
                            <span class="text-phosphor">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <flux:text>{{ $unit }}</flux:text>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">講師</flux:heading>
                <flux:text>
                    Recca Chao，後端開發者、講師與社群推廣者。擔任 Taiwan Kotlin User Group 管理者與 Taiwan Digital Rogue 共同主辦人，自 2024 年起授課，主題涵蓋 Laravel、Kotlin、n8n 工作流程自動化與網站安全。曾在 LaravelConf Taiwan、COSCUP、JCConf Taiwan 與各地 DevFest 分享。
                </flux:text>
            </section>
            <section id="contact" class="term-card flex flex-col gap-4 bg-surface p-6">
                <flux:heading size="lg" level="2">聯繫我上課</flux:heading>

                @if (session('success'))
                    <flux:callout variant="success" icon="check-circle" heading="{{ session('success') }}" />
                @endif

                <form method="POST" action="{{ route('courses.laravel.inquiries.store') }}" class="flex flex-col gap-4">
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
        </main>
        @fluxScripts
    </body>
</html>
