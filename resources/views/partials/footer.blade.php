<footer class="app-footer">
  {{-- The same footer on every install, whatever its brand. --}}
  <span class="foot-line">
    <span>© {{ date('Y') }} <a href="https://openmeru.com" target="_blank" rel="noopener">OpenMeru</a>. {{ __('allRightsReserved', [], 'en') }}</span>
    <span>{!! __('developedBy', ['name' => '<a href="https://www.linkedin.com/in/weslleyharakawa" target="_blank" rel="noopener">Weslley Harakawa</a>'], 'en') !!}</span>
  </span>
  <span class="foot-line">
    <a href="https://github.com/WeslleyHarakawa/OpenMeru" target="_blank" rel="noopener"><i class="bi bi-github"></i> GitHub</a>
    <a class="foot-coffee" href="https://buymeacoffee.com/weslleyharakawa" target="_blank" rel="noopener"><i class="bi bi-heart"></i> {{ __('buyCoffee') }}</a>
    <a href="https://github.com/WeslleyHarakawa/OpenMeru/blob/main/LICENSE" target="_blank" rel="noopener">{{ __('landing.footerLicense') }}</a>
    <a href="https://openmeru.com/privacy" data-i18n="footerPrivacy">{{ __('footerPrivacy') }}</a>
    <a href="https://openmeru.com/terms" data-i18n="footerTerms">{{ __('footerTerms') }}</a>
  </span>
</footer>
