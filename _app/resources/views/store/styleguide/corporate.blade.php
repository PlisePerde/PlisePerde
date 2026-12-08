@php
    $primary = ['label' => 'Request a quote', 'href' => '#main'];
    $secondary = ['label' => 'Call us', 'href' => '#main'];
    $longTitle = 'A very long headline that keeps going so the wrapping, the line height and the narrow column can be checked on a phone';
    $longText = 'This sentence is intentionally long. It makes sure that the text wraps inside the component, that nothing overflows its box and that the reading width stays comfortable on both a phone and a wide screen.';
    $features = [
        ['icon' => 'swatch', 'title' => 'Made to measure', 'text' => 'Every blind is cut to your window in millimetres.', 'href' => '#main'],
        ['icon' => 'truck', 'title' => 'Delivery in 5 days', 'text' => 'Packed flat and sent with a tracked carrier.'],
        ['icon' => 'shield-check', 'title' => 'Two year warranty', 'text' => $longText, 'href' => '#main', 'linkLabel' => 'See the terms'],
        ['icon' => 'wrench-screwdriver', 'title' => 'Fitting service', 'text' => 'Our team fits the blinds for you.'],
        ['icon' => 'phone', 'title' => 'Advice by phone', 'text' => 'Talk to a person who knows fabrics.'],
    ];
    $testimonials = [
        ['quote' => 'The blinds fit perfectly and the fabric feels wonderful.', 'author' => 'Ayşe Demir', 'role' => 'Homeowner, Izmir', 'rating' => 5],
        ['quote' => 'Fast delivery and a helpful team when I needed to change my order.', 'author' => 'Mehmet Kaya', 'role' => 'Interior designer', 'rating' => 4, 'avatar' => '/favicon.ico'],
        ['quote' => $longText, 'author' => 'A Person With a Rather Long Name', 'role' => 'A long job title at a company with a long name'],
    ];
    $partners = [
        ['name' => 'Atelier North', 'image' => $sampleImage, 'href' => '#main'],
        ['name' => 'Studio Sol', 'image' => $sampleImage],
        ['name' => 'Wordmark Only Partner'],
        ['name' => 'Harbor Hotels', 'image' => $sampleImage, 'href' => '#main'],
        ['name' => 'Linden Homes', 'image' => $sampleImage],
        ['name' => 'Cedar Offices'],
    ];
    $stats = [
        ['value' => 12500, 'label' => 'Blinds delivered', 'delta' => '+8% this year', 'trend' => 'up'],
        ['value' => 98, 'suffix' => '%', 'label' => 'Customers who recommend us', 'delta' => '-1 point', 'trend' => 'down'],
        ['value' => 5, 'label' => 'Days to deliver', 'delta' => 'No change', 'trend' => 'flat'],
        ['value' => '24/7', 'label' => 'Order tracking'],
    ];
    $team = [
        ['name' => 'Elif Arslan', 'role' => 'Founder', 'bio' => 'Started the workshop with one cutting table.', 'image' => $sampleImage, 'links' => [['network' => 'linkedin', 'href' => '#main'], ['network' => 'instagram', 'href' => '#main']]],
        ['name' => 'Can Yıldız', 'role' => 'Head of Production', 'bio' => $longText],
        ['name' => 'Deniz Acar', 'role' => 'Customer Advisor'],
        ['name' => 'Selin Koç', 'role' => 'Designer', 'links' => [['network' => 'x', 'href' => '#main']]],
    ];
    $jobs = [
        ['title' => 'Production Operator', 'department' => 'Production', 'location' => 'Istanbul', 'type' => 'Full time', 'postedAt' => '2026-11-20 09:00:00', 'summary' => 'Cut and pleat fabric on our production line.', 'href' => '#main'],
        ['title' => 'Customer Advisor', 'department' => 'Sales', 'location' => 'Remote', 'type' => 'Part time', 'postedAt' => '2026-12-01 09:00:00', 'href' => '#main'],
        ['title' => 'Senior Logistics Coordinator for Our Distribution Centre in the Northern Region', 'department' => 'Logistics', 'location' => 'Izmir', 'type' => 'Full time', 'postedAt' => '2026-10-02 09:00:00', 'summary' => $longText, 'href' => '#main', 'closed' => true],
    ];
    $roles = ['production' => 'Production Operator', 'advisor' => 'Customer Advisor'];
    $products = ['pleated' => 'Pleated blind', 'blackout' => 'Blackout pleated blind', 'sample' => 'Fabric sample'];
    $metrics = [['value' => '-40%', 'label' => 'Heat'], ['value' => '120', 'label' => 'Windows'], ['value' => '6 wk', 'label' => 'Project']];
    $articleOffers = ['Free measuring visit', 'Fitted in one day', 'Two year warranty'];
    $resources = [
        ['title' => 'Logo pack', 'kind' => 'archive', 'type' => 'ZIP', 'bytes' => 4823000, 'updatedAt' => '2026-11-15 10:00:00', 'href' => '#main.zip', 'description' => 'Logo in colour, black and white.'],
        ['title' => 'Product brochure', 'kind' => 'document', 'type' => 'PDF', 'bytes' => 2150000, 'updatedAt' => '2026-10-01 10:00:00', 'href' => '#main.pdf', 'language' => 'EN'],
        ['title' => 'Showroom photograph with a very long file title that wraps onto several lines', 'kind' => 'image', 'type' => 'JPG', 'bytes' => 980000, 'href' => '#main.jpg'],
    ];
    $history = [
        ['year' => '2008', 'title' => 'The workshop opens', 'text' => 'One cutting table and a small team.'],
        ['year' => '2014', 'title' => 'Online shop', 'text' => 'The first blinds are sold online, cut to size.', 'image' => $sampleImage, 'alt' => 'The first online order'],
        ['year' => '2020', 'title' => 'New production line', 'text' => $longText],
        ['year' => '2026', 'title' => 'Fifty thousand windows', 'text' => 'A milestone for the whole team.'],
    ];
    $support = [
        ['icon' => 'question-mark-circle', 'title' => 'Help center', 'text' => 'Measuring, fitting and care guides.', 'href' => '#main'],
        ['icon' => 'phone', 'title' => 'Call us', 'text' => 'Weekdays 09:00 to 18:00', 'meta' => '+90 000 000 00 00', 'href' => '#main'],
        ['icon' => 'chat-bubble-left-right', 'title' => 'WhatsApp', 'text' => 'Send a photo of your window.', 'href' => '#main'],
    ];
    $related = [
        ['title' => 'How to measure your window', 'type' => 'Guide', 'date' => '2026-11-02 09:00:00', 'href' => '#main'],
        ['title' => 'Choosing a fabric', 'type' => 'Article', 'href' => '#main'],
        ['title' => 'Pleated or roller blinds, and which one is right for a bathroom window with a lot of steam', 'href' => '#main'],
    ];
    $hours = ['Monday to Friday' => '09:00 - 18:00', 'Saturday' => '10:00 - 16:00', 'Sunday' => ''];
    $pressContact = ['label' => 'press@example.test', 'href' => 'mailto:press@example.test'];
    $errors = ['name' => 'Enter your name.', 'email' => 'Enter a valid email address.', 'consent' => 'You need to agree to continue.'];
@endphp

<div class="specimen-groups">
    <section class="flex flex-col gap-6" aria-labelledby="sg-hero">
        <h3 id="sg-hero" class="heading-card">Hero</h3>
        <p class="text-sm text-text-muted">The top of a page: eyebrow, one heading, a lead and two actions. Plain, split (picture on either side) and background looks, three sizes, centred text. Focus: buttons show the standard ring.</p>
        <div class="specimens">
            <x-store.hero :level="2" eyebrow="Pleated blinds" title="Blinds cut to your window" lead="Choose a fabric, enter your measurements and we make it in five days." :primary="$primary" :secondary="$secondary" />
            <x-store.hero variant="split" size="lg" :level="2" eyebrow="Made to measure" title="Light, exactly as you want it" lead="Filtering or blackout, in more than forty fabrics." :image="$sampleImage" alt="A pleated blind in a bright room" :primary="$primary" />
            <x-store.hero variant="split" media-side="start" size="sm" :level="2" title="Picture on the start side" lead="Level two heading for a hero that is not the top of the page." :image="$sampleImage" alt="Sample" />
            <x-store.hero variant="background" size="lg" align="center" :level="2" eyebrow="New" title="Background picture with a dark overlay" lead="The text stays white on the overlay and meets the contrast ratio." :image="$sampleImage" :primary="$primary" :secondary="$secondary" />
            <x-store.hero align="center" :level="2" :title="$longTitle" :lead="$longText" :primary="$primary" />
            <div class="max-w-xs"><x-store.hero size="sm" :level="2" title="Mobile width" lead="Actions wrap on a phone." :primary="$primary" :secondary="$secondary" /></div>
            @php
                $slide = static fn (string $title, string $text): array => ['eyebrow' => 'Made to measure', 'title' => $title, 'text' => $text, 'buttons' => [['label' => 'See the products', 'url' => '#', 'external' => false, 'banner' => null]], 'image' => null, 'mobile' => null, 'alt' => '', 'video' => null];
                $sampleSlider = ['autoplay' => false, 'interval' => 6000, 'slides' => [$slide('Blinds cut to your window', 'Choose a fabric and enter your measurements.'), $slide('Light, exactly as you want it', 'Filtering or blackout.')]];
            @endphp
            <x-store.home-slider :slider="$sampleSlider" :lead="false" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-cta-band">
        <h3 id="sg-cta-band" class="heading-card">Call to action band</h3>
        <p class="text-sm text-text-muted">A band that asks for one next step: default, muted, dark and accent looks; the dark looks keep the secondary action on white.</p>
        <div class="specimens">
            <x-store.cta-band title="Ready to measure your windows?" text="Order a free fabric sample first." :primary="$primary" :secondary="$secondary" />
            <x-store.cta-band variant="muted" title="Talk to an advisor" text="We answer within one working day." :primary="$primary" />
            <x-store.cta-band variant="dark" title="Business customers" text="Special prices from ten windows." :primary="$primary" :secondary="$secondary" />
            <x-store.cta-band variant="accent" title="Free shipping this week" :primary="$primary" />
            <x-store.cta-band :title="$longTitle" :text="$longText" :primary="$primary" :secondary="$secondary" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-feature-grid">
        <h3 id="sg-feature-grid" class="heading-card">Feature grid and feature item</h3>
        <p class="text-sm text-text-muted">Features on the shared one-pixel line grid in two, three or four columns; an item can be linked (the whole cell is the target, the link names the item) and can lay out inline.</p>
        <div class="specimens">
            <x-store.feature-grid title="Why choose us" :items="$features" />
            <x-store.feature-grid :columns="2" :items="array_slice($features, 0, 2)" layout="inline" />
            <x-store.feature-grid :columns="4" :items="array_slice($features, 0, 4)" />
            <x-store.feature-grid title="Empty" :items="[]" />
            <div class="max-w-xs border border-border"><x-store.feature-item icon="swatch" title="Single item" text="One feature on its own, at mobile width." href="#main" /></div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-testimonial">
        <h3 id="sg-testimonial" class="heading-card">Testimonial and testimonial group</h3>
        <p class="text-sm text-text-muted">A quotation with author, role, avatar and rating (stars plus a spoken rating). The group is a grid or a row that scrolls sideways and takes keyboard focus; nothing moves by itself.</p>
        <div class="specimens">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-store.testimonial :quote="$testimonials[0]['quote']" :author="$testimonials[0]['author']" :role="$testimonials[0]['role']" :rating="5" />
                <x-store.testimonial :quote="$testimonials[1]['quote']" author="Mehmet Kaya" avatar="/favicon.ico" />
            </div>
            <x-store.testimonial variant="large" :quote="$testimonials[0]['quote']" author="Ayşe Demir" role="Homeowner" :rating="4" />
            <x-store.testimonial-group title="What customers say" :items="$testimonials" />
            <x-store.testimonial-group title="Scrolling row" layout="scroll" :items="$testimonials" />
            <x-store.testimonial-group title="Slider" layout="slider" :items="$testimonials" />
            <x-store.testimonial-group title="Empty" :items="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-partner-logos">
        <h3 id="sg-partner-logos" class="heading-card">Partner logos</h3>
        <p class="text-sm text-text-muted">A logo wall: the alt text is the partner's name, a linked logo is named by it, a partner without a picture is written out. Grayscale is optional and the row can scroll on a phone.</p>
        <div class="specimens">
            <x-store.partner-logos title="Our partners" :items="$partners" />
            <x-store.partner-logos title="In colour" :grayscale="false" :items="$partners" />
            <x-store.partner-logos title="Scrolling row" layout="scroll" :items="$partners" />
            <x-store.partner-logos title="Empty" :items="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-stats">
        <h3 id="sg-stats" class="heading-card">Stats</h3>
        <p class="text-sm text-text-muted">Key figures as a definition list with an optional change and its direction in words. Count up is opt in, starts when the figure is seen and is skipped when the visitor prefers reduced motion.</p>
        <div class="specimens">
            <x-store.stats title="In numbers" :items="$stats" />
            <x-store.stats title="Counting up" :count-up="true" :columns="3" :items="array_slice($stats, 0, 3)" />
            <x-store.stats title="Two columns" :columns="2" :items="array_slice($stats, 0, 2)" />
            <x-store.stats title="Empty" :items="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-team">
        <h3 id="sg-team" class="heading-card">Team member and team grid</h3>
        <p class="text-sm text-text-muted">A person with a portrait (or initials), name, role, a short text and profile links that name the person and the network. The grid is two columns on a phone and four on a wide screen.</p>
        <div class="specimens">
            <x-store.team-grid title="Our team" :members="$team" />
            <x-store.team-grid :columns="3" :members="array_slice($team, 0, 3)" />
            <x-store.team-grid title="Empty" :members="[]" />
            <div class="max-w-xs"><x-store.team-member name="Elif Arslan" role="Founder" bio="Single member at mobile width." :image="$sampleImage" :links="$team[0]['links']" /></div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-careers">
        <h3 id="sg-careers" class="heading-card">Career card, career list and job application form</h3>
        <p class="text-sm text-text-muted">Open positions with department chips (toggle buttons, shown only with script) and a live count. The application form is presentational and shows editable, error, disabled, read-only, sending and sent states.</p>
        <div class="specimens">
            <x-store.career-list title="Open positions" :jobs="$jobs" />
            <x-store.career-list title="No filter" :filterable="false" :jobs="array_slice($jobs, 0, 1)" />
            <x-store.career-list title="Empty" :jobs="[]" />
            <x-store.career-card title="Single card" department="Sales" location="Remote" type="Full time" posted-at="2026-12-02 09:00:00" href="#main" />
            <x-store.job-application-form :roles="$roles" :preview="true" id-prefix="sg-job" />
            <x-store.job-application-form :roles="$roles" :preview="true" id-prefix="sg-job-error" :field-errors="$errors" />
            <x-store.job-application-form :roles="$roles" :preview="true" id-prefix="sg-job-disabled" :disabled="true" />
            <x-store.job-application-form :roles="$roles" :preview="true" id-prefix="sg-job-readonly" :readonly="true" />
            <x-store.job-application-form :roles="$roles" :preview="true" id-prefix="sg-job-sending" :submitting="true" />
            <x-store.job-application-form :success="true" id-prefix="sg-job-sent" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-case-study">
        <h3 id="sg-case-study" class="heading-card">Case study card and project card</h3>
        <p class="text-sm text-text-muted">A success story with challenge, result and up to three figures, and a project tile with category, place, year and status. Without a picture the project tile shows a blueprint placeholder.</p>
        <div class="specimens">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-store.case-study-card title="A hotel in forty rooms" client="Harbor Hotels" challenge="Rooms facing south overheated in summer." result="Cooler rooms and lower energy use." :metrics="$metrics" :image="$sampleImage" alt="Hotel rooms" href="#main" />
                <x-store.case-study-card :title="$longTitle" client="A Client With a Long Name" :challenge="$longText" :result="$longText" href="#main" />
                <x-store.case-study-card title="Minimal" />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-store.project-card title="Linden Homes, block C" category="Housing" location="Izmir" year="2026" status="Ongoing" :image="$sampleImage" alt="The block under construction" href="#main" />
                <x-store.project-card title="Cedar Offices" category="Office" location="Ankara" year="2025" href="#main" />
                <x-store.project-card :title="$longTitle" category="Retail" />
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-offer-cards">
        <h3 id="sg-offer-cards" class="heading-card">Service, solution and sector cards</h3>
        <p class="text-sm text-text-muted">One base card with three looks: a service leads with an icon, a solution with a picture and its outcomes, a sector is a compact tile. The title or action is the one link and covers the card.</p>
        <div class="specimens">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-store.service-card icon="wrench-screwdriver" title="Fitting service" summary="We fit your blinds in one visit." href="#main" />
                <x-store.service-card icon="swatch" :title="$longTitle" :summary="$longText" href="#main" link-label="Read more" />
                <x-store.service-card icon="phone" title="Without a link" summary="A service card that does not link anywhere." />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-store.offer-card kind="service" icon="sparkles" title="Base card" summary="The base card the three variants are built on." href="#main" />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-store.solution-card eyebrow="Solution" title="Offices" summary="Glare control for screens." :image="$sampleImage" alt="An office with blinds" :items="$articleOffers" href="#main" />
                <x-store.solution-card title="Without a picture" summary="The picture is optional." :items="$articleOffers" href="#main" />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-store.sector-card icon="building-office-2" title="Hotels" href="#main" />
                <x-store.sector-card icon="academic-cap" title="Schools" summary="Durable and easy to clean." href="#main" />
                <x-store.sector-card icon="home" :title="$longTitle" href="#main" />
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-news">
        <h3 id="sg-news" class="heading-card">News, article and event cards</h3>
        <p class="text-sm text-text-muted">News is a text card with a date, article adds a picture, author and reading time, and an event shows a date block, time, place and registration. Full, cancelled and past events say so and drop the action.</p>
        <div class="specimens">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-store.news-card title="New fabrics for the winter season" date="2026-12-01 09:00:00" category="Products" summary="Six new fabrics join the range." href="#main" />
                <x-store.news-card :title="$longTitle" date="2026-11-12 09:00:00" :summary="$longText" />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-store.article-card title="How to measure a window" excerpt="Three measurements and a tape are enough." category="Guide" author="Elif Arslan" date="2026-11-05 09:00:00" :minutes="6" :image="$sampleImage" alt="A tape on a window frame" href="#main" />
                <x-store.article-card :title="$longTitle" :excerpt="$longText" author="A Very Long Author Name" />
            </div>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <x-store.event-card title="Open showroom day" starts-at="2026-12-12 10:00:00" ends-at="2026-12-12 16:00:00" place="Showroom, Istanbul" summary="See the fabrics and ask our advisors." register-href="#main" />
                <x-store.event-card title="Fitting workshop" starts-at="2026-12-20 10:00:00" place="Online" status="full" register-href="#main" />
                <x-store.event-card title="Spring launch" starts-at="2027-03-02 10:00:00" status="cancelled" />
                <x-store.event-card :title="$longTitle" starts-at="2026-10-01 10:00:00" status="past" :place="$longTitle" />
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-article-extras">
        <h3 id="sg-article-extras" class="heading-card">Author box, related content and share links</h3>
        <p class="text-sm text-text-muted">What follows an article: who wrote it, where to read on, and how to share it. Share uses the system share sheet when there is one, a copy button with a live region, and plain network links; no third-party script.</p>
        <div class="specimens">
            <x-store.author-box name="Elif Arslan" role="Founder" bio="Elif has been making blinds for fifteen years." href="#main" :links="$team[0]['links']" />
            <x-store.author-box name="Author without extras" />
            <x-store.related-content :items="$related" />
            <x-store.related-content :items="[]" />
            <x-store.share-links url="https://example.test/guide/" title="How to measure a window" />
            <x-store.share-links url="https://example.test/guide/" title="Two networks" :networks="['linkedin', 'email']" heading="Share this guide" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-company-timeline">
        <h3 id="sg-company-timeline" class="heading-card">Timeline</h3>
        <p class="text-sm text-text-muted">The company history as an ordered list with year markers; the latest entry is marked as current. It is not the order timeline.</p>
        <div class="specimens">
            <x-store.timeline title="Our history" :items="$history" />
            <x-store.timeline title="Without a current marker" :highlight-last="false" :items="array_slice($history, 0, 2)" />
            <x-store.timeline title="Empty" :items="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-map-card">
        <h3 id="sg-map-card" class="heading-card">Map card</h3>
        <p class="text-sm text-text-muted">A place without a map library or embed: address, coordinates, opening hours and links that open Google Maps, Apple Maps or OpenStreetMap. Related to the shop location block, which loads an embed on request.</p>
        <div class="specimens">
            <div class="max-w-md"><x-store.map-card name="Showroom" address="Sample Street 1, Kadıköy, Istanbul" latitude="41.0082" longitude="28.9784" :hours="$hours" phone="+900000000000" /></div>
            <div class="max-w-xs"><x-store.map-card :name="$longTitle" :address="$longText" latitude="38.4237" longitude="27.1428" /></div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-press-kit">
        <h3 id="sg-press-kit" class="heading-card">Press kit and resource list</h3>
        <p class="text-sm text-text-muted">Files to download with their type, size and date in the link name. The press kit adds an introduction and the press contact.</p>
        <div class="specimens">
            <x-store.press-kit description="Logos, photographs and the brochure for journalists." :items="$resources" :contact="$pressContact" />
            <x-store.resource-list title="Downloads" :items="$resources" />
            <x-store.resource-list title="Empty" :items="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-support">
        <h3 id="sg-support" class="heading-card">Support links, quote request form and newsletter sign-up</h3>
        <p class="text-sm text-text-muted">Help shortcuts on the line grid, a presentational quote request (editable, error, disabled, read-only, sending, sent) and the compact inline newsletter sign-up.</p>
        <div class="specimens">
            <x-store.support-links title="How can we help?" :items="$support" />
            <x-store.support-links :columns="2" :items="array_slice($support, 0, 2)" />
            <x-store.support-links title="Empty" :items="[]" />
            <x-store.quote-request-form :products="$products" :preview="true" id-prefix="sg-quote" />
            <x-store.quote-request-form :products="$products" :preview="true" id-prefix="sg-quote-error" :field-errors="$errors" selected-product="pleated" />
            <x-store.quote-request-form :products="$products" :preview="true" id-prefix="sg-quote-disabled" :disabled="true" />
            <x-store.quote-request-form :products="$products" :preview="true" id-prefix="sg-quote-readonly" :readonly="true" />
            <x-store.quote-request-form :products="$products" :preview="true" id-prefix="sg-quote-sending" :submitting="true" />
            <x-store.quote-request-form :success="true" id-prefix="sg-quote-sent" />
            <x-store.newsletter-signup :preview="true" text="One email a month, no spam." privacy-href="#main" />
            <x-store.newsletter-signup :preview="true" id-prefix="sg-news-error" error="Enter a valid email address." consent-error="You need to agree to continue." />
            <x-store.newsletter-signup :preview="true" id-prefix="sg-news-disabled" :disabled="true" />
            <x-store.newsletter-signup :preview="true" id-prefix="sg-news-sending" :submitting="true" />
            <x-store.newsletter-signup :sent="true" id-prefix="sg-news-sent" />
        </div>
    </section>
</div>
