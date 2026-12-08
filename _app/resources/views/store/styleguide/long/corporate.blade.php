@php
    $longPrimary = ['label' => $long['title'], 'href' => '#main'];
    $longSecondary = ['label' => $long['word'], 'href' => '#main'];
    $longResources = [['title' => $long['title'].' '.$long['code'], 'kind' => 'document', 'type' => 'PDF', 'bytes' => 123456789, 'updatedAt' => '2026-11-15 10:00:00', 'href' => '#main.pdf', 'description' => $long['text'], 'language' => 'DE']];
    $longLinks = [['network' => 'linkedin', 'href' => '#main'], ['network' => 'instagram', 'href' => '#main']];
    $longPerson = ['name' => $long['name'], 'role' => $long['title'], 'bio' => $long['text'].' '.$long['code'], 'links' => $longLinks];
    $sgCorporateItems = [['icon' => 'swatch', 'title' => $long['word'], 'text' => $long['text'].' '.$long['code'], 'href' => '#main', 'linkLabel' => $long['title']]];
    $sgCorporateItems2 = [['quote' => $long['text'], 'author' => $long['name']], ['quote' => $long['code'], 'author' => $long['name']]];
    $sgCorporateItems3 = [['name' => $long['word']], ['name' => $long['code']]];
    $sgCorporateItems4 = [['value' => 1234567, 'label' => $long['word'], 'delta' => $long['label'], 'trend' => 'up'], ['value' => 9876543, 'suffix' => '%', 'label' => $long['code']]];
    $sgCorporateJobs = [['title' => $long['word'], 'department' => $long['label'], 'href' => '#main'], ['title' => $long['code'], 'department' => $long['title'], 'href' => '#main']];
    $sgCorporateMetrics = [['value' => '1.234.567', 'label' => $long['label']]];
    $sgCorporateItems5 = [['year' => '2026', 'title' => $long['word'], 'text' => $long['text'].' '.$long['code']]];
    $sgCorporateContact = ['label' => $long['email'], 'href' => '#main'];
    $sgCorporateItems6 = [['icon' => 'phone', 'title' => $long['word'], 'text' => $long['text'], 'meta' => $long['email'], 'href' => '#main']];
    $sgCorporateItems7 = [['title' => $long['word'], 'type' => $long['label'], 'href' => '#main'], ['title' => $long['code'], 'href' => '#main']];
    $sgCorporateCampaign = ['eyebrow' => $long['label'], 'title' => $long['word'].' '.$long['label'], 'body' => $long['text'].' '.$long['code'], 'buttons' => [['label' => $long['title'], 'url' => '#main', 'external' => false]], 'image' => null, 'image_alt' => ''];
@endphp
<div class="sg-long" data-specimen="long" data-specimen-of="hero" id="sg-l-hero" lang="{{ $german }}">
    <x-store.hero :level="2" :eyebrow="$long['label']" :title="$long['word']" :lead="$long['text'].' '.$long['code']" :primary="$longPrimary" :secondary="$longSecondary" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="cta-band" id="sg-l-cta-band" lang="{{ $german }}">
    <x-store.cta-band :level="3" :title="$long['word']" :text="$long['text'].' '.$long['code']" :primary="$longPrimary" :secondary="$longSecondary" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="feature-grid" id="sg-l-feature-grid" lang="{{ $german }}">
    <x-store.feature-grid :level="3" :title="$long['title']" :items="$sgCorporateItems" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="feature-item" id="sg-l-feature-item" lang="{{ $german }}">
    <x-store.feature-item icon="swatch" :title="$long['code']" :text="$long['text']" href="#main" :link-label="$long['word']" layout="inline" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="testimonial" id="sg-l-testimonial" lang="{{ $german }}">
    <x-store.testimonial :quote="$long['text'].' '.$long['code']" :author="$long['name']" :role="$long['title']" :rating="5" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="testimonial-group" id="sg-l-testimonial-group" lang="{{ $german }}">
    <x-store.testimonial-group :level="3" layout="scroll" :title="$long['title']" :items="$sgCorporateItems2" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="partner-logos" id="sg-l-partner-logos" lang="{{ $german }}">
    <x-store.partner-logos :level="3" :title="$long['title']" :items="$sgCorporateItems3" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="stats" id="sg-l-stats" lang="{{ $german }}">
    <x-store.stats :level="3" :title="$long['title']" :columns="2" :items="$sgCorporateItems4" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="team-member" id="sg-l-team-member" lang="{{ $german }}">
    <x-store.team-member :level="3" :name="$long['name']" :role="$long['word']" :bio="$long['text'].' '.$long['code']" :links="$longLinks" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="team-grid" id="sg-l-team-grid" lang="{{ $german }}">
    <x-store.team-grid :level="3" :title="$long['title']" :members="[$longPerson, $longPerson]" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="author-box" id="sg-l-author-box" lang="{{ $german }}">
    <x-store.author-box :name="$long['name']" :role="$long['title']" :bio="$long['text'].' '.$long['code']" href="#main" :links="$longLinks" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="career-card" id="sg-l-career-card" lang="{{ $german }}">
    <x-store.career-card :title="$long['title']" :department="$long['word']" :location="$long['label']" :type="$long['code']" posted-at="2026-12-02 09:00:00" :summary="$long['text']" href="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="career-list" id="sg-l-career-list" lang="{{ $german }}">
    <x-store.career-list :level="3" :title="$long['title']" :jobs="$sgCorporateJobs" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="case-study-card" id="sg-l-case-study-card" lang="{{ $german }}">
    <x-store.case-study-card :title="$long['word']" :client="$long['title']" :challenge="$long['text']" :result="$long['code']" :metrics="$sgCorporateMetrics" href="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="project-card" id="sg-l-project-card" lang="{{ $german }}">
    <x-store.project-card :title="$long['word']" :category="$long['label']" :location="$long['code']" year="2026" :status="$long['title']" href="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="service-card" id="sg-l-service-card" lang="{{ $german }}">
    <x-store.service-card icon="phone" :title="$long['word']" :summary="$long['text'].' '.$long['code']" href="#main" :link-label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="solution-card" id="sg-l-solution-card" lang="{{ $german }}">
    <x-store.solution-card :eyebrow="$long['label']" :title="$long['word']" :summary="$long['text']" :items="[$long['title'], $long['code']]" href="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="sector-card" id="sg-l-sector-card" lang="{{ $german }}">
    <x-store.sector-card icon="home" :title="$long['word']" :summary="$long['code']" href="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="offer-card" id="sg-l-offer-card" lang="{{ $german }}">
    <x-store.offer-card icon="sparkles" :title="$long['word']" :summary="$long['text']" :items="[$long['code']]" href="#main" :link-label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="news-card" id="sg-l-news-card" lang="{{ $german }}">
    <x-store.news-card :title="$long['word']" date="2026-12-01 09:00:00" :category="$long['label']" :summary="$long['text'].' '.$long['code']" href="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="article-card" id="sg-l-article-card" lang="{{ $german }}">
    <x-store.article-card :title="$long['word']" :excerpt="$long['text'].' '.$long['code']" :category="$long['label']" :author="$long['name']" date="2026-11-05 09:00:00" :minutes="1234567" href="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="event-card" id="sg-l-event-card" lang="{{ $german }}">
    <x-store.event-card :title="$long['word']" starts-at="2026-12-12 10:00:00" ends-at="2026-12-13 16:00:00" :place="$long['code']" :summary="$long['text']" register-href="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="timeline" id="sg-l-timeline" lang="{{ $german }}">
    <x-store.timeline :level="3" :title="$long['title']" :items="$sgCorporateItems5" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="press-kit" id="sg-l-press-kit" lang="{{ $german }}">
    <x-store.press-kit :level="3" :title="$long['title']" :description="$long['text']" :items="$longResources" :contact="$sgCorporateContact" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="resource-list" id="sg-l-resource-list" lang="{{ $german }}">
    <x-store.resource-list :level="3" :title="$long['title']" :items="$longResources" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="support-links" id="sg-l-support-links" lang="{{ $german }}">
    <x-store.support-links :level="3" :title="$long['title']" :items="$sgCorporateItems6" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="related-content" id="sg-l-related-content" lang="{{ $german }}">
    <x-store.related-content :level="3" :title="$long['title']" :items="$sgCorporateItems7" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="share-links" id="sg-l-share-links" lang="{{ $german }}">
    <x-store.share-links url="https://example.test/guide/" :title="$long['title']" :heading="$long['word']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="instagram-grid" id="sg-l-instagram-grid" lang="{{ $german }}">
    <x-store.instagram-grid :items="[new \App\Data\Social\SocialMediaItem('sg-long', \App\Data\Social\SocialMediaItem::IMAGE, '#main', '/favicon.ico', $long['text'], null)]" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="campaign-area" id="sg-l-campaign-area" lang="{{ $german }}">
    <x-store.campaign-area :level="3" :campaign="$sgCorporateCampaign" />
</div>
