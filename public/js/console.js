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
            fields: [{ name: 'id', value: 'trial-001', examples: ['trial-001', 'trial-002', 'trial-999'] }],
        },
        {
            method: 'GET', path: '/fhir/ResearchSubject?study={study}', title: 'Subjects of a study',
            desc: 'Searchset Bundle of ResearchSubject. Only the screening code identifies a subject.',
            fields: [{ name: 'study', value: 'trial-001', examples: ['trial-001', 'trial-002', 'trial-999'] }],
        },
        {
            method: 'GET', path: '/fhir/AdverseEvent/{id}', title: 'Read an adverse event',
            desc: 'Linked to its study by reference and to the subject by screening code.',
            fields: [{ name: 'id', value: 'ae-902', examples: ['ae-901', 'ae-902', 'ae-999'] }],
        },
        { group: 'Regulatory · audited' },
        {
            method: 'GET', path: '/fhir/ResearchStudy/{id}/$export-ctri', title: 'CTRI export',
            desc: 'Transaction Bundle for CTRI: study, phase, ethics approval and per-site enrollment.',
            fields: [{ name: 'id', value: 'trial-001', examples: ['trial-001', 'trial-002'] }],
            caller: true,
        },
        {
            method: 'POST', path: '/fhir/AdverseEvent/$report-cdsco', title: 'CDSCO 24h check',
            desc: 'Recomputes the reporting delay. ae-901 is on time, ae-902 is LATE_DISPATCH and gets escalated.',
            fields: [],
            caller: true,
            body: cdscoBody('ae-902'),
            bodyExamples: ['ae-901', 'ae-902', 'ae-999'],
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

    const hours = (h) => `${Number(h).toFixed(2).replace(/\.?0+$/, '')} h`;

    // One plain sentence about what came back, shown above the raw JSON.
    const summarize = (res, data) => {
        const issue = data?.issue?.[0]?.diagnostics;
        if (res.status === 404) return ['err', `Not found. The server answered with a FHIR OperationOutcome: "${issue}"`];
        if (res.status === 401) return ['err', 'Refused: regulatory calls must say who is asking in the X-Caller-Id header.'];
        if (!res.ok) return ['err', `Request rejected (${res.status}): ${issue ?? res.statusText}`];

        switch (data.resourceType) {
            case 'ResearchStudy':
                return ['ok', `Study found: "${data.title}". Status ${data.status}, ${data.phase?.coding?.[0]?.display}.`];
            case 'AdverseEvent':
                return ['ok', `${data.event?.text}. Seriousness: ${data.seriousness?.coding?.[0]?.display}. Subject ${data.subject?.identifier?.value}.`];
            case 'Bundle': {
                if (data.type === 'searchset') {
                    const codes = data.entry.map((e) => e.resource.id).join(', ');
                    return ['ok', data.total ? `${data.total} subject(s) found, identified only by screening code: ${codes}.` : 'No subjects for this study (an empty search result, not an error).'];
                }
                const count = (type) => data.entry.filter((e) => e.resource.resourceType === type).length;
                return ['ok', `CTRI bundle ready: 1 study, ${count('Location')} site(s) and ${count('Group')} enrollment count(s), all as PUT entries.`];
            }
            case 'Parameters': {
                const p = Object.fromEntries(data.parameter.map((x) => [x.name, x.valueCode ?? x.valueDecimal ?? x.valueInteger ?? x.valueBoolean ?? x.valueString]));
                if (p.compliance_status === 'LATE_DISPATCH') {
                    return ['late', `Late: reported ${hours(p.latency_hours)} after the event, ${hours(p.latency_hours - p.statutory_window_hours)} over the ${p.statutory_window_hours} h limit. Escalation alert written.`];
                }
                if (p.compliance_status === 'COMPLIANT_WITHIN_24H') {
                    return ['ok', `On time: reported ${hours(p.latency_hours)} after the event, within the ${p.statutory_window_hours} h limit.`];
                }
                return [p.escalated ? 'late' : 'ok', `${p.compliance_status}: ${p.assessment}`];
            }
        }
        return ['ok', 'Response received.'];
    };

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
        const chips = (values, target) => values
            ? `<span class="chips">${values.map((v) => `<button type="button" class="chip" data-target="${target}" data-value="${esc(v)}">${esc(v)}</button>`).join('')}</span>`
            : '';
        $('fields').innerHTML = fields.map((f) => `
            <div class="field"><label for="f-${esc(f.name)}">${esc(f.name)}${f.header ? ' (header)' : ''}</label>
                <input id="f-${esc(f.name)}" value="${esc(f.value)}" autocomplete="off">
                ${chips(f.examples, `f-${f.name}`)}</div>`).join('');

        $('body-field').hidden = !current.body;
        $('body').value = current.body ?? '';
        $('body-examples').innerHTML = chips(current.bodyExamples, 'body');
        $('response').hidden = true;
        $('placeholder').hidden = false;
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
            let data = null;
            try { data = JSON.parse(text); } catch { /* not JSON, show as is */ }
            const pretty = data ? JSON.stringify(data, null, 2) : text;

            const [tone, sentence] = data ? summarize(res, data) : ['err', 'The server did not return JSON.'];
            const audit = res.headers.get('x-audit-entry');
            $('summary').innerHTML = esc(sentence) + (audit ? ` Saved to the audit log as <a href="#audit">entry #${esc(audit)}</a>.` : '');
            $('summary').className = `summary ${tone}`;

            $('status').textContent = `${res.status} ${res.statusText}`;
            $('status').className = `status ${res.ok ? 'ok' : 'err'}`;
            $('elapsed').textContent = `${Math.round(performance.now() - started)} ms`;
            $('url').textContent = `${current.method} ${url}`;
            $('headers').innerHTML = ['x-payload-sha256', 'x-audit-entry']
                .filter((h) => res.headers.has(h))
                .map((h) => `<dt>${h}</dt><dd>${esc(res.headers.get(h))}</dd>`).join('');
            $('json').innerHTML = highlight(pretty);
        } catch (error) {
            $('summary').textContent = 'Could not reach the server. Is php artisan serve running?';
            $('summary').className = 'summary err';
            $('status').textContent = 'Network error';
            $('status').className = 'status err';
            $('json').textContent = String(error);
        } finally {
            $('send').disabled = false;
            $('response').hidden = false;
            $('placeholder').hidden = true;
            // On a phone the response is below the form, so bring it into view.
            if (matchMedia('(max-width: 1150px)').matches) $('response').scrollIntoView({ behavior: 'smooth' });
        }
    };

    renderList();
    $('endpoints').addEventListener('click', (e) => {
        const button = e.target.closest('button[data-i]');
        if (button) select(Number(button.dataset.i));
    });
    $('request').addEventListener('submit', send);

    // Example chips fill the input (or the request body) with a ready-made value.
    $('request').addEventListener('click', (e) => {
        const chip = e.target.closest('.chip');
        if (!chip) return;
        $(chip.dataset.target).value = chip.dataset.target === 'body' ? cdscoBody(chip.dataset.value) : chip.dataset.value;
    });
    select(1);

    // Audit tab: latest entries and a fresh chain check, loaded each time it opens.
    const loadAudit = async () => {
        const data = await (await fetch('/docs/audit-log', { headers: { Accept: 'application/json' } })).json();
        const short = (hash) => `<code title="${esc(hash)}">${esc(hash.slice(0, 12))}…</code>`;

        $('chain').className = `summary ${data.broken_at ? 'err' : 'ok'}`;
        $('chain').textContent = data.broken_at
            ? `Chain broken at entry #${data.broken_at}. That row or one before it was changed.`
            : data.total
                ? `Chain intact: all ${data.total} entries re-hashed and verified just now.`
                : 'No entries yet. Send a CTRI export or CDSCO check from Try the API, then come back.';

        $('audit-rows').innerHTML = data.entries.map((e) => `
            <tr><td>${e.id}</td><td>${esc(e.recorded_at.replace('T', ' ').slice(0, 19))}</td><td>${esc(e.caller)}</td>
                <td>${esc(e.action)}</td><td><span class="status ${e.response_status < 400 ? 'ok' : 'err'}">${e.response_status}</span></td>
                <td>${short(e.payload_sha256)}</td><td>${short(e.entry_hash)}</td></tr>`).join('');
    };

    // Three views instead of one long page. The overview opens by default.
    const views = ['overview', 'console', 'audit'];
    const show = () => {
        const view = views.find((v) => location.hash === `#${v}`) ?? 'overview';
        if (view === 'audit') loadAudit();
        document.querySelectorAll('.view').forEach((v) => { v.hidden = v.id !== `view-${view}`; });
        document.querySelectorAll('.tab').forEach((t) => t.setAttribute('aria-current', t.hash === `#${view}`));
        window.scrollTo(0, 0);
    };
    window.addEventListener('hashchange', show);
    show();
}
