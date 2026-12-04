<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CTRU FHIR Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&family=JetBrains+Mono:wght@400;600&display=swap">
    <link rel="stylesheet" href="{{ asset('css/docs.css') }}?v={{ filemtime(public_path('css/docs.css')) }}">
</head>
<body>

<header class="band top">
    <div class="brand">
        <span class="mark">CTRU</span>
        <span>FHIR R4 facade · CHAKRA</span>
    </div>
    <nav>
        <a href="#overview" class="tab">Overview</a>
        <a href="#console" class="tab">Try the API</a>
        <a href="#audit" class="tab">Audit log</a>
    </nav>
</header>

<main id="view-overview" class="view">
<section class="band hero">
    <div class="headline">
        <h1>{{ $lateCount }} of {{ $saes->count() }} serious adverse events missed the {{ $window }}-hour CDSCO window</h1>
        <p>Computed from occurred and reported timestamps in the seed data. Late or unprovable events are escalated and every regulatory export is hash-logged.</p>
    </div>
    <dl class="figures">
        <div><dt>Trials</dt><dd>{{ $trials->count() }}</dd></div>
        <div><dt>Subjects</dt><dd>{{ $trials->sum('subjects_count') }}</dd></div>
        <div><dt>SAEs</dt><dd>{{ $saes->count() }}</dd></div>
        <div class="alert"><dt>Late</dt><dd>{{ $lateCount }}</dd></div>
    </dl>

    <div class="clock" aria-label="Reporting delay per serious adverse event">
        <div class="axis">
            @for ($h = 0; $h <= $axisHours; $h += 12)
                <span style="left: {{ $h / $axisHours * 100 }}%">{{ $h }} h</span>
            @endfor
            <i class="limit" style="left: {{ $window / $axisHours * 100 }}%"><b>{{ $window }} h limit</b></i>
        </div>
        @foreach ($saes as $event)
            @php($a = $event['assessment'])
            @php($isLate = $a->status->requiresEscalation())
            <div class="row">
                <div class="who">
                    <b>{{ $event['id'] }}</b>
                    <small>{{ $event['subject'] }} · {{ $event['description'] }}</small>
                </div>
                <div class="track">
                    <div class="bar {{ $isLate ? 'late' : 'ok' }}" style="width: {{ $a->latencyHours() / $axisHours * 100 }}%"></div>
                </div>
                <div class="val {{ $isLate ? 'late' : 'ok' }}">
                    {{ number_format($a->latencyHours(), 2) }} h
                    <small>{{ $a->status->value }}</small>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="band studies">
    @foreach ($trials as $trial)
        <article>
            <code>{{ $trial->id }}</code>
            <h2>{{ $trial->protocol_title }}</h2>
            <p>{{ $trial->phase }} · {{ ucfirst($trial->status) }} · {{ $trial->subjects_count }} of {{ $trial->target_enrollment }} enrolled · {{ $trial->ctri_registration_id }}</p>
        </article>
    @endforeach
</section>

<div class="band next">
    <a class="cta" href="#console">Try the API &rarr;</a>
</div>
</main>

<section class="band console view" id="view-console" hidden>
    <div class="console-head">
        <h2>Try the API</h2>
        <ol class="steps">
            <li><b>Pick</b> an endpoint on the left.</li>
            <li><b>Choose</b> an example id, or type your own.</li>
            <li><b>Send</b> and read the summary above the raw FHIR JSON.</li>
        </ol>
    </div>

    <div class="console-grid">
        <ul class="endpoints" id="endpoints"></ul>

        <div class="panel">
            <form id="request">
                <div class="line">
                    <span class="method" id="method">GET</span>
                    <code class="path" id="path"></code>
                </div>
                <p class="desc" id="desc"></p>
                <div class="fields" id="fields"></div>
                <div class="field" id="body-field" hidden>
                    <label for="body">Request body (FHIR Parameters)</label>
                    <span id="body-examples"></span>
                    <textarea id="body" rows="7" spellcheck="false"></textarea>
                </div>
                <button type="submit" id="send">Send request</button>
            </form>

            <p class="placeholder" id="placeholder">The response shows up here after you press <b>Send request</b>.</p>
            <div class="response" id="response" hidden>
                <p class="summary" id="summary"></p>
                <div class="meta">
                    <span class="status" id="status"></span>
                    <span id="elapsed"></span>
                    <code id="url"></code>
                </div>
                <dl class="headers" id="headers"></dl>
                <pre id="json"></pre>
            </div>
        </div>
    </div>
</section>

<section class="band console view" id="view-audit" hidden>
    <div class="console-head">
        <h2>Audit log</h2>
        <p class="steps-note">Every CTRI export and CDSCO report adds one entry. Each entry holds the SHA-256 of the exported payload and the hash of the entry before it, so changing any old row breaks the chain.</p>
    </div>
    <p class="summary" id="chain"></p>
    <div class="table-wrap">
        <table class="audit">
            <thead>
                <tr><th>#</th><th>Time (UTC)</th><th>Caller</th><th>Action</th><th>Status</th><th>Payload SHA-256</th><th>Entry hash</th></tr>
            </thead>
            <tbody id="audit-rows"></tbody>
        </table>
    </div>
</section>

<footer class="band foot">
    Hospital MRNs, gender and birth year never leave this service; subjects are identified only by screening code.
</footer>

<script src="{{ asset('js/console.js') }}?v={{ filemtime(public_path('js/console.js')) }}"></script>
</body>
</html>
