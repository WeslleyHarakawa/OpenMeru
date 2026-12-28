<!DOCTYPE html>
<html lang="{{ \App\Support\Locales::tag(app()->getLocale()) }}" data-theme="light">
<head>
  @include('partials.head')
  <title>{{ __('landing.footerChangelog') }} · OpenMeru Mail</title>
</head>
<body data-page="legal">
  <div class="legal-wrap">
    <header class="legal-head">
      <a class="side-brand" href="/" style="padding:0">
        <img class="logo-mark sm" src="{{ asset('assets/brand/mark.png') }}" alt="OpenMeru">
        <span><strong>OpenMeru</strong><span>MAIL</span></span>
      </a>
      <div class="d-flex align-items-center gap-1">
        @include('partials.lang-menu')
        <button class="icon-btn" type="button" data-action="theme" aria-label="{{ __('admin.theme') }}"><i class="bi bi-moon"></i></button>
      </div>
    </header>
    {{-- The entries are CHANGELOG.md, written in English like the rest of the repository. --}}
    <article class="legal-body" lang="en">
      {!! \Illuminate\Support\Str::markdown((string) file_get_contents(base_path('CHANGELOG.md')), ['html_input' => 'escape']) !!}
    </article>
    @include('partials.footer')
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script src="{{ asset('assets/js/mail.js') }}?v={{ filemtime(public_path('assets/js/mail.js')) }}"></script>
</body>
</html>
