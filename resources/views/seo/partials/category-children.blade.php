{{-- Recursively render nested categories for crawler prerendering. Depth is capped in CategoryTreeService as well. --}}
<div class="child-categories">
    @foreach($categories as $child)
    <div style="margin-bottom: 16px; margin-left: {{ ($depth - 1) * 16 }}px;">
        <h3>{{ $child['name'] }}</h3>
        @if(!empty($child['sites']))
        <div class="sites">
            @foreach($child['sites'] as $site)
            <a href="{{ $site['url'] }}" class="site" target="_blank" rel="noopener noreferrer">
                @if($site['favicon_url'])
                <img src="{{ $site['favicon_url'] }}" alt="" loading="lazy" width="20" height="20">
                @endif
                <span class="title">{{ $site['title'] }}</span>
            </a>
            @endforeach
        </div>
        @endif
        @if(!empty($child['children']) && $depth < 8)
        @include('seo.partials.category-children', ['categories' => $child['children'], 'depth' => $depth + 1])
        @endif
    </div>
    @endforeach
</div>
