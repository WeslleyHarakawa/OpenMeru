<footer class="app-footer">
@if (\App\Support\Brand::isCustom())
  {{-- A branded install is the client's own webmail: its name only, no product credits or OpenMeru's legal pages. --}}
  <span class="foot-left">© {{ date('Y') }} {{ \App\Support\Brand::name() }}. {{ __('allRightsReserved') }}</span>
@else
  <span class="foot-left">© {{ date('Y') }} <a href="https://openmeru.com" target="_blank" rel="noopener">OpenMeru</a>. {{ __('allRightsReserved') }}</span>
  <span class="foot-center">{!! __('developedBy', ['name' => '<a href="https://www.linkedin.com/in/weslleyharakawa" target="_blank" rel="noopener">Weslley Harakawa</a>']) !!} <a class="foot-coffee" href="https://buymeacoffee.com/weslleyharakawa" target="_blank" rel="noopener"><i class="bi bi-heart"></i> {{ __('buyCoffee') }}</a></span>
  <span class="foot-right">
    <a href="{{ url('/privacy') }}" data-i18n="privacy">{{ __('privacy') }}</a>
    <a href="{{ url('/terms') }}" data-i18n="terms">{{ __('terms') }}</a>
  </span>
@endif
</footer>
