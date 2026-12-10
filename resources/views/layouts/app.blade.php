@props(['title' => null])
<x-portal-layout :title="$title">
    {{ $slot }}
</x-portal-layout>
