<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Mitglieder')</title>
<style>
  body{font-family:system-ui,sans-serif;margin:0;background:#f3f4f6}
  .page{margin:2rem}
  .center{display:flex;min-height:100vh;align-items:center;justify-content:center}
  .card{background:#fff;padding:2rem;border-radius:8px;box-shadow:0 2px 8px #0002;width:280px}
  .card.wide{width:100%;max-width:420px}
  label{display:block;margin-top:1rem;font-size:.9rem}
  input{width:100%;padding:.5rem;margin-top:.25rem;box-sizing:border-box}
  button{margin-top:1.5rem;padding:.6rem 1rem;cursor:pointer}
  .err{color:#b91c1c;margin-top:.5rem;font-size:.9rem}
  .ok{color:#15803d;margin-bottom:1rem}

  .nav{background:#1f2937;display:flex;gap:.25rem;padding:0 1rem}
  .nav .menu{position:relative}
  .nav .menu > span{display:block;color:#fff;padding:.9rem 1rem;cursor:pointer;user-select:none}
  .nav .menu:hover > span,.nav .menu:focus-within > span{background:#374151}
  .nav .menu.right{margin-left:auto}
  .nav .menu > a.navlink{display:block;color:#fff;padding:.9rem 1rem;text-decoration:none}
  .nav .menu:hover > a.navlink{background:#374151}
  .nav .drop{display:none;position:absolute;top:100%;left:0;min-width:200px;background:#fff;border-radius:0 0 6px 6px;box-shadow:0 4px 12px #0003;z-index:10}
  .nav .menu.edge .drop{left:auto;right:0}
  .nav .menu:hover .drop,.nav .menu:focus-within .drop{display:block}
  .nav .drop a,.nav .drop button,.nav .drop .empty{display:block;width:100%;box-sizing:border-box;text-align:left;margin:0;padding:.7rem 1rem;border:0;background:none;font:inherit;color:#111827;text-decoration:none;cursor:pointer}
  .nav .drop a:hover,.nav .drop button:hover{background:#f3f4f6}
  .nav .drop .empty{color:#6b7280;cursor:default;font-style:italic}
  table{border-collapse:collapse;background:#fff;box-shadow:0 2px 8px #0002;border-radius:8px;overflow:hidden}
  th,td{padding:.6rem 1rem;text-align:left;border-bottom:1px solid #e5e7eb;vertical-align:top}
  th{background:#f9fafb;font-size:.85rem}
  th a{color:inherit;text-decoration:none;white-space:nowrap}
  th a:hover{text-decoration:underline}
  .actions{white-space:nowrap}
  tr.storniert td{color:#6b7280;background:#f3f4f6}
  tr.storniert td:not(:last-child){text-decoration:line-through}
  .actions form{display:inline}
  .actions a,.actions button{margin:0 .5rem 0 0;padding:0;border:0;background:none;color:#1d4ed8;cursor:pointer;font:inherit;text-decoration:underline}
  .actions button.danger{color:#b91c1c}
  .btn{display:inline-block;padding:.6rem 1rem;background:#1f2937;color:#fff;border-radius:4px;text-decoration:none}
  .toolbar{margin-bottom:1rem}
  .checks label{display:flex;gap:.5rem;align-items:center;margin-top:.4rem}
  .checks input{width:auto;margin:0}
  .tabs{display:flex;gap:.25rem;border-bottom:1px solid #d1d5db;margin-bottom:1rem}
  .tabs a{padding:.55rem 1rem;color:#374151;text-decoration:none;border-radius:6px 6px 0 0}
  .tabs a.aktiv{background:#fff;font-weight:600;box-shadow:0 -1px 4px #0001}
  .badge{display:inline-block;padding:.1rem .55rem;border-radius:999px;font-size:.8rem;font-weight:600}
  .badge-aktiv{background:#dcfce7;color:#166534}
  .badge-ausstehend{background:#fef3c7;color:#92400e}
  .badge-gedruckt{background:#dbeafe;color:#1e40af}
  .badge-gesperrt{background:#fee2e2;color:#991b1b}
  .warnhinweis{background:#fef3c7;color:#92400e;border-radius:6px;padding:.6rem 1rem;margin-bottom:1rem}
  .inline-reset{display:flex;gap:.4rem;align-items:center;margin-bottom:.4rem}
  .inline-reset input{width:9rem;margin:0;padding:.3rem}
  .actions .inline-reset button{margin:0}
  .mitglied-zeile{display:flex;gap:1rem;align-items:center;margin:.25rem 0}
  .mitglied-zeile button{margin:0;padding:0;border:0;background:none;color:#b91c1c;cursor:pointer;font:inherit;text-decoration:underline}
  .flag-form{display:block;margin:.25rem 0;font-size:.85rem}
  .flag-form label{display:flex;align-items:center;gap:.4rem;margin:0;white-space:nowrap;cursor:pointer}
  .flag-form input[type=checkbox]{width:auto;margin:0}
  td.actions .zeilenaktionen{margin-top:.4rem}
  .muted{color:#6b7280;font-size:.85rem}
  .card.xl{width:100%;max-width:900px}
  .tabs{display:flex;gap:.25rem;border-bottom:2px solid #e5e7eb;margin-bottom:1rem;flex-wrap:wrap}
  .tabs button{margin:0 0 -2px 0;padding:.6rem 1rem;background:none;border:0;border-bottom:2px solid transparent;cursor:pointer;font:inherit}
  .tabs button.active{border-bottom-color:#1f2937;font-weight:600}
  .tabs button.has-error{color:#b91c1c}
  .tabpane{display:none}
  .tabpane.active{display:block}
  .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0 1rem}
  .grid .full{grid-column:1/-1}
  select,textarea{width:100%;padding:.5rem;margin-top:.25rem;box-sizing:border-box;font:inherit}
  textarea{min-height:5rem}
  .filter{display:flex;gap:.5rem;flex-wrap:wrap;align-items:end;margin-bottom:1rem}
  .filter input,.filter select{width:auto;margin:0}
  .filter button{margin:0}
  .pager{margin-top:1rem}
  .pager nav svg{width:1rem;height:1rem}
  h3{margin:1.5rem 0 0}
  .saal{display:flex;flex-direction:column;gap:2rem;background:#fff;border-radius:8px;box-shadow:0 2px 8px #0002;padding:1.5rem;overflow-x:auto;width:fit-content;max-width:100%}
  .saal-reihe{display:flex;gap:3rem}
  .saal-block{display:flex;gap:.75rem}
  .tisch-leer{width:44px;flex:none}
  .tisch{display:flex;gap:3px;align-items:stretch}
  .tisch-sitze{display:flex;flex-direction:column;gap:3px}
  .tisch-nr{font-size:.65rem;color:#6b7280;text-align:center;margin-bottom:2px}
  .tisch-balken{width:12px;background:#fef3c7;border:1px solid #eab308;border-radius:6px}
  .sitz{width:13px;height:13px;border-radius:50%;box-sizing:border-box;border:1px solid #374151;background:#9ca3af;display:block}
  .sitz.frei{background:#4ade80;border-color:#15803d}
  .sitz.reserviert{background:#facc15;border-color:#a16207}
  .sitz.verkauft,.sitz.bezahlt{background:#9ca3af;border-color:#4b5563;position:relative}
  .sitz.verkauft::after,.sitz.bezahlt::after{content:"×";position:absolute;inset:-4px 0 0 0;font-size:11px;line-height:13px;text-align:center;color:#111827}
  .sitz.aus{background:#ef4444;border-color:#991b1b}
  .sitz.zusatz{border-style:dashed}
  .sitz.gesperrt{background:#1f2937;border-color:#111827}
  .sitz[data-id]{cursor:pointer}
  .sitz.warenkorb{box-shadow:0 0 0 2px #f97316}
  .sitz.gewaehlt{outline:2px solid #2563eb;outline-offset:1px}
  .tisch-nr{cursor:pointer}
  .tisch-nr:hover{color:#111827;text-decoration:underline}
  .statusleiste{display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;margin:.5rem 0 1rem}
  .statusleiste select{width:auto;margin:0}
  .statusleiste button{margin:0}
  .statusleiste button:disabled{opacity:.5;cursor:default}
  .dialog{border:0;border-radius:8px;box-shadow:0 8px 32px #0005;padding:1.5rem;width:min(520px,92vw)}
  .dialog::backdrop{background:#0006}
  .dialog h2{margin-top:0}
  .dialog .auswahlgruppe{margin-top:1rem;font-weight:600;font-size:.9rem}
  .dialog label.auswahl{display:flex;align-items:center;gap:.6rem;margin-top:.75rem;font-size:1rem;cursor:pointer}
  .dialog label.auswahl input{width:auto;margin:0}
  .dialog-aktionen{display:flex;gap:.5rem;margin-top:1.5rem}
  .dialog-aktionen button{margin:0}
  .logo-vorschau{display:inline-block;margin:.5rem 0;padding:.5rem;border:1px solid #e5e7eb;border-radius:6px;background:repeating-conic-gradient(#f3f4f6 0 25%,#fff 0 50%) 0 0/16px 16px}
  .logo-vorschau img{display:block;max-height:80px;max-width:100%}
  .logo-zeile .logo-vorschau img{max-height:none}
  .logo-zeile{display:flex;gap:1rem;align-items:flex-end}
  .logo-zeile label{flex:1;min-width:0}
  .logo-zeile .logo-vorschau{flex:none;margin:0}
  .logo-vorschau[hidden]{display:none}
  .legende{display:flex;gap:1rem;flex-wrap:wrap;align-items:center;margin:1rem 0}
  .legende .sitz{display:inline-block;vertical-align:middle;margin-right:.3rem}
</style>
</head>
<body>
@auth
  @include('partials.menu')
@endauth
@yield('content')
</body>
</html>
