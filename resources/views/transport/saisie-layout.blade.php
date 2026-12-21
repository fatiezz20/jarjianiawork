<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'Devis de transport') · Jarjinia Workspace</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #19283d; background: #f3f5f8; font: 1rem/1.5 system-ui, sans-serif; }
        .transport-standalone { display: grid; gap: 1rem; width: min(100% - 2rem, 56rem); margin: clamp(1rem, 5vw, 2.5rem) auto; }
        header, .transport-block { padding: clamp(.9rem, 3vw, 1.5rem); border: 1px solid #d9e1eb; background: #fff; border-radius: 1rem; }
        header, .transport-block, .transport-block-body { display: grid; gap: .9rem; min-width: 0; }
        .transport-block .transport-block { padding: 1rem; border-radius: .75rem; }
        h1, h2, h3, p, dl, dd, ol, ul { margin: 0; overflow-wrap: anywhere; }
        h1 { font-size: clamp(1.45rem, 4vw, 2rem); line-height: 1.2; }
        h2 { font-size: 1.2rem; }
        h3 { font-size: 1rem; }
        ol, ul { padding-inline-start: 1.5rem; }
        [hidden] { display: none !important; }
        .transport-inline { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .transport-selects { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr)); gap: .8rem; }
        .transport-quote-context { padding: .85rem 1rem; border-radius: .7rem; background: #f5f7fa; }
        .transport-quote-context dt, .transport-muted { color: #53637b; font-size: .88rem; }
        .transport-quote-context dd { font-weight: 650; }
        .transport-devis-jour { align-items: center; padding-block: .55rem; border-top: 1px solid #d9e1eb; }
        .transport-detail-note { white-space: pre-wrap; }
        .transport-extra, .transport-message { display: grid; gap: .5rem; border-left: 3px solid #285992; border-radius: .4rem; background: #f5f7fa; padding: .8rem 1rem; }
        .transport-message-error { color: #a23143; border-color: #a23143; }
        .field { display: grid; gap: .25rem; min-width: 0; font-size: .9rem; }
        input:not([type="hidden"]), select, textarea { width: 100%; min-height: 2.65rem; padding: .5rem .65rem; color: inherit; background: #fff; font: inherit; border: 1px solid #bacde5; border-radius: .55rem; }
        textarea { resize: vertical; }
        .button { display: inline-flex; align-items: center; justify-content: center; min-height: 2.65rem; padding: .5rem .8rem; border: 1px solid #bacde5; border-radius: .55rem; color: #214575; background: #fff; text-decoration: none; font: inherit; font-weight: 600; cursor: pointer; }
        .button-primary { color: #fff; border-color: #19283d; background: #19283d; }
        .button:hover { border-color: #285992; }
        :focus-visible { outline: 2px solid #3b78b8; outline-offset: 2px; }
        output, summary { font-weight: 650; }
        summary { cursor: pointer; }
        details > .transport-block-body { margin-top: 1rem; }
        .transport-partage-duree { max-width: 10rem; }
    </style>
</head>
<body>
<main class="transport-standalone">
    @yield('content')
</main>
</body>
</html>
