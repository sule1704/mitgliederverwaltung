@php
    $klassen = trim('sitz '.$sitz->status
        .($sitz->istZusatzplatz() ? ' zusatz' : '')
        .($sitz->imWarenkorb() && $sitz->warenkorb_user_id === auth()->id() ? ' warenkorb' : ''));
    $titel = "Tisch {$sitz->tisch}, Platz {$sitz->bezeichnung()} · ".($sitz->istAus() ? 'Zusatzplatz aus' : $sitz->status)
        .($sitz->kategorie ? ' · '.$sitz->kategorie : '')
        .($sitz->imWarenkorb() ? ' · im Warenkorb' : '');
@endphp
<span class="{{ $klassen }}" data-id="{{ $sitz->id }}" title="{{ $titel }}"></span>
