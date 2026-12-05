@use('App\Services\SiteContent')
@extends('layouts.public')

@section('title', SiteContent::text('home.meta_title'))
@section('og-title', SiteContent::text('home.og_title'))
@section('description', SiteContent::text('home.meta_description'))

@section('content')
  <section class="hero" id="home">
    <div class="container hero__grid">
      <div class="hero__content" data-intro>
        <p class="eyebrow" data-mask-in>{{ SiteContent::text('home.hero_eyebrow') }}</p>
        <h1 data-split-letters>{{ SiteContent::text('home.hero_title') }}</h1>
        <p class="hero__text" data-mask-in>{{ SiteContent::multiline('home.hero_text') }}</p>
        <div class="hero__actions">
          <a class="btn btn--primary" href="{{ route('contact') }}">{{ SiteContent::text('home.hero_primary_button') }} <span aria-hidden="true">&rarr;</span></a>
          <a class="btn btn--secondary" href="{{ route('services') }}">{{ SiteContent::text('home.hero_secondary_button') }}</a>
        </div>
        <ul class="hero__badges">
          @foreach (['home.hero_badge_1', 'home.hero_badge_2', 'home.hero_badge_3'] as $badge)
            <li>
              <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
              {{ SiteContent::text($badge) }}
            </li>
          @endforeach
        </ul>
      </div>
      <div class="hero__visual" data-intro-visual>
        <div class="hero__blobs" aria-hidden="true"><span></span><span></span><span></span></div>
        <img src="{{ SiteContent::image('home.hero_image') }}" alt="{{ SiteContent::text('home.hero_image_alt') }}" fetchpriority="high" />
        @if ($programs->isNotEmpty())
          <a class="hero__float" href="#programs">
            <strong>{{ $programs->count() }}</strong>
            <span>{{ SiteContent::text('home.hero_float_label') }}</span>
          </a>
        @endif
      </div>
    </div>

    @if ($stats->isNotEmpty())
      <div class="container hero-stats-wrap">
        <div class="hero__blobs hero__blobs--stats" aria-hidden="true"><span></span><span></span><span></span></div>
        <div class="hero-stats reveal">
          @foreach ($stats as $stat)
            <div class="stat">
              <strong data-count="{{ $stat->number }}">0</strong>
              <span>{{ $stat->title }}</span>
            </div>
          @endforeach
        </div>
      </div>
    @endif
  </section>

  @if ($clients->isNotEmpty())
    <section class="clients" aria-label="{{ SiteContent::text('home.clients_title') }}">
      <div class="container">
        <p class="clients__title">{{ SiteContent::text('home.clients_title') }}</p>
        <div @class(['clients__track', 'is-marquee' => $clients->count() > 5])>
          @foreach ($clients->count() > 5 ? [$clients, $clients] : [$clients] as $set)
            <ul class="clients__list" @if (! $loop->first) aria-hidden="true" @endif>
              @foreach ($set as $client)
                <li>
                  @if ($client->href())
                    <a href="{{ $client->href() }}" target="_blank" rel="noopener noreferrer" @if (! $loop->parent->first) tabindex="-1" @endif>
                  @endif
                  @if ($client->imageUrl())
                    <img src="{{ $client->imageUrl() }}" alt="{{ $client->title }}" loading="lazy" />
                  @else
                    <span>{{ $client->title }}</span>
                  @endif
                  @if ($client->href())
                    </a>
                  @endif
                </li>
              @endforeach
            </ul>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  <section class="section" id="about-teaser">
    <div class="container about__grid">
      <div class="about__content reveal">
        <p class="eyebrow">{{ SiteContent::text('home.about_eyebrow') }}</p>
        <h2>{{ SiteContent::text('home.about_title') }}</h2>
        <p>{{ SiteContent::multiline('home.about_text') }}</p>
        <div class="hero__actions">
          <a class="btn btn--secondary" href="{{ route('about') }}">{{ SiteContent::text('home.about_button') }}</a>
        </div>
      </div>
      <div class="about__sidebar reveal reveal--right">
        <img src="{{ SiteContent::image('home.about_image') }}" alt="{{ SiteContent::text('home.about_image_alt') }}" loading="lazy" />
      </div>
    </div>
  </section>

  <section class="section section--alt" id="services-teaser">
    <div class="container">
      <div class="section-heading reveal">
        <p class="eyebrow">{{ SiteContent::text('home.services_eyebrow') }}</p>
        <h2>{{ SiteContent::text('home.services_title') }}</h2>
      </div>
      <div class="services-grid">
        @foreach ($homeServices as $service)
          <a class="service-card service-card--link reveal" href="{{ route('services') }}">
            <span class="service-card__icon" aria-hidden="true">{{ $service->icon }}</span>
            <h3>{{ $service->title }}</h3>
            <p>{{ $service->body }}</p>
            <span class="service-card__more">{{ SiteContent::text('home.services_card_link') }} <span aria-hidden="true">&rarr;</span></span>
          </a>
        @endforeach
      </div>
      <div class="hero__actions" style="justify-content:center;margin-top:40px;">
        <a class="btn btn--primary" href="{{ route('services') }}">{{ SiteContent::text('home.services_button') }}</a>
      </div>
    </div>
  </section>

  @if ($programs->isNotEmpty())
    <section class="section" id="programs">
      <div class="container">
        <div class="section-heading reveal">
          <p class="eyebrow">{{ SiteContent::text('home.programs_eyebrow') }}</p>
          <h2>{{ SiteContent::text('home.programs_title') }}</h2>
          <p class="section-heading__text">{{ SiteContent::multiline('home.programs_text') }}</p>
        </div>
        <div class="program-grid">
          @foreach ($programs as $program)
            @include('public._program-card')
          @endforeach
        </div>
      </div>
    </section>
  @endif

  <section class="section section--alt" id="how-it-works">
    <div class="container">
      <div class="section-heading reveal">
        <p class="eyebrow">{{ SiteContent::text('home.process_eyebrow') }}</p>
        <h2>{{ SiteContent::text('home.process_title') }}</h2>
      </div>
      <ol class="process">
        @foreach (range(1, 4) as $step)
          <li class="process__step reveal">
            <span class="process__number">{{ str_pad($step, 2, '0', STR_PAD_LEFT) }}</span>
            <h3>{{ SiteContent::text("home.process_step_{$step}_title") }}</h3>
            <p>{{ SiteContent::multiline("home.process_step_{$step}_text") }}</p>
          </li>
        @endforeach
      </ol>
    </div>
  </section>

  @if ($testimonials->isNotEmpty())
    <section class="section" id="testimonials">
      <div class="container">
        <div class="section-heading reveal">
          <p class="eyebrow">{{ SiteContent::text('home.testimonials_eyebrow') }}</p>
          <h2>{{ SiteContent::text('home.testimonials_title') }}</h2>
          <p class="testimonial-source">
            {{ SiteContent::text('home.testimonials_source') }}
            <a href="{{ SiteContent::text('home.testimonials_source_link_url') }}" target="_blank" rel="noopener noreferrer">{{ SiteContent::text('home.testimonials_source_link_label') }}</a>
          </p>
        </div>
        <div class="testimonial-slider reveal">
          @foreach ($testimonials as $testimonial)
            <article @class(['testimonial-card', 'active' => $loop->first])>
              @if ($testimonial->imageUrl())
                <img src="{{ $testimonial->imageUrl() }}" alt="{{ $testimonial->title }}" />
              @endif
              @if ($testimonial->number)
                <div class="stars" role="img" aria-label="{{ min(5, $testimonial->number) }} out of 5 stars">
                  @foreach (range(1, 5) as $star)
                    <svg viewBox="0 0 20 20" @class(['is-on' => $star <= $testimonial->number]) aria-hidden="true"><path d="M10 1.5l2.6 5.3 5.9.9-4.25 4.1 1 5.85L10 14.9l-5.25 2.75 1-5.85L1.5 7.7l5.9-.9z"/></svg>
                  @endforeach
                </div>
              @endif
              <p>&ldquo;{{ $testimonial->body }}&rdquo;</p>
              <strong>{{ $testimonial->title }}</strong>
              @if ($testimonial->subtitle)
                <span>{{ $testimonial->subtitle }}</span>
              @endif
              @if ($testimonial->href())
                <p class="testimonial-source-label">{{ SiteContent::text('home.testimonials_review_label') }}</p>
                <a class="testimonial-link" href="{{ $testimonial->href() }}" target="_blank" rel="noopener noreferrer">{{ SiteContent::text('home.testimonials_review_link_label') }}</a>
              @endif
            </article>
          @endforeach
          <div class="dots" aria-label="Testimonial navigation"></div>
        </div>
      </div>
    </section>
  @endif

  @if ($faqs->isNotEmpty())
    <section class="section section--alt" id="faq">
      <div class="container faq">
        <div class="section-heading reveal">
          <p class="eyebrow">{{ SiteContent::text('home.faq_eyebrow') }}</p>
          <h2>{{ SiteContent::text('home.faq_title') }}</h2>
        </div>
        <div class="faq__list reveal">
          @foreach ($faqs as $faq)
            <details class="faq__item" @if ($loop->first) open @endif>
              <summary>{{ $faq->title }}</summary>
              <div class="faq__answer">{!! nl2br(e($faq->body)) !!}</div>
            </details>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  @include('public._cta')
@endsection
