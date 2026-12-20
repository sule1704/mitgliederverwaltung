<nav class="nav">
  @can('mitglieder-sehen')
  <div class="menu" tabindex="0">
    <span>Mitglieder</span>
    <div class="drop">
      <a href="{{ route('mitglieder.index') }}">Mitgliederliste</a>
      @can('mitglieder-bearbeiten')<a href="{{ route('mitglieder.create') }}">Mitglied anlegen</a>@endcan
    </div>
  </div>
  @endcan
  <div class="menu" tabindex="0">
    <span>Veranstaltungen</span>
    <div class="drop">
      <a href="{{ route('prunksitzungen.create') }}">Prunksitzung erzeugen</a>
      <a href="{{ route('prunksitzungen.index') }}">Prunksitzungen ändern / löschen</a>
      <a href="{{ route('bestellungen.index') }}">Bestellungen</a>
    </div>
  </div>
  <div class="menu right">
    <a class="navlink" href="{{ route('warenkorb.index') }}">Warenkorb ({{ app(\App\Services\WarenkorbService::class)->anzahl((int) auth()->id()) }})</a>
  </div>
  @can('administer')
  <div class="menu edge" tabindex="0">
    <span>Verwaltung</span>
    <div class="drop">
      <a href="{{ route('verwaltung.users.index') }}">Benutzer</a>
      <a href="{{ route('verwaltung.roles.index') }}">Rollen</a>
      <a href="{{ route('verwaltung.beitragsgruppen.index') }}">Beitragsgruppen</a>
      <a href="{{ route('verwaltung.eigenschaftgruppen.index') }}">Eigenschaften</a>
      <a href="{{ route('verwaltung.zusatzfelder.index') }}">Zusatzfelder</a>
    </div>
  </div>
  @endcan
  <div class="menu edge" tabindex="0">
    <span>Account ({{ auth()->user()->name }})</span>
    <div class="drop">
      @unless (auth()->user()->password_locked)<a href="{{ route('account.password.edit') }}">Passwort ändern</a>@endunless
      <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Abmelden</button></form>
    </div>
  </div>
</nav>
