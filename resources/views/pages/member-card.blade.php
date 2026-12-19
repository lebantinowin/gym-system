<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ $gym }}</title>
    <x-site-icon :logo="$logo" />
    <script>if (window.frameElement) document.documentElement.classList.add('embedded');</script>
    <style>
        * { box-sizing:border-box }
        :root { --brand:{{ $color }}; --ink:#0b1b36; --ice:#81e5ff }
        body { margin:0; background:#eef3fa; color:var(--ink); font:15px/1.45 "Segoe UI",Arial,sans-serif }
        h1,h2,p { margin:0 }
        main { margin:32px auto; max-width:942px; background:#fff; border-radius:20px; overflow:hidden; box-shadow:0 10px 45px #10234614 }
        .embedded body { overflow:hidden }
        .embedded main { margin:0; max-width:none; border-radius:0; box-shadow:none }
        .embedded header { display:none }
        header,footer,.actions,.brand,.serial,.monogram,.print-button { display:flex; align-items:center }
        header,footer { justify-content:space-between; gap:16px; flex-wrap:wrap; padding:20px 26px }
        header a { color:#345380; font-size:14px; text-decoration:none }
        h1 { font-size:20px }
        .sheets {
            display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:26px;
            padding:24px 30px 32px; background-color:#f1f5fb;
            background-image:radial-gradient(#d6dfed .8px, transparent 1px); background-size:13px 13px;
        }
        .sheet { min-width:0 }
        .caption { display:flex; align-items:center; gap:10px; font-size:11px; line-height:1.4; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; color:#546780; margin-bottom:11px }
        .caption::after { content:""; height:1px; background:#d4dfef; flex:1 }
        .card {
            container-type:inline-size; position:relative; aspect-ratio:85.6/54; width:100%;
            overflow:hidden; background:white; border-radius:4.1% / 6.5%; isolation:isolate;
            box-shadow:0 14px 24px -10px #0e285a47, 0 2px 4px #101b3012;
            line-height:1.15; font-family:"Segoe UI",Arial,sans-serif;
        }
        .art { position:absolute; inset:0; width:100%; height:100%; z-index:-1 }
        .front { background:#0b1c3e; color:white }
        .brand { position:absolute; left:6%; top:8%; right:21%; gap:2.6cqw; height:9cqw }
        .brand strong { font-size:4.55cqw; font-weight:750; line-height:1.05; letter-spacing:-.13cqw; overflow-wrap:anywhere; max-height:10cqw; overflow:hidden }
        .monogram { width:8.6cqw; height:8.6cqw; flex:none; border-radius:2.4cqw; justify-content:center; color:var(--ink); background:white; overflow:hidden }
        .monogram svg { width:73%; height:73% }
        .monogram img { width:100%; height:100%; object-fit:contain }
        .identity { position:absolute; top:27%; left:6%; right:7%; height:45%; display:flex; gap:4.5cqw; align-items:center }
        .portrait {
            position:relative; display:grid; place-items:center; flex-shrink:0; width:23.8cqw; height:26cqw;
            border-radius:3.4cqw; background:linear-gradient(145deg,#e2f6ff,#9cbaff);
            color:#14376a; overflow:hidden; border:.58cqw solid white;
            box-shadow:0 0 0 .6cqw #d6efff32,0 2cqw 3cqw #00133433;
            font-size:8.5cqw; letter-spacing:-.35cqw; font-weight:750;
        }
        .portrait img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover }
        .identity section { flex:1; min-width:0 }
        .eyebrow { font-size:2.45cqw; line-height:1.2; letter-spacing:.4cqw; font-weight:700; text-transform:uppercase; color:var(--ice) }
        .name { margin-top:1.6cqw; font-size:6.2cqw; line-height:1.06; letter-spacing:-.19cqw; font-weight:750; overflow-wrap:anywhere; text-wrap:balance }
        .serial { position:absolute; left:6%; right:6%; bottom:0; height:22%; gap:4cqw; border-top:.25cqw solid #ffffff38 }
        .serial .eyebrow { color:#c6dcff; letter-spacing:.3cqw; font-size:2.35cqw }
        .code { display:block; font:bold 4.35cqw/1.15 Consolas,"Courier New",monospace; letter-spacing:.16cqw; white-space:nowrap }
        .back { border:1px solid #d2deed }
        .qr-zone { position:absolute; top:12%; left:5%; width:43cqw; height:43cqw; background:white; padding:.45cqw; border-radius:3cqw; border:.35cqw solid #d9e4f2 }
        .qr { display:block; width:100%; height:100% }
        .instructions { position:absolute; top:12%; height:68%; left:52%; width:44%; display:flex; flex-direction:column; justify-content:center }
        .instructions .eyebrow { color:#2851a1; font-size:2.2cqw; letter-spacing:.34cqw }
        .instructions h2 { font-size:5.05cqw; letter-spacing:-.22cqw; line-height:1.12; margin:1.7cqw 0 1.8cqw }
        .instructions p { font-size:3.05cqw; color:#506078; line-height:1.35; max-width:40cqw }
        .instructions .code { font-size:3.95cqw; letter-spacing:.08cqw; margin-top:2.2cqw }
        .contact { position:absolute; left:0; bottom:0; height:15%; width:100%; padding:0 5%; display:flex; justify-content:space-between; align-items:center; gap:2cqw; color:white; font-size:2.6cqw }
        .contact strong { white-space:nowrap; max-width:45%; overflow:hidden; text-overflow:ellipsis }
        footer { border-top:1px solid #dbe4f1; padding-block:20px }
        .tips { flex:1 1 290px; color:#566881; font-size:13px; line-height:1.55 }
        .tips strong { display:block; color:#273b57; font-weight:600 }
        .actions { gap:10px }
        button,select { min-height:43px; padding:0 14px; border:1px solid #cfdae8; color:var(--ink); background:white; border-radius:10px; font:600 14px "Segoe UI",Arial,sans-serif; cursor:pointer }
        select { appearance:none; width:100%; padding-right:34px }
        .layout { position:relative }
        .layout::after { position:absolute; pointer-events:none; content:""; right:15px; top:16px; width:7px; height:7px; transform:rotate(45deg); border:solid #506078; border-width:0 1.5px 1.5px 0 }
        .print-button { justify-content:center; gap:9px; color:white; background:#1d4ed8; border-color:#1d4ed8; padding:0 18px }
        .print-button:hover { background:#193eac }
        .print-button svg { width:17px; height:17px }
        .single-tip, .single .duplex-tip { display:none }
        .single .single-tip { display:inline }
        @media screen and (max-width:760px) {
            main { margin:0 auto; border-radius:0 }
            .sheets { grid-template-columns:minmax(0,430px); justify-content:center; padding:18px; gap:21px }
            footer { gap:12px; padding:16px 18px }
            .tips { flex-basis:100% }
            .actions { flex:1; flex-wrap:wrap }
            .layout { flex:1 1 175px }
            .layout select { font-size:13px; padding-left:10px; min-width:0 }
            .print-button { flex:1; white-space:nowrap; padding:0 12px }
        }
        @page { size:portrait; margin:12mm }
        @media print {
            body { background:white; print-color-adjust:exact; -webkit-print-color-adjust:exact }
            .embedded body, main, .sheets { overflow:visible }
            main,.sheets { display:block; margin:0; padding:0; max-width:none; border:0; background:white; box-shadow:none; border-radius:0 }
            header,footer,.caption { display:none }
            .sheet { width:85.6mm; max-width:none; margin:0 auto; break-inside:avoid }
            .sheet + .sheet { break-before:page }
            .card { width:85.6mm; height:54mm; box-shadow:none; outline:.15mm solid #a4b2c2; outline-offset:-.15mm }
            body.single .sheet + .sheet { break-before:auto; margin-top:8mm }
        }
    </style>
</head>
<body>
@php
    $words = preg_split('/\s+/u', trim($member->name), -1, PREG_SPLIT_NO_EMPTY);
    $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    $hasPhoto = $member->profile_picture && $member->profile_picture !== 'default.png';
@endphp
<main data-member-id>
    <header>
        <h1>Member ID preview</h1>
        <a href="{{ route('members') }}">← Back to members</a>
    </header>
    <div class="sheets">
        <div class="sheet">
            <p class="caption">Front</p>
            <article class="card front">
                <svg class="art" viewBox="0 0 856 540" preserveAspectRatio="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="midnight" x2="1" y2=".55">
                            <stop stop-color="#061633"/><stop offset=".6" stop-color="#0b285b"/><stop offset="1" stop-color="#113885"/>
                        </linearGradient>
                        <linearGradient id="ribbon" x1="0" y1="1" x2=".85" y2="0">
                            <stop stop-color="#0f2656"/><stop offset=".7" stop-color="{{ $color }}"/><stop offset="1" stop-color="#4894ff"/>
                        </linearGradient>
                        <linearGradient id="foil" x1="0" y1="0" x2=".9" y2="1">
                            <stop stop-color="#e5fbff"/><stop offset=".5" stop-color="#6ee4ff"/><stop offset="1" stop-color="#83a3ff"/>
                        </linearGradient>
                    </defs>
                    <path fill="url(#midnight)" d="M0 0H856V540H0Z"/>
                    <path fill="url(#ribbon)" d="M465 0H856V540H588L773 208Z" opacity=".67"/>
                    <path fill="url(#ribbon)" d="M795 0H856V540H560Z"/>
                    <path d="M856 140V540H646Z" fill="#091b51" opacity=".46"/>
                    <g stroke="#97deff" fill="none" opacity=".20" stroke-width="1.25">
                        @for($i=0; $i<24; $i++)
                            <path d="M{{ 265 + $i*12 }} -34 Q{{ 545 + $i*10 }} {{ 205 - $i*6 }} 920 {{ 93 + $i*10 }}"/>
                        @endfor
                    </g>
                    <path d="M0 387L372 540H0Z" fill="{{ $color }}" opacity=".24"/>
                    <path d="M864 200L685 540H705L864 238Z" fill="url(#foil)"/>
                    <path d="M864 265L719 540" stroke="#c7f8ff" stroke-width="2"/>
                    <path d="M728 48H747L726 92H707Z M757 48H776L755 92H736Z M786 48H805L784 92H765Z" fill="url(#foil)"/>
                </svg>
                <div class="brand">
                    <span class="monogram">
                        @if($logo)
                            <img src="{{ asset('storage/'.$logo) }}" alt="" onerror="this.hidden=true;this.nextElementSibling.style.display='block'">
                        @endif
                        <x-icon name="dumbbell" :style="$logo ? 'display:none' : ''" />
                    </span>
                    <strong @if(mb_strlen($gym)>32) style="font-size:2.7cqw" @endif>{{ $gym }}</strong>
                </div>
                <div class="identity">
                    <div class="portrait">
                        <span>{{ $initials }}</span>
                        @if($hasPhoto)
                            <img src="{{ asset('storage/'.$member->profile_picture) }}" alt="" onerror="this.hidden=true">
                        @endif
                    </div>
                    <section>
                        <span class="eyebrow">Gym member</span>
                        <h2 class="name">{{ $member->name }}</h2>
                    </section>
                </div>
                <div class="serial"><span class="eyebrow">Member ID</span><strong class="code">{{ $code }}</strong></div>
            </article>
        </div>
        <div class="sheet">
            <p class="caption">Back</p>
            <article class="card back">
                <svg class="art" viewBox="0 0 856 540" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="#f4f8ff" d="M0 0H495L240 540H0Z"/>
                    <path fill="{{ $color }}" d="M0 0H856V11H0Z"/>
                    <path fill="#0a1f45" d="M0 455H856V540H0Z"/>
                    <path fill="{{ $color }}" opacity=".54" d="M663 455H856V540H623Z"/>
                    <path fill="#66d5ff" d="M811 0H828L795 70H778Z M837 0H854L821 70H804Z"/>
                </svg>
                <div class="qr-zone"><img class="qr" src="{{ $qr }}" alt="Check-in QR for {{ $code }}"></div>
                <section class="instructions">
                    <span class="eyebrow">Front desk</span>
                    <h2>Scan to check in</h2>
                    <p>Show this QR code or give staff your member ID.</p>
                    <strong class="code">{{ $code }}</strong>
                </section>
                <div class="contact">
                    <span>If found, please return to the gym.</span>
                    @if($phone)<strong>{{ $phone }}</strong>@endif
                </div>
            </article>
        </div>
    </div>
    <footer>
        <div class="tips">
            <strong>85.6 × 54 mm &nbsp;·&nbsp; Portrait &nbsp;·&nbsp; 100% scale</strong>
            <span class="duplex-tip">Print on both sides, flip on the long edge and turn off headers and footers.</span>
            <span class="single-tip">Turn off headers and footers, then cut out and join the two sides.</span>
        </div>
        <div class="actions">
            <div class="layout">
                <select aria-label="Print layout">
                    <option value="duplex">Double-sided</option>
                    <option value="single">Both sides on one sheet</option>
                </select>
            </div>
            <button type="button" class="print-button" onclick="window.print()">
                <x-icon name="printer" />
                Print ID
            </button>
        </div>
    </footer>
</main>
<script>
    const layout = document.querySelector('select');
    const syncLayout = () => document.body.classList.toggle('single', layout.value === 'single');
    layout.addEventListener('change', syncLayout);
    syncLayout();

    // Fit longer names without shortening the identity printed on the card.
    const identity = document.querySelector('.identity');
    const nameText = identity.querySelector('.name');
    const fitName = () => {
        if (!identity.clientWidth) return;
        let size = 6.2;
        nameText.style.fontSize = size + 'cqw';
        while (nameText.parentElement.offsetHeight > identity.clientHeight && size > 2.5) {
            size -= .2;
            nameText.style.fontSize = size + 'cqw';
        }
    };
    new ResizeObserver(fitName).observe(identity);
    fitName();
</script>
</body>
</html>
