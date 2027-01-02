@use(App\Http\BusinessPage)
{{--
    The share button. It stays hidden until its script runs, since it does nothing without one, and
    hands on the page's own address, the head's canonical link, never a link's preselection or tag.
--}}
@if ($business['share'])
<div class="hosted-sharing">
    <button type="button" class="hosted-share" data-title="{{ $shareTitle }}" data-copied="{{ __(BusinessPage::SHARE_COPIED) }}" data-by-hand="{{ __(BusinessPage::SHARE_BY_HAND) }}" hidden><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3m0 0L8 7m4-4 4 4M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg>{{ __(BusinessPage::SHARE) }}</button>
    <span class="hosted-share-said" role="status"></span>
</div>
@endif
