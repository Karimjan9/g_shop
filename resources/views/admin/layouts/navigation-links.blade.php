@foreach ($navItems as $item)
    <a href="{{ route('admin.resources.index', ['resource' => $item['key']], false) }}" class="workspace-menu-link {{ $activeKey === $item['key'] ? 'is-active' : '' }}" x-show="navMatches(@js($navSearchPrefix.' '.$item['label'].' '.$item['key']))" @if($activeKey === $item['key']) aria-current="page" @endif>
        <x-admin.nav-icon :name="$item['key']" /><span>{{ $item['label'] }}</span>
    </a>
@endforeach
