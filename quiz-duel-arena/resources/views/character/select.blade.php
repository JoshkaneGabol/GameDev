@extends('layouts.app')

@section('content')
<div class="relative min-h-screen overflow-hidden">
    <div class="animated-bg absolute inset-0 w-full h-full -z-10"></div>
    <div class="max-w-2xl mx-auto py-12">
    <h1 class="text-3xl font-bold mb-6 text-center text-slate-900 dark:text-slate-100">Choose Your Avatar</h1>
    <form method="POST" action="{{ route('character.select.save') }}" class="space-y-6">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($characters as $char)
            @php $inputId = 'character_class_' . $char['class']; @endphp
            <label for="{{ $inputId }}" class="character-card block border border-white/10 dark:border-white/20 rounded-lg p-6 cursor-pointer hover:shadow-lg dark:hover:shadow-white/10 transition bg-white/5 dark:bg-black/20 {{ old('character_class') == $char['class'] ? 'ring-2 ring-blue-500 selected-character' : '' }}">
                <input id="{{ $inputId }}" type="radio" name="character_class" value="{{ $char['class'] }}" class="hidden" {{ old('character_class') == $char['class'] ? 'checked' : '' }} required>
                <div class="flex flex-col items-center">
                    <img src="/avatars/{{ $char['class'] }}.png" alt="{{ $char['name'] }} Avatar" class="w-24 h-24 mb-3 rounded-full border-2 border-white/20 dark:border-white/30 bg-stone-800 dark:bg-slate-700 object-cover">
                    <div class="text-xl font-semibold mb-2 text-slate-900 dark:text-slate-100">{{ $char['name'] }}</div>
                    <div class="text-gray-400 dark:text-slate-400 mb-2">{{ $char['desc'] }}</div>
                </div>
            </label>
            @endforeach
        </div>
        <div class="flex justify-center">
            <button type="submit" class="px-6 py-2 bg-blue-600 dark:bg-blue-500 text-white rounded hover:bg-blue-700 dark:hover:bg-blue-600">Select Character</button>
        </div>
    </form>
    <script type="module" src="/resources/js/character.js"></script>
</div>
@endsection
