@props([
    'class' => 'mb-4',
])

@if (session('status'))
    <div {{ $attributes->merge(['class' => $class.' rounded-md bg-green-50 p-4 text-sm text-green-800 border border-green-200']) }}>
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div {{ $attributes->merge(['class' => $class.' rounded-md bg-red-50 p-4 text-sm text-red-800 border border-red-200']) }}>
        {{ session('error') }}
    </div>
@endif
