@use(App\Http\Requests\ShopMessageRequest)
@use(App\Http\BusinessPage)
{{--
    The contact form, a plain post to the page's own host, mailed to the business and stored
    nowhere. A refused form comes back here with the sentence under its field and what was typed;
    a sent one with the thank-you in its place above the fields. The trap is out of sight and of
    assistive technology: only a machine fills it.
--}}
@if ($business['form'])
<section class="hosted-section" id="message">
    <h2>{{ __(BusinessPage::FORM.'title') }}</h2>
    @if ($formNotice !== null)<p class="hosted-form-notice" role="status">{{ $formNotice }}</p>@endif
    <form class="hosted-form" method="post" action="{{ $formAction }}">
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <div class="hosted-trap" aria-hidden="true"><label>{{ __(BusinessPage::FORM.'trap') }} <input type="text" name="{{ ShopMessageRequest::TRAP }}" tabindex="-1" autocomplete="off"></label></div>
        @foreach (['name' => 'name', 'contact' => 'off', 'message' => 'off'] as $field => $fills)
        @php($refused = $errors->first($field))
        <div class="hosted-field{{ $field === 'message' ? ' hosted-field-wide' : '' }}">
            <label for="message-{{ $field }}">{{ __(BusinessPage::FORM.$field) }}</label>
            @if ($field === 'message')
            <textarea id="message-{{ $field }}" name="{{ $field }}" rows="5" maxlength="{{ ShopMessageRequest::MESSAGE_MAX }}" required @if ($refused !== '')aria-invalid="true" aria-describedby="message-{{ $field }}-error"@endif>{{ old($field) }}</textarea>
            @else
            <input id="message-{{ $field }}" type="text" name="{{ $field }}" value="{{ old($field) }}" maxlength="{{ ShopMessageRequest::LINE_MAX }}" autocomplete="{{ $fills }}" required @if ($refused !== '')aria-invalid="true" aria-describedby="message-{{ $field }}-error"@endif>
            @endif
            @if ($refused !== '')<p class="hosted-field-error" id="message-{{ $field }}-error">{{ $refused }}</p>@endif
        </div>
        @endforeach
        <button type="submit">{{ __(BusinessPage::FORM.'send') }}</button>
    </form>
</section>
@endif
