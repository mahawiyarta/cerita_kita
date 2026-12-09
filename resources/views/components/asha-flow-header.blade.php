{{-- Dikerjakan oleh: Asha --}}
@props(['back', 'title', 'icon' => 'images/uc-asha/session-back.svg'])
<header class="asha-topbar">
    <a href="{{ $back }}" aria-label="Kembali"><img src="{{ asset($icon) }}" alt=""></a>
    <h1>{{ $title }}</h1>
</header>
