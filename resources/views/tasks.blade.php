<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $title }}</title>

    @vite(['resources/css/app.css'])
</head>
<body>
    <x-viewport>
        <div class="p-4 text-4xl text-center border-b border-gray-400">
            {{ $title }}
        </div>

        <div class="flex flex-col gap-1 mt-2 text-2xl">
            @foreach ($tasks as $task)
                @php
                    $label = is_array($task)
                        ? collect($task)->map(fn ($v, $k) => is_int($k) ? $v : "{$k}: {$v}")->implode(', ')
                        : (string) ($task ?? '');
                    $label = preg_replace_callback('/^[ \t]+/', fn ($m) => str_repeat("\u{00A0}", strlen($m[0])), $label);
                @endphp
                @if (trim($label) === '')
                    <div class="flex items-end">
                        <div class="w-8 h-8 mx-2"></div>
                        <div class="flex-1 pt-1 pl-2 leading-tight">&nbsp;</div>
                    </div>
                @else
                    <div class="flex items-end">
                        <div class="w-8 h-8 mx-2 border border-gray-400"></div>

                        <div class="flex-1 pt-1 pl-2 leading-tight border-b border-gray-400 whitespace-pre-wrap">{{ $label }}</div>
                    </div>
                @endif
            @endforeach
        </div>
    </x-viewport>
</body>
</html>
