// Small API console for /docs: pick an endpoint, fill the inputs, send, show the response.
{
    const cdscoBody = (id) => JSON.stringify({
        resourceType: 'Parameters',
        parameter: [{ name: 'adverseEvent', valueReference: { reference: `AdverseEvent/${id}` } }],
    }, null, 2);

    const endpoints = [
        { group: 'Read' },
        {
            method: 'GET', path: '/fhir/ResearchStudy/{id}', title: 'Read a study',
            desc: 'A trial mapped to a FHIR ResearchStudy. Try trial-999 to see the 404 OperationOutcome.',
            fields: [{ name: 'id', value: 'trial-001' }],
        },
        {
            method: 'GET', path: '/fhir/ResearchSubject?study={study}', title: 'Subjects of a study',
            desc: 'Searchset Bundle of ResearchSubject. Only the screening code identifies a subject.',
            fields: [{ name: 'study', value: 'trial-001' }],
        },
        {
            method: 'GET', path: '/fhir/AdverseEvent/{id}', title: 'Read an adverse event',
            desc: 'Linked to its study by reference and to the subject by screening code.',
            fields: [{ name: 'id', value: 'ae-902' }],
        },
        { group: 'Regulatory · audited' },
        {
            method: 'GET', path: '/fhir/ResearchStudy/{id}/$export-ctri', title: 'CTRI export',
            desc: 'Transaction Bundle for CTRI: study, phase, ethics approval and per-site enrollment.',
            fields: [{ name: 'id', value: 'trial-001' }],
            caller: true,
        },
        {
            method: 'POST', path: '/fhir/AdverseEvent/$report-cdsco', title: 'CDSCO 24h check',
            desc: 'Recomputes the reporting delay. ae-901 is on time, ae-902 is LATE_DISPATCH and gets escalated.',
            fields: [],
            caller: true,
            body: cdscoBody('ae-902'),
        },
    ];

    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
    let current;

    // Escape first, then colour keys, strings, numbers and literals.
    const highlight = (json) => esc(json).replace(
        /(&#34;(?:\\.|[^&]|&(?!#34;))*?&#34;)(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d+)?/g,
        (match, str, colon, literal) => {
            if (str) return colon ? `<span class="k">${str}</span>${colon}` : `<span class="s">${str}</span>`;
            return `<span class="${literal ? 'b' : 'n'}">${match}</span>`;
        },
    );

    const renderList = () => {
        $('endpoints').innerHTML = endpoints.map((ep, i) => ep.group
            ? `<li><span class="group">${esc(ep.group)}</span></li>`
            : `<li><button type="button" data-i="${i}">
                   <span class="method ${ep.method.toLowerCase()}">${ep.method}</span> ${esc(ep.title)}
                   <span class="ep-path">${esc(ep.path)}</span>
               </button></li>`).join('');
    };

    const select = (i) => {
        current = endpoints[i];
        document.querySelectorAll('#endpoints button').forEach((b) => b.setAttribute('aria-current', b.dataset.i == i));

        $('method').textContent = current.method;
        $('method').className = `method ${current.method.toLowerCase()}`;
        $('path').textContent = current.path;
        $('desc').textContent = current.desc;

        const fields = [...current.fields];
        if (current.caller) fields.push({ name: 'X-Caller-Id', value: 'reviewer', header: true });
        $('fields').innerHTML = fields.map((f) => `
            <label class="field"><span>${esc(f.name)}${f.header ? ' (header)' : ''}</span>
                <input id="f-${esc(f.name)}" value="${esc(f.value)}" autocomplete="off"></label>`).join('');

        $('body-field').hidden = !current.body;
        $('body').value = current.body ?? '';
        $('response').hidden = true;
    };

    const send = async (event) => {
        event.preventDefault();
        const value = (name) => $(`f-${name}`).value.trim();
        const url = current.path.replace(/\{(\w+)\}/g, (_, name) => encodeURIComponent(value(name)));
        const headers = { Accept: 'application/fhir+json' };
        if (current.caller) headers['X-Caller-Id'] = value('X-Caller-Id');
        if (current.body) headers['Content-Type'] = 'application/fhir+json';

        $('send').disabled = true;
        const started = performance.now();
        try {
            const res = await fetch(url, { method: current.method, headers, body: current.body ? $('body').value : undefined });
            const text = await res.text();
            let pretty = text;
            try { pretty = JSON.stringify(JSON.parse(text), null, 2); } catch { /* not JSON, show as is */ }

            $('status').textContent = `${res.status} ${res.statusText}`;
            $('status').className = `status ${res.ok ? 'ok' : 'err'}`;
            $('elapsed').textContent = `${Math.round(performance.now() - started)} ms`;
            $('url').textContent = `${current.method} ${url}`;
            $('headers').innerHTML = ['content-type', 'x-payload-sha256', 'x-audit-entry']
                .filter((h) => res.headers.has(h))
                .map((h) => `<dt>${h}</dt><dd>${esc(res.headers.get(h))}</dd>`).join('');
            $('json').innerHTML = highlight(pretty);
        } catch (error) {
            $('status').textContent = 'Network error';
            $('status').className = 'status err';
            $('json').textContent = String(error);
        } finally {
            $('send').disabled = false;
            $('response').hidden = false;
        }
    };

    renderList();
    $('endpoints').addEventListener('click', (e) => {
        const button = e.target.closest('button[data-i]');
        if (button) select(Number(button.dataset.i));
    });
    $('request').addEventListener('submit', send);
    select(1);
}
