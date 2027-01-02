@use(App\Http\BusinessPage)
<section class="hosted-flow" aria-labelledby="book">
    <h2 class="hosted-flow-title{{ $business['design'] === 'photo' ? '' : ' hosted-sr' }}" id="book">{{ __(BusinessPage::FLOW_TITLE) }}</h2>
    @include('booking.mount')
</section>
