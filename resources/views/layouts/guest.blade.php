@props(['title' => null])
<x-portal-layout :title="$title" :noindex="true">
    <div class="mx-auto max-w-md py-10">
        <div class="glass-card rounded-3xl p-6 sm:p-8">
            <div class="surface-readable rounded-2xl p-6 text-slate-900">
                {{ $slot }}
            </div>
        </div>
    </div>
</x-portal-layout>
