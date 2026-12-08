{{-- A sidebar item: a link, or a menu that opens (a plugin's own menu, or a core group: Users, Tools, Settings). Links inside a menu have no icon. --}}
@if ($it['type'] === 'link')
<a @class(['nav-link', 'active' => $it['active']]) href="{{ $it['url'] }}" @if ($it['active']) aria-current="page" @endif>@unless ($nested ?? false)<x-ti :name="$it['icon']" />@endunless{{ __($it['label']) }}</a>
@else
@php $gid = $it['id'] ?? 'sub-'.$it['key']; $open = $it['active'] || ! in_array($gid, $closed, true); @endphp
<div @class(['vx-sub', 'has-active' => $it['active']])><button class="nav-link vx-group-btn vx-sub-btn" type="button" data-group="{{ $gid }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-{{ $gid }}"><x-ti :name="$it['icon']" /><span class="grow">{{ __($it['label']) }}</span><x-ti name="chevron-down" /></button>
<div class="vx-group-list vx-sub-list" id="nav-{{ $gid }}" @unless ($open) hidden @endunless>
@foreach ($it['links'] as $l)@include('admin.nav-item', ['it' => $l, 'closed' => $closed, 'nested' => true])@endforeach
</div></div>
@endif
