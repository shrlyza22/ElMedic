<div class="lang-switch" role="group" aria-label="Bahasa / Language">
    <a href="{{ route('bahasa', 'id') }}" lang="id" title="Bahasa Indonesia" class="{{ app()->getLocale() === 'id' ? 'active' : '' }}">ID</a>
    <a href="{{ route('bahasa', 'en') }}" lang="en" title="English" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
</div>
