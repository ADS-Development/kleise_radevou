<?php

use App\Application\Clock;
use App\Application\Notification\PlatformMessenger;
use App\Http\Controllers\ShopMessageController;
use App\Http\Requests\ShopMessageRequest;
use App\Http\Requests\ShopPageRequest;
use App\Infrastructure\Db\ShopPageRecords;
use App\Models\User;
use App\Site\SiteLanguage;
use App\Tenancy\PageDesign;
use App\Tenancy\Profile;
use App\Tenancy\ShopPage;
use App\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FixedClock;
use Tests\Support\RecordingPlatformMessages;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * The owner's say over the business page: its layout, the parts turned on and off, and the texts
 * only it carries, saved on /admin/settings/page and read on GET /; the terms on GET /terms; the
 * optional details, a search result's title and sentence, the links and the owner's Google codes,
 * with the consent banner and GET /cookies an Analytics id brings; the
 * contact form on POST /message, mailed to the business; and the head a shared link's preview is
 * drawn from. A tenant that saved nothing has today's page.
 */

beforeEach(function () {
    $this->withoutVite();
    seedDemo();
    $this->seam = new RecordingPlatformMessages;
    app()->instance(PlatformMessenger::class, $this->seam);
});

/** @param  array<string, mixed>  $stored */
function shopPageIs(PageDesign $design, array $stored = []): void
{
    settingsOf('luna')->update(['page_design' => $design->value, 'page' => json_encode((object) $stored)]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function shopPageBody(array $overrides = []): array
{
    return [
        'design' => 'photo', 'parts' => [...ShopPage::startingParts(PageDesign::Photo), 'team' => false], 'tagline' => 'Cuts and colour',
        'offer_title' => null, 'offer_text' => null, 'offer_until' => null, 'reviews' => [], 'faq' => [], 'terms' => null,
        ...array_fill_keys([...array_keys(ShopPage::DETAILS), ...ShopPageRequest::CONTACT], null), ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $body
 * @return TestResponse<Response>
 */
function shopPageSave(TestCase $test, array $body, string $email = 'owner@luna.example'): TestResponse
{
    return $test->actingAs(User::query()->where('email', $email)->sole())->from(tenantUrl('luna', '/admin/settings/page'))
        ->json('PUT', tenantUrl('luna', '/admin/settings/page'), $body, ['X-Inertia' => 'true']);
}

function shopXPath(TestCase $test, string $path = '/'): DOMXPath
{
    return new DOMXPath(documentOf($test->get(tenantUrl('luna', $path))->assertOk()));
}

/** @return list<string> */
function shopAttributes(DOMXPath $xpath, string $query): array
{
    $values = [];

    foreach ($xpath->query($query) ?: [] as $node) {
        $values[] = (string) $node->nodeValue;
    }

    return $values;
}

it('shows a tenant that saved nothing today\'s page: the title block first, no menu, no price list, no form, and no terms', function () {
    $xpath = shopXPath($this);

    expect(shopAttributes($xpath, '//main/*[1]/@class'))->toBe(['hosted-intro'])
        ->and($xpath->query('//*[contains(@class, "hosted-menu") or contains(@class, "hosted-hero") or contains(@class, "hosted-card") or @id="prices" or @id="message" or @id="faq" or @id="reviews"]'))->toHaveCount(0)
        ->and($xpath->query('//footer//a[contains(@href, "/terms")]'))->toHaveCount(0);

    $this->get(tenantUrl('luna', '/terms'))->assertNotFound();
});

it('draws each layout with one h1, one booking flow and the same services, and lists the prices by a link that chooses the service and keeps the channel', function (PageDesign $design) {
    shopPageIs($design, ['parts' => ['prices' => true, 'menu' => true]]);
    $xpath = shopXPath($this, '/en?ch=instagram');
    $id = DB::table('tenant_luna.services')->where('online', true)->orderBy('sort')->orderBy('id')->pluck('id')->map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->first();

    expect($xpath->query('//h1'))->toHaveCount(1)
        ->and($xpath->query('//div[@class="kr-booking"]'))->toHaveCount(1)
        ->and(shopAttributes($xpath, '//section[@id="prices"]//a/@href'))->toContain('?service='.$id.'&ch=instagram#book')
        ->and(shopAttributes($xpath, '//nav[@class="hosted-menu"]/a/@href'))->toContain('#prices');

    foreach (shopAttributes($xpath, '//nav[@class="hosted-menu"]/a/@href') as $href) {
        expect($xpath->query('//*[@id="'.substr($href, 1).'"]'))->toHaveCount(1);
    }
})->with(PageDesign::cases());

it('leaves a part turned off out of the page and out of the structured data, and never the flow', function () {
    settingsOf('luna')->update(['phone' => '210 1234567', 'city' => 'Athens', 'about' => 'Since 1998.']);
    shopPageIs(PageDesign::Photo, ['parts' => array_fill_keys(ShopPage::PARTS, false)]);
    $xpath = shopXPath($this);
    $data = json_decode(implode('', shopAttributes($xpath, '//script[@type="application/ld+json"]')), true);

    expect($xpath->query('//main/*'))->toHaveCount(1)
        ->and(shopAttributes($xpath, '//main/*/@class'))->toBe(['hosted-flow'])
        ->and($data)->not->toHaveKeys(['telephone', 'address', 'openingHoursSpecification'])
        ->and($xpath->query('//*[contains(@class, "hosted-hero-acts")]/a'))->toHaveCount(1);
});

it('shows a layout asked for in the address without saving it, and the saved one for a word that is none', function () {
    expect(shopXPath($this, '/?design=side')->query('//aside[@class="hosted-card"]'))->toHaveCount(1)
        ->and(shopXPath($this, '/?design=side')->query('//section[@id="prices"]'))->toHaveCount(1)
        ->and(shopXPath($this, '/?design=neon')->query('//section[@class="hosted-intro"]'))->toHaveCount(1)
        ->and(shopXPath($this, '/?design[]=side')->query('//section[@class="hosted-intro"]'))->toHaveCount(1)
        ->and(settingsOf('luna')->value('page_design'))->toBe('classic');
});

it('keeps an offer through its last day on the tenant\'s clock and drops it the day after', function (string $now, int $shown) {
    app()->instance(Clock::class, new FixedClock(new DateTimeImmutable($now, new DateTimeZone('UTC'))));
    shopPageIs(PageDesign::Classic, ['offer_title' => 'Two for one', 'offer_until' => '2027-01-31']);

    expect(shopXPath($this)->query('//section[@class="hosted-offer"]'))->toHaveCount($shown);
})->with([
    'its last evening in Athens' => ['2027-01-31T21:30:00Z', 1],
    'past midnight in Athens, still the 31st in UTC' => ['2027-01-31T22:30:00Z', 0],
]);

it('prints what the owner typed as text, never as markup', function () {
    $typed = '<script>alert(1)</script>';
    shopPageIs(PageDesign::Classic, ['tagline' => $typed, 'offer_title' => $typed, 'reviews' => [['text' => $typed, 'name' => $typed]], 'faq' => [['question' => $typed, 'answer' => $typed]], 'terms' => $typed]);

    foreach (['/', '/terms'] as $path) {
        $this->get(tenantUrl('luna', $path))->assertOk()->assertDontSee($typed, false)->assertSee($typed);
    }
});

it('describes the page to a search engine and a shared link: the owner\'s line, the picture, its address and its two languages\', and keeps the customer\'s own pages out', function () {
    settingsOf('luna')->update(['cover_path' => 'tenants/luna/cover-1.jpg']);
    shopPageIs(PageDesign::Classic, ['tagline' => 'Cuts & colour', 'terms' => 'Be on time.']);
    $xpath = shopXPath($this, '/el?design=side&ch=instagram');

    expect(shopAttributes($xpath, '//meta[@name="description"]/@content'))->toBe(['Cuts & colour'])
        ->and(shopAttributes($xpath, '//meta[@property="og:description"]/@content'))->toBe(['Cuts & colour'])
        ->and(shopAttributes($xpath, '//meta[@property="og:image"]/@content'))->toBe([tenantUrl('luna', '/images/cover-1.jpg')])
        ->and(shopAttributes($xpath, '//link[@rel="canonical"]/@href'))->toBe([tenantUrl('luna', '/el')])
        ->and(shopAttributes($xpath, '//link[@rel="alternate"]/@hreflang'))->toBe(['en', 'el'])
        ->and(shopAttributes($xpath, '//meta[@name="robots"]/@content'))->toBe([])
        ->and(shopAttributes(shopXPath($this, '/my-bookings'), '//meta[@name="robots"]/@content'))->toBe(['noindex'])
        ->and(shopAttributes(shopXPath($this, '/my-bookings'), '//meta[starts-with(@property, "og:")]/@content'))->toBe([])
        ->and(shopAttributes(shopXPath($this, '/el'), '//footer//a[contains(@href, "/terms")]/@href'))->toBe(['/el/terms'])
        ->and(shopAttributes(shopXPath($this, '/el/terms'), '//header/a/@href'))->toBe(['/el', '/el#book']);
});

it('describes a page whose owner wrote nothing by its name, and by About\'s first words where there is one', function () {
    expect(shopAttributes(shopXPath($this, '/en'), '//meta[@name="description"]/@content'))->toBe(['Book an appointment online: Luna Hair Studio.'])
        ->and(shopAttributes(shopXPath($this, '/el'), '//meta[@name="description"]/@content'))->toBe([__('pages.business.description', ['business' => 'Luna Hair Studio'], 'el')]);

    settingsOf('luna')->update(['about' => str_repeat("Long\nwords ", 40)]);
    $description = shopAttributes(shopXPath($this, '/en'), '//meta[@name="description"]/@content')[0];

    expect($description)->toStartWith('Long words Long')->toEndWith('...')->and(mb_strlen($description))->toBeLessThanOrEqual(160);
});

it('mails a visitor\'s message to the public email with their address as the reply-to, and thanks them on the page in its language', function () {
    settingsOf('luna')->update(['public_email' => 'hello@luna.example']);
    shopPageIs(PageDesign::Classic, ['parts' => ['form' => true]]);

    $this->from(tenantUrl('luna', '/en'))->post(tenantUrl('luna', '/en/message'), ['name' => "Ada\nSubject: x", 'contact' => 'ada@example.test', 'message' => "Hello\nthere"])
        ->assertRedirect(tenantUrl('luna', '/en').'#message');
    $this->get(tenantUrl('luna', '/en'))->assertSee(__(ShopMessageController::SENT, [], 'en'));

    expect($this->seam->sent)->toHaveCount(1)
        ->and($this->seam->sent[0]->toAddress)->toBe('hello@luna.example')
        ->and($this->seam->sent[0]->replyTo)->toBe('ada@example.test')
        ->and($this->seam->sent[0]->body)->toContain('Ada Subject: x')->toContain("Hello\nthere");
});

it('mails every owner where there is no public email, and a phone makes no reply-to', function () {
    shopPageIs(PageDesign::Classic, ['parts' => ['form' => true]]);
    $this->post(tenantUrl('luna', '/message'), ['name' => 'Ada', 'contact' => '6900000000', 'message' => 'Hello'])->assertRedirect();

    expect(array_column($this->seam->sent, 'toAddress'))->toBe(['owner@luna.example'])->and($this->seam->sent[0]->replyTo)->toBeNull();
});

it('sends nothing for a form that is off, a filled trap, a field left empty, or past the limit', function () {
    $good = ['name' => 'Ada', 'contact' => 'ada@example.test', 'message' => 'Hello'];
    $this->post(tenantUrl('luna', '/message'), $good)->assertNotFound();

    shopPageIs(PageDesign::Classic, ['parts' => ['form' => true]]);
    $this->post(tenantUrl('luna', '/message'), [...$good, ShopMessageRequest::TRAP => 'x'])->assertSessionHas('flash.message', ShopMessageController::SENT);
    $this->post(tenantUrl('luna', '/en/message'), [...$good, 'contact' => ' '])
        ->assertRedirect(tenantUrl('luna', '/en').'#message')->assertSessionHasErrors(['contact' => __('pages.business.form.errors.contact', [], 'en')]);
    $this->followingRedirects()->post(tenantUrl('luna', '/en/message'), [...$good, 'contact' => ' '])->assertSee('value="Ada"', false)->assertSee('id="message-contact-error"', false);

    expect($this->seam->sent)->toBe([]);

    // The four posts above spent four of the hour's five.
    $this->post(tenantUrl('luna', '/message'), $good);
    $this->post(tenantUrl('luna', '/message'), $good)->assertSessionHas('flash.message', ShopMessageController::TOO_MANY);

    expect($this->seam->sent)->toHaveCount(1);
});

it('serves the screen with the page as saved, the starting parts and a link per layout, and saves the whole choice', function () {
    $owner = User::query()->where('email', 'owner@luna.example')->sole();
    $this->actingAs($owner)->get(tenantUrl('luna', '/admin/settings/page'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('ShopPage')->has('strings.page')
            ->where('page.design', 'classic')->where('page.parts', ShopPage::startingParts(PageDesign::Classic))
            ->where('designs.1', ['value' => 'photo', 'parts' => ShopPage::startingParts(PageDesign::Photo), 'opens_on_services' => 'never', 'href' => tenantUrl('luna', '/?design=photo')]));

    $body = shopPageBody(['offer_title' => 'Two for one', 'offer_until' => '2027-01-31', 'reviews' => [['text' => 'Great', 'name' => 'Ada']], 'faq' => [['question' => 'Parking?', 'answer' => 'Yes.']], 'terms' => "One.\n\nTwo."]);
    shopPageSave($this, $body)->assertRedirect()->assertSessionHas('flash.kind', 'success');
    $saved = app(ShopPageRecords::class)->read(Tenant::query()->where('slug', 'luna')->sole());

    expect(['design' => $saved->design->value, ...$saved->stored(), ...array_fill_keys(ShopPageRequest::CONTACT, null)])->toEqual($body);
});

it('refuses a body it cannot keep with the field\'s sentence and writes nothing', function (array $wrong, string $field) {
    /** @var array<string, mixed> $wrong */
    shopPageSave($this, shopPageBody($wrong))->assertStatus(400)->assertJsonPath('data.field', $field);

    expect(settingsOf('luna')->value('page'))->toBe('{}');
})->with([
    'an unknown layout' => [['design' => 'neon'], 'design'],
    'a part missing' => [['parts' => ['menu' => true]], 'parts.share'],
    'an offer with a day and no title' => [['offer_until' => '2027-01-31'], 'offer_title'],
    'a day that is none' => [['offer_title' => 'x', 'offer_until' => '2027-02-31'], 'offer_until'],
    'half a review' => [['reviews' => [['text' => 'Great', 'name' => '']]], 'reviews.0.name'],
    'too many questions' => [['faq' => array_fill(0, ShopPage::QUESTIONS + 1, ['question' => 'a', 'answer' => 'b'])], 'faq'],
    'an Analytics id of another shape' => [['analytics' => 'UA-12345'], 'analytics'],
    'a Search Console code with markup' => [['search_console' => '"><script>'], 'search_console'],
    'a map that is no secure link' => [['maps' => 'ftp://maps.example'], 'maps'],
    'a map past its length' => [['maps' => 'https://maps.example/'.str_repeat('a', ShopPage::DETAILS['maps'])], 'maps'],
    'a handle for a link' => [['youtube' => 'luna_hair'], 'youtube'],
    'an email for a link' => [['instagram' => 'hello@luna.example'], 'instagram'],
    'a website with no secure address' => [['website' => 'http://luna.example'], 'website'],
    'a script as a link' => [['youtube' => 'javascript:alert(1)'], 'youtube'],
    'a public email that is none' => [['public_email' => 'hello'], 'public_email'],
    'a line too long' => [['tagline' => str_repeat('a', ShopPage::TAGLINE_MAX + 1)], 'tagline'],
]);

it('keeps the screen and its save from a staff user', function () {
    addTenantUser('staff@luna.example', 'staff');
    shopPageSave($this, shopPageBody(), 'staff@luna.example')->assertForbidden();

    expect(settingsOf('luna')->value('page_design'))->toBe('classic');
});

it('prints the owner\'s own title, sentence and Search Console code in the head, and no cookie question without an Analytics id', function () {
    $code = 'abcDEF_123-4567890abcdefghij';
    shopPageIs(PageDesign::Classic, ['tagline' => 'The line', 'seo_title' => 'Luna, hair in Athens', 'seo_description' => 'Cuts and colour since 1998.', 'search_console' => $code]);
    $xpath = shopXPath($this);

    expect(shopAttributes($xpath, '//title'))->toBe(['Luna, hair in Athens'])
        ->and(shopAttributes($xpath, '//meta[@property="og:title"]/@content'))->toBe(['Luna, hair in Athens'])
        ->and(shopAttributes($xpath, '//meta[@name="description"]/@content'))->toBe(['Cuts and colour since 1998.'])
        ->and(shopAttributes($xpath, '//meta[@name="google-site-verification"]/@content'))->toBe([$code])
        ->and($xpath->query('//*[contains(@class, "site-consent")]'))->toHaveCount(0);

    $this->get(tenantUrl('luna', '/cookies'))->assertNotFound();
});

it('links the phone, the email, the social pages and the owner\'s own map in every layout, and none with the contact part off', function (PageDesign $design) {
    settingsOf('luna')->update(['phone' => '210 1234567', 'public_email' => 'hello@luna.example', 'address_line1' => 'Ermou 1', 'city' => 'Athens', 'instagram' => 'https://instagram.com/luna']);
    $links = ['tiktok' => 'https://tiktok.com/@luna', 'youtube' => 'https://youtube.com/@luna', 'linkedin' => 'https://linkedin.com/company/luna', 'maps' => 'https://maps.app.goo.gl/luna'];
    shopPageIs($design, $links);
    $xpath = shopXPath($this);
    $hrefs = shopAttributes($xpath, '//a/@href');
    $data = json_decode(implode('', shopAttributes($xpath, '//script[@type="application/ld+json"]')), true);

    expect($hrefs)->toContain('tel:2101234567', 'mailto:hello@luna.example', 'https://instagram.com/luna', ...array_values($links))
        ->and(implode(' ', $hrefs))->not->toContain('google.com/maps')
        ->and($data)->toHaveKey('hasMap', $links['maps'])
        ->and(is_array($data) ? $data['sameAs'] : [])->toBe(['https://instagram.com/luna', $links['tiktok'], $links['youtube'], $links['linkedin']]);

    shopPageIs($design, [...$links, 'parts' => ['contact' => false]]);
    $off = shopAttributes(shopXPath($this), '//a/@href');

    expect(array_intersect(['tel:2101234567', 'mailto:hello@luna.example', ...array_values($links)], $off))->toBe([]);
})->with(PageDesign::cases());

it('gives the map link a pill of its own where there is no address', function () {
    settingsOf('luna')->update(['address_line1' => null, 'address_line2' => null, 'city' => null, 'postal_code' => null, 'country' => null]);
    shopPageIs(PageDesign::Classic, ['maps' => 'https://maps.app.goo.gl/luna']);

    expect(shopAttributes(shopXPath($this, '/en'), '//a[@href="https://maps.app.goo.gl/luna"]'))->toBe(['Find us on Google Maps']);
});

it('asks about cookies on the business page alone once an Analytics id is saved, loading nothing itself', function (PageDesign $design) {
    shopPageIs($design, ['analytics' => 'G-ABC1234567', 'terms' => 'Be on time.']);
    $xpath = shopXPath($this, '/en');

    expect(shopAttributes($xpath, '//section[contains(@class, "site-consent")]/@data-measurement-id'))->toBe(['G-ABC1234567'])
        ->and($xpath->query('//section[contains(@class, "site-consent")][@hidden]'))->toHaveCount(1)
        ->and(shopAttributes($xpath, '//button/@data-consent-choice'))->toBe(['granted', 'denied'])
        ->and(shopAttributes($xpath, '//footer//a[@class="site-consent-settings"]/@href'))->toHaveCount(1)
        ->and(implode(' ', shopAttributes($xpath, '//script/@src')))->not->toContain('google')
        ->and($xpath->query('//section[contains(@class, "site-consent")]'))->toHaveCount(1);

    $name = Tenant::query()->where('slug', 'luna')->sole()->name;

    foreach (SiteLanguage::cases() as $language) {
        $this->get(tenantUrl('luna', '/'.$language->value.'/cookies'))->assertOk()
            ->assertSee(pageSentence('pages.business.cookies.text', ['business' => $name], $language))->assertDontSee('data-measurement-id', false);
    }

    $this->get(tenantUrl('luna', '/terms'))->assertOk()->assertDontSee('data-measurement-id', false);
    $this->get(tenantUrl('luna', '/my-bookings'))->assertDontSee('data-measurement-id', false);
})->with(PageDesign::cases());

it('runs no owner\'s code on the demo, whose admin is open to anyone', function () {
    config(['site.demo_slug' => 'luna']);
    shopPageIs(PageDesign::Classic, ['analytics' => 'G-ABC1234567', 'search_console' => 'abcDEF_123-4567890abcdefghij']);

    $this->get(tenantUrl('luna', '/'))->assertOk()->assertDontSee('data-measurement-id', false)->assertDontSee('google-site-verification', false);
    $this->get(tenantUrl('luna', '/cookies'))->assertNotFound();
});

it('reads the details as they are pasted, and shares the contact fields with Settings', function () {
    shopPageSave($this, shopPageBody([
        'search_console' => '<meta name="google-site-verification" content="abcDEF_123-4567890abcdefghij" />', 'analytics' => ' g-abc1234567 ',
        'tiktok' => 'tiktok.com/@luna', 'youtube' => 'Https://youtube.com/@luna', 'linkedin' => 'HTTP://linkedin.com/company/luna', 'instagram' => 'www.instagram.com/luna', 'phone' => '210 1234567', 'public_email' => 'hello@luna.example',
    ]))->assertSessionHasNoErrors()->assertRedirect();

    $row = settingsOf('luna')->first();
    $page = app(ShopPageRecords::class)->read(Tenant::query()->where('slug', 'luna')->sole());

    expect($page->details)->toBe(['search_console' => 'abcDEF_123-4567890abcdefghij', 'analytics' => 'G-ABC1234567', 'tiktok' => 'https://tiktok.com/@luna', 'youtube' => 'https://youtube.com/@luna', 'linkedin' => 'https://linkedin.com/company/luna'])
        ->and($row?->instagram)->toBe('https://www.instagram.com/luna')
        ->and($row?->phone)->toBe('210 1234567')
        ->and($row?->public_email)->toBe('hello@luna.example')
        ->and($row?->facebook)->toBeNull();
});

it('leaves out a stored code or link of another shape', function () {
    expect(ShopPage::of(PageDesign::Classic, ['analytics' => 'UA-1"><script>', 'search_console' => 'short', 'maps' => 'javascript:alert(1)', 'seo_title' => 'Kept'])->details)->toBe(['seo_title' => 'Kept']);
});

it('writes a contact field only where the save moved it, so neither screen undoes what the other saved', function () {
    settingsOf('luna')->update(['phone' => '1', 'instagram' => 'https://instagram.com/old']);
    $was = ['phone' => '1', 'instagram' => 'https://instagram.com/old'];
    settingsOf('luna')->update(['phone' => '2']);

    shopPageSave($this, shopPageBody([...$was, 'instagram' => null, 'was' => $was]))->assertSessionHasNoErrors();
    expect(settingsOf('luna')->value('phone'))->toBe('2')->and(settingsOf('luna')->value('instagram'))->toBeNull();

    $body = [
        'currency' => 'EUR', 'theme' => 'violet', 'checkout_ttl_min' => 15, 'approval_ttl_hours' => 48, 'payment_ttl_hours' => 24, 'reminder_lead_hours' => 24, 'start_interval_min' => 15, 'emails_off' => [],
        ...array_fill_keys(Profile::FIELDS, null), 'phone' => '1', 'about' => 'New', 'was' => [...array_fill_keys(Profile::FIELDS, null), 'phone' => '1'],
    ];
    $this->actingAs(User::query()->where('email', 'owner@luna.example')->sole())->put(tenantUrl('luna', '/admin/settings'), $body)->assertSessionHasNoErrors();
    expect(settingsOf('luna')->value('phone'))->toBe('2')->and(settingsOf('luna')->value('about'))->toBe('New');
});

it('offers the page\'s own address to share in every layout, whatever link it was opened by, and neither the button nor its script with the part off', function (PageDesign $design) {
    shopPageIs($design);
    $xpath = shopXPath($this, '/el?ch=instagram&design='.$design->value);

    expect($xpath->query('//button[@class="hosted-share"][@hidden]'))->toHaveCount(1)
        ->and(shopAttributes($xpath, '//link[@rel="canonical"]/@href'))->toBe([tenantUrl('luna', '/el')])
        ->and(shopAttributes($xpath, '//button/@data-copied | //button/@data-by-hand'))->toBe([__('pages.business.share_copied', [], 'el'), __('pages.business.share_by_hand', [], 'el')]);

    shopPageIs($design, ['parts' => ['share' => false]]);
    expect(shopXPath($this)->query('//*[contains(@class, "hosted-shar")]'))->toHaveCount(0);
})->with(PageDesign::cases());

it('puts the services right under a short opening on the booking layout, before the offer and the photos, and keeps them there with every part off', function () {
    settingsOf('luna')->update(['cover_path' => 'luna/cover.png', 'gallery_paths' => '{luna/one.png,luna/two.png}']);
    shopPageIs(PageDesign::Booking, ['offer_title' => 'Two for one']);
    $xpath = shopXPath($this);

    expect(array_slice(shopAttributes($xpath, '//main/*/@class'), 0, 4))->toBe(['hosted-top', 'hosted-flow', 'hosted-offer', 'hosted-section'])
        ->and($xpath->query('//section[@class="hosted-top"]/img'))->toHaveCount(1)
        ->and($xpath->query('//section[@id="photos"]//img'))->toHaveCount(2)
        ->and($xpath->query('//nav[@class="hosted-menu"] | //section[@id="prices"]'))->toHaveCount(0);

    shopPageIs(PageDesign::Booking, ['parts' => array_fill_keys(ShopPage::PARTS, false)]);
    expect(shopAttributes(shopXPath($this), '//main/*/@class'))->toBe(['hosted-top', 'hosted-flow']);
});

it('draws a button on each row of the price list inside the row\'s one link, and none with the part off', function () {
    shopPageIs(PageDesign::Photo);
    $xpath = shopXPath($this, '/en');
    $rows = $xpath->query('//section[@id="prices"]//a');

    expect($rows === false ? 0 : $rows->length)->toBeGreaterThan(0)
        ->and($xpath->query('//section[@id="prices"]//a/span[@class="hosted-price-book"][.="Book"]'))->toHaveCount($rows === false ? 0 : $rows->length);

    shopPageIs(PageDesign::Photo, ['parts' => ['buttons' => false]]);
    expect(shopXPath($this)->query('//*[@class="hosted-price-book"]'))->toHaveCount(0);
});

it('folds the hours and adds a way to the booking on a side card that stays, and draws the plain card with the part off', function () {
    shopPageIs(PageDesign::Side);
    $xpath = shopXPath($this, '/en');

    expect($xpath->query('//aside[@data-stays]//details[@class="hosted-card-week"]/ul/li'))->toHaveCount(7)
        ->and($xpath->query('//aside//details/summary/span[contains(@class, "hosted-status")]'))->toHaveCount(1)
        ->and(shopAttributes($xpath, '//a[@class="hosted-card-book"]/@href'))->toBe(['#book']);

    shopPageIs(PageDesign::Side, ['parts' => ['hours' => false]]);
    expect(shopXPath($this)->query('//aside//details'))->toHaveCount(0);

    shopPageIs(PageDesign::Side, ['parts' => ['card' => false]]);
    $off = shopXPath($this);
    expect($off->query('//aside[@data-stays] | //aside//details | //a[@class="hosted-card-book"]'))->toHaveCount(0)
        ->and($off->query('//aside//ul[@class="hosted-hours"]'))->toHaveCount(1);
});
