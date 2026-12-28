@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ \App\Support\Locales::tag($locale) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ __('landing.footerDocs') }} — OpenMeru</title>
  <meta name="description" content="{{ __('landing.metaDescription') }}">
  <link rel="canonical" href="{{ url('/docs') }}">
  <link rel="icon" href="/assets/brand/favicon.png" type="image/png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous" rel="stylesheet">
  <style>
    /* Scrollbars follow the theme, light or dark, like the rest of the page. */
    :root { color-scheme: light dark; }
    * { scrollbar-color: var(--faint) transparent; }
    :root { --bg: #fdfcfc; --bg2: #f5f3f2; --ink: #201d1d; --muted: #6b6566; --faint: #9a9394; --line: #e6e2e1; --code: #f1eeed; --accent: #d2151a; }
    @media (prefers-color-scheme: dark) { :root { --bg: #0d0c0c; --bg2: #151313; --ink: #eeeaea; --muted: #a29b9c; --faint: #6f6869; --line: #272323; --code: #181616; --accent: #ff5a5f; } }
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body { margin: 0; background: var(--bg); color: var(--ink); font: 15px/1.65 Inter, system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
    a { color: var(--accent); }
    header.top { position: sticky; top: 0; z-index: 10; background: color-mix(in srgb, var(--bg) 88%, transparent); backdrop-filter: blur(8px); border-bottom: 1px solid var(--line); }
    header.top .wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px; display: flex; align-items: center; justify-content: space-between; height: 60px; gap: 12px; }
    .brand img { height: 40px; width: auto; display: block; }
    .brand .dark { display: none; }
    @media (prefers-color-scheme: dark) { .brand .light { display: none; } .brand .dark { display: block; } }
    nav.links { display: flex; gap: 18px; font-size: 14px; align-items: center; font-family: "IBM Plex Mono", monospace; }
    nav.links a { text-decoration: none; color: var(--muted); display: inline-flex; align-items: center; gap: 6px; }
    nav.links a:hover { color: var(--ink); }
    nav.links select.lang { font: inherit; background: var(--bg); color: var(--ink); border: 1px solid var(--line); border-radius: 999px; padding: 6px 10px; max-width: 150px; cursor: pointer; }
    nav.links a.btn { border: 1px solid var(--accent); color: var(--accent); border-radius: 8px; padding: 7px 14px; font-weight: 600; }
    .layout { max-width: 1180px; margin: 0 auto; padding: 0 20px; display: grid; grid-template-columns: 240px minmax(0, 1fr); gap: 40px; }
    aside { position: sticky; top: 60px; align-self: start; max-height: calc(100vh - 60px); overflow: auto; padding: 28px 0; border-right: 1px solid var(--line); }
    aside h4 { font: 600 11px/1 "IBM Plex Mono", monospace; letter-spacing: .1em; text-transform: uppercase; color: var(--faint); margin: 0 0 10px; }
    aside a { display: block; color: var(--muted); text-decoration: none; font-size: 14px; padding: 5px 12px 5px 0; border-radius: 6px; }
    aside a:hover, aside a.on { color: var(--accent); }
    main { padding: 28px 0 80px; min-width: 0; overflow-wrap: break-word; }
    main a { overflow-wrap: anywhere; }
    main h1 { font-family: "IBM Plex Mono", monospace; font-size: 34px; letter-spacing: -.03em; margin: 0 0 8px; }
    main h2 { font-family: "IBM Plex Mono", monospace; font-size: 22px; letter-spacing: -.02em; margin: 44px 0 12px; padding-top: 12px; border-top: 1px solid var(--line); }
    main h3 { font-size: 17px; margin: 26px 0 8px; }
    main p, main li { color: var(--muted); }
    main p strong, main li strong { color: var(--ink); }
    main code { font-family: "IBM Plex Mono", monospace; font-size: 13px; background: var(--code); border: 1px solid var(--line); border-radius: 4px; padding: 1px 5px; color: var(--ink); }
    main pre { background: var(--code); border: 1px solid var(--line); border-radius: 10px; padding: 14px 16px; overflow-x: auto; font-size: 13px; line-height: 1.6; }
    main pre code { background: none; border: 0; padding: 0; }
    main table { border-collapse: collapse; width: 100%; font-size: 14px; margin: 12px 0; }
    main th, main td { border: 1px solid var(--line); padding: 8px 10px; text-align: left; vertical-align: top; }
    main img { max-width: 100%; border-radius: 8px; }
    main hr { border: 0; border-top: 1px solid var(--line); margin: 30px 0; }
    footer { border-top: 1px solid var(--line); font: 12px "IBM Plex Mono", monospace; color: var(--faint); }
    footer .wrap { max-width: 1180px; margin: 0 auto; padding: 22px 20px 40px; display: flex; flex-wrap: wrap; gap: 8px 22px; justify-content: space-between; }
    footer a { color: inherit; text-decoration: underline; }
    /* phone: logo on the left, GitHub and a full-screen menu on the right */
    .phone-nav { display: none; align-items: center; gap: 8px; margin-right: -10px; }
    .phone-nav a, .burger, .drawer-close { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; flex: none; padding: 0; border: 0; border-radius: 8px; background: none; color: var(--ink); cursor: pointer; text-decoration: none; font-size: 20px; }
    .burger span { width: 20px; height: 8px; border-top: 2px solid; border-bottom: 2px solid; }
    .drawer { position: fixed; inset: 0; width: 100%; height: 100%; max-width: none; max-height: none; margin: 0; padding: 0 18px 28px; box-sizing: border-box; border: 0; background: var(--bg); color: var(--ink); overflow-y: auto; }
    .drawer[open] { animation: drawer-in .18s ease-out; }
    @keyframes drawer-in { from { opacity: 0; transform: translateY(-8px); } }
    .drawer-top { display: flex; align-items: center; justify-content: space-between; height: 60px; margin: 0 -18px 10px; padding: 0 8px 0 18px; border-bottom: 1px solid var(--line); }
    .drawer nav { display: flex; flex-direction: column; }
    .drawer nav a { display: flex; align-items: center; gap: 14px; min-height: 56px; color: var(--ink); text-decoration: none; font-size: 18px; border-bottom: 1px solid var(--line); }
    .drawer nav a .bi { color: var(--accent); font-size: 19px; }
    .drawer nav a.nbtn { justify-content: center; gap: 10px; min-height: 50px; margin-top: 16px; border: 1px solid var(--accent); border-radius: 8px; color: var(--accent); font-weight: 600; font-size: 16px; }
    .drawer nav a.nbtn.fill { background: var(--accent); color: #fff; }
    .drawer nav a.nbtn.fill .bi { color: inherit; }
    .drawer-langs { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 12px; margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--line); }
    .drawer-langs a { display: flex; align-items: center; min-height: 42px; padding: 0 10px; border-radius: 8px; color: var(--muted); text-decoration: none; font-family: Inter, system-ui, sans-serif; font-size: 15px; }
    .drawer-langs a.active { background: var(--code); color: var(--ink); font-weight: 600; }
    @media (prefers-reduced-motion: reduce) { .drawer[open] { animation: none; } }
    @media (max-width: 860px) {
      .layout { grid-template-columns: minmax(0, 1fr); gap: 0; padding: 0 18px; }
      main h2 { scroll-margin-top: 112px; }
      main h1 { font-size: 26px; }
      main table { display: block; overflow-x: auto; }
      aside { position: sticky; top: 60px; z-index: 5; margin: 0 -18px; padding: 0 18px; max-height: none; background: var(--bg); border: 0; border-bottom: 1px solid var(--line); display: flex; gap: 22px; overflow-x: auto; scrollbar-width: none; overscroll-behavior-x: contain; -webkit-mask-image: linear-gradient(90deg, transparent, #000 18px calc(100% - 40px), transparent); mask-image: linear-gradient(90deg, transparent, #000 18px calc(100% - 40px), transparent); }
      aside::-webkit-scrollbar { display: none; }
      aside h4 { display: none; }
      aside a { flex: none; display: flex; align-items: center; height: 50px; padding: 0; border-radius: 0; font-size: 15px; white-space: nowrap; border-bottom: 2px solid transparent; }
      aside a:last-child { margin-right: 30px; }
      aside a:hover, aside a.on { color: var(--ink); }
      aside a.on { border-color: var(--ink); }
    }
    @media (max-width: 720px) {
      header.top nav.links { display: none; }
      .phone-nav { display: flex; }
      header.top .brand img, .drawer .brand img { height: 36px; }
    }
  </style>
</head>
<body>
<header class="top">
  <div class="wrap">
    <a class="brand" href="/">
      <img class="light" src="/assets/brand/logo-light.png" alt="OpenMeru" width="1086" height="290">
      <img class="dark" src="/assets/brand/logo-dark.png" alt="OpenMeru" width="650" height="174">
    </a>
    <nav class="links">
      <a href="/">{{ __('landing.navHome') }}</a>
      <a href="{{ $repo }}" target="_blank" rel="noopener"><i class="bi bi-github"></i> GitHub</a>
      <select class="lang" aria-label="{{ __('landing.language') }}" onchange="location.href='/docs?lang='+this.value">
        @foreach (\App\Support\Locales::ALL as $code => [$native])
          <option value="{{ $code }}" @selected($code === $locale)>{{ $native }}</option>
        @endforeach
      </select>
      <a class="btn" href="https://buymeacoffee.com/weslleyharakawa" target="_blank" rel="noopener"><i class="bi bi-heart"></i> {{ __('landing.footerCoffee') }}</a>
    </nav>
    <div class="phone-nav"><a href="{{ $repo }}" target="_blank" rel="noopener" aria-label="GitHub"><i class="bi bi-github"></i></a><button type="button" class="burger" aria-label="Menu" aria-haspopup="dialog" aria-controls="drawer"><span></span></button></div>
  </div>
</header>

<dialog class="drawer" id="drawer" aria-label="Menu">
  <div class="drawer-top"><a class="brand" href="/"><img class="light" src="/assets/brand/logo-light.png" alt="OpenMeru"><img class="dark" src="/assets/brand/logo-dark.png" alt="OpenMeru"></a><button type="button" class="drawer-close" aria-label="×"><i class="bi bi-x-lg"></i></button></div>
  <nav>
    <a href="/"><i class="bi bi-house"></i>{{ __('landing.navHome') }}</a>
    <a href="{{ $repo }}" target="_blank" rel="noopener"><i class="bi bi-github"></i>GitHub</a>
    <a class="nbtn" href="https://buymeacoffee.com/weslleyharakawa" target="_blank" rel="noopener"><i class="bi bi-heart"></i>{{ __('landing.footerCoffee') }}</a>
  </nav>
  <div class="drawer-langs">
    @foreach (\App\Support\Locales::ALL as $code => [$native, $tag])
    <a href="/docs?lang={{ $code }}" lang="{{ $tag }}" hreflang="{{ $tag }}" @class(['active' => $code === $locale])>{{ $native }}</a>
    @endforeach
  </div>
</dialog>

<div class="layout">
  <aside>
    <h4>{{ __('landing.footerDocs') }}</h4>
    @foreach ($sections as $s)
      <a href="#{{ $s['id'] }}">{{ $s['title'] }}</a>
    @endforeach
  </aside>
  <main>{!! $html !!}</main>
</div>

<footer>
  <div class="wrap">
    <span><a href="/">← openmeru.com</a></span>
    <span>© {{ date('Y') }} <a href="https://github.com/WeslleyHarakawa" target="_blank" rel="noopener">Weslley Harakawa</a> · <a href="{{ route('privacy') }}">{{ __('landing.footerPrivacy') }}</a> · <a href="{{ route('terms') }}">{{ __('landing.footerTerms') }}</a> · <a href="{{ $repo }}/blob/main/LICENSE" target="_blank" rel="noopener">{{ __('landing.footerLicense') }}</a></span>
  </div>
</footer>
<script>
  var links = [].slice.call(document.querySelectorAll("aside a")), heads = [].slice.call(document.querySelectorAll("main h2[id]"));
  var strip = document.querySelector("aside"), last = null;
  function mark() {
    var cur = heads[0]; heads.forEach(function (h) { if (h.getBoundingClientRect().top <= 130) cur = h; });
    links.forEach(function (a) {
      var on = cur && a.getAttribute("href") === "#" + cur.id;
      a.classList.toggle("on", on);
      // On a phone the menu is one line of tabs: keep the current one in view.
      if (on && a !== last) { last = a; if (strip.scrollWidth > strip.clientWidth) strip.scrollLeft = a.offsetLeft - strip.offsetLeft - (strip.clientWidth - a.offsetWidth) / 2; }
    });
  }
  window.addEventListener("scroll", mark); mark();
  (function () {
    var drawer = document.getElementById("drawer"), burger = document.querySelector(".burger");
    burger.addEventListener("click", function () { drawer.showModal(); });
    drawer.querySelector(".drawer-close").addEventListener("click", function () { drawer.close(); });
    drawer.addEventListener("click", function (e) { if (e.target.closest("a")) drawer.close(); });
    matchMedia("(min-width: 721px)").addEventListener("change", function (e) { if (e.matches && drawer.open) drawer.close(); });
  })();
</script>
</body>
</html>
