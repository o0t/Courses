@props(['user', 'size' => 'sm'])
@php
    $hasPhoto = $user?->avatar && $user->avatar !== 'user.png';
    $initials = mb_strtoupper(mb_substr($user?->first_name ?? '?', 0, 1).mb_substr($user?->last_name ?? '', 0, 1));
    $colors = ['blue', 'azure', 'indigo', 'purple', 'pink', 'red', 'orange', 'yellow', 'lime', 'green', 'teal', 'cyan'];
    $color = $colors[($user?->id ?? 0) % count($colors)];
@endphp
@if ($hasPhoto)
    <span {{ $attributes->class(["avatar avatar-{$size}"]) }} style="background-image: url({{ asset('user_avatar/'.$user->avatar) }})"></span>
@else
    <span {{ $attributes->class(["avatar avatar-{$size} bg-{$color}-lt"]) }}>{{ $initials }}</span>
@endif
