<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CTRU FHIR Facade · API</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui.css">
    <link rel="stylesheet" href="{{ asset('css/docs.css') }}">
</head>
<body>

<header class="hero">
    <div class="wrap">
        <p class="eyebrow">CHAKRA · Clinical Trial Research Unit</p>
        <h1>CTRU FHIR Facade</h1>
        <p class="lede">
            Internal clinical-trial records served as HL7 FHIR R4, with CTRI and CDSCO
            adaptors and a tamper-evident audit trail.
        </p>
        <ul class="badges">
            <li>FHIR R4</li>
            <li>application/fhir+json</li>
            <li>DPDP Act 2023</li>
            <li>NDCT Rules 2019</li>
        </ul>
    </div>
</header>

<main class="wrap">
    <section class="cards">
        <a class="card" href="#/Read/get_ResearchStudy__id_">
            <span class="tag read">Read</span>
            <h2>Research studies</h2>
            <p>Trials as <code>ResearchStudy</code>, subjects as a searchset <code>Bundle</code>, and adverse events.</p>
        </a>
        <a class="card" href="#/Read/get_ResearchSubject">
            <span class="tag privacy">Privacy</span>
            <h2>Pseudonymised subjects</h2>
            <p>Only the screening code leaves the system. Hospital MRNs, gender and birth year never do.</p>
        </a>
        <a class="card" href="#/Regulatory/get_ResearchStudy__id___export_ctri">
            <span class="tag reg">CTRI</span>
            <h2>Registry export</h2>
            <p>Transaction <code>Bundle</code> with phase, ethics approval and per-site enrollment.</p>
        </a>
        <a class="card" href="#/Regulatory/post_AdverseEvent__report_cdsco">
            <span class="tag reg">CDSCO</span>
            <h2>24-hour SAE clock</h2>
            <p>Computes the reporting delay. Over 24 h gives <code>LATE_DISPATCH</code> and an escalation alert.</p>
        </a>
        <div class="card static">
            <span class="tag audit">Audit</span>
            <h2>Hash-chained log</h2>
            <p>Every export logs caller, action and the SHA-256 of the payload. Check it with <code>php artisan audit:verify</code>.</p>
        </div>
    </section>

    <section class="howto">
        <div>
            <h3>Try it</h3>
            <ol>
                <li>Open an endpoint below and click <b>Try it out</b>.</li>
                <li>Use the seed ids <code>trial-001</code>, <code>trial-002</code>, <code>ae-901</code>, <code>ae-902</code>.</li>
                <li>Regulatory calls need an <code>X-Caller-Id</code> header (any name, e.g. <code>reviewer</code>).</li>
            </ol>
        </div>
        <div>
            <h3>Expected results</h3>
            <table>
                <tr><td><code>ae-901</code></td><td>5.75 h</td><td><span class="pill ok">COMPLIANT_WITHIN_24H</span></td></tr>
                <tr><td><code>ae-902</code></td><td>51.75 h</td><td><span class="pill late">LATE_DISPATCH</span></td></tr>
                <tr><td><code>trial-999</code></td><td>404</td><td><span class="pill muted">OperationOutcome</span></td></tr>
            </table>
        </div>
    </section>

    <div id="swagger-ui"></div>
</main>

<footer class="wrap foot">
    Spec: <a href="{{ route('docs.spec', absolute: false) }}">openapi.yaml</a>
</footer>

<script src="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui-bundle.js"></script>
<script>
    const ui = SwaggerUIBundle({
        url: '{{ route('docs.spec', absolute: false) }}',
        dom_id: '#swagger-ui',
        deepLinking: true,
        tryItOutEnabled: true,
        displayRequestDuration: true,
        defaultModelsExpandDepth: -1,
        syntaxHighlight: { theme: 'nord' },
    });

    // Swagger only reads the #/Tag/operation hash on load, so the cards open it themselves.
    window.addEventListener('hashchange', () => {
        const [, tag, operationId] = location.hash.split('/');
        if (!operationId) return;

        ui.layoutActions.show(['operations', tag, operationId], true);
        setTimeout(() => {
            document.getElementById(`operations-${tag}-${operationId}`)
                ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 50);
    });
</script>
</body>
</html>
