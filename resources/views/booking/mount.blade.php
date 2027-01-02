{{-- The boot config, the second script where the page has one, the mount element and the bundle. --}}
        <script type="application/json" id="kr-config">{!! $config !!}</script>
@if ($listed !== null)
        <script type="application/json" id="{{ $listId }}">{!! $listed !!}</script>
@endif
@if ($notice !== null)
        <script type="application/json" id="{{ $noticeId }}">{!! $notice !!}</script>
@endif
        <div class="kr-booking" data-theme="{{ $theme }}"@foreach ($mount as $name => $value)@continue($value === null) {{ $name }}="{{ $value }}"@endforeach><noscript>{{ __('pages.noscript') }}</noscript></div>
        <script src="{{ $embedScript }}" async></script>
