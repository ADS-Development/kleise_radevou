@use(App\Http\BusinessPage)
@if ($business['faq'] !== [])
<section class="hosted-section" id="faq">
    <h2>{{ __(BusinessPage::FAQ) }}</h2>
    <div class="hosted-faq">
        @foreach ($business['faq'] as $item)<details><summary>{{ $item['question'] }}</summary><p>{{ $item['answer'] }}</p></details>@endforeach
    </div>
</section>
@endif
