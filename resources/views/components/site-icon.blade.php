@props(['logo' => null])
<link rel="icon" href="{{ $logo ? asset('storage/'.$logo) : asset('gym-icon.svg') }}">
