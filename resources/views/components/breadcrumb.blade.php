@props(['items' => []])
<nav aria-label="Breadcrumb">
    <ol class="flex flex-wrap items-center gap-2 text-sm text-stone">
        @foreach($items as $item)
            <li class="flex items-center gap-2">
                @if(!$loop->last)
                    @if(isset($item['url']))
                        <a class="hover:text-ink" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    @else
                        <span>{{ $item['label'] }}</span>
                    @endif
                    <span aria-hidden="true">/</span>
                @else
                    <span aria-current="page" class="font-bold text-ink">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
