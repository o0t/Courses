/**
 * Raqeeb code lab: runs the student's JavaScript and the teacher's tests away from the page.
 *
 * The code runs inside a sandboxed iframe (no access to the site, its cookies or the page),
 * and inside a Web Worker there so an endless loop can be stopped after a time limit.
 */
(function () {
    const TIME_LIMIT_MS = 3000;

    const RUNNER_HTML = `<!DOCTYPE html><script>
const WORKER = ${JSON.stringify(workerSource())};
window.addEventListener('message', function (event) {
    const job = event.data || {};
    let worker;
    try {
        worker = new Worker(URL.createObjectURL(new Blob([WORKER], { type: 'text/javascript' })));
    } catch (error) {
        parent.postMessage({ id: job.id, logs: [], results: [], error: 'Code runner is not available in this browser.' }, '*');
        return;
    }
    const timer = setTimeout(function () {
        worker.terminate();
        parent.postMessage({ id: job.id, logs: [], results: [], error: 'timeout' }, '*');
    }, ${TIME_LIMIT_MS});
    worker.onmessage = function (message) {
        clearTimeout(timer);
        worker.terminate();
        parent.postMessage(Object.assign({ id: job.id }, message.data), '*');
    };
    worker.postMessage({ code: job.code, tests: job.tests });
});
<\/script>`;

    function workerSource() {
        return `self.onmessage = function (event) {
    const logs = [];
    const format = function (value) {
        if (typeof value === 'string') { return value; }
        try { return JSON.stringify(value); } catch (error) { return String(value); }
    };
    const capture = function () { logs.push(Array.prototype.map.call(arguments, format).join(' ')); if (logs.length > 200) { logs.length = 200; } };
    const fakeConsole = { log: capture, info: capture, warn: capture, error: capture };
    const tests = event.data.tests || [];
    const checks = tests.map(function (test) {
        return '(function () { try { return { ok: !!(' + test.code + ') }; } catch (error) { return { ok: false, error: String(error && error.message || error) }; } })()';
    });
    try {
        const results = new Function('console', event.data.code + '\\n;return [' + checks.join(',') + '];')(fakeConsole);
        self.postMessage({ logs: logs, results: results, error: null });
    } catch (error) {
        self.postMessage({ logs: logs, results: [], error: String(error && error.message || error) });
    }
};`;
    }

    function createRunner() {
        const frame = document.createElement('iframe');
        frame.setAttribute('sandbox', 'allow-scripts');
        frame.setAttribute('aria-hidden', 'true');
        frame.style.display = 'none';
        frame.srcdoc = RUNNER_HTML;
        document.body.appendChild(frame);
        return frame;
    }

    function setupLab(root) {
        const editor = root.querySelector('[data-lab-editor]');
        const runButton = root.querySelector('[data-lab-run]');
        const resetButton = root.querySelector('[data-lab-reset]');
        const output = root.querySelector('[data-lab-output]');
        const testList = root.querySelector('[data-lab-tests]');
        const status = root.querySelector('[data-lab-status]');
        const tests = JSON.parse(root.dataset.tests || '[]');
        const text = JSON.parse(root.dataset.labels || '{}');
        const storageKey = 'code-lab:' + root.dataset.lesson;
        const starter = editor.value;

        let frame = createRunner();
        let frameReady = new Promise(function (resolve) { frame.addEventListener('load', resolve, { once: true }); });
        let jobId = 0;
        let solvedReported = root.dataset.completed === '1';

        const saved = window.localStorage.getItem(storageKey);
        if (saved !== null) { editor.value = saved; }

        editor.addEventListener('input', function () { window.localStorage.setItem(storageKey, editor.value); });
        editor.addEventListener('keydown', function (event) {
            if (event.key === 'Tab') {
                event.preventDefault();
                const start = editor.selectionStart;
                editor.setRangeText('    ', start, editor.selectionEnd, 'end');
            } else if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                run();
            }
        });

        resetButton.addEventListener('click', function () {
            if (window.confirm(text.resetConfirm)) {
                editor.value = starter;
                window.localStorage.removeItem(storageKey);
            }
        });

        runButton.addEventListener('click', run);

        function renderTests(results) {
            testList.querySelectorAll('[data-test-index]').forEach(function (row) {
                const result = results ? results[Number(row.dataset.testIndex)] : null;
                const icon = row.querySelector('i');
                const detail = row.querySelector('[data-test-error]');
                icon.className = 'bx fs-2 ' + (!result ? 'bx-circle text-secondary' : result.ok ? 'bxs-check-circle text-green' : 'bxs-x-circle text-red');
                detail.textContent = result && result.error ? result.error : '';
            });
        }

        function run() {
            const id = ++jobId;
            runButton.disabled = true;
            status.className = 'text-secondary';
            status.textContent = text.running;
            output.textContent = '';
            renderTests(null);

            frameReady.then(function () {
                const timer = setTimeout(function () { finish({ id: id, logs: [], results: [], error: 'timeout' }); restart(); }, 3 * 1000 + 1500);

                function onMessage(event) {
                    if (event.source !== frame.contentWindow || !event.data || event.data.id !== id) { return; }
                    clearTimeout(timer);
                    window.removeEventListener('message', onMessage);
                    finish(event.data);
                }

                window.addEventListener('message', onMessage);
                frame.contentWindow.postMessage({ id: id, code: editor.value, tests: tests }, '*');
            });
        }

        function restart() {
            frame.remove();
            frame = createRunner();
            frameReady = new Promise(function (resolve) { frame.addEventListener('load', resolve, { once: true }); });
        }

        function finish(data) {
            runButton.disabled = false;
            const logs = (data.logs || []).join('\n');

            if (data.error) {
                output.textContent = (logs ? logs + '\n' : '') + (data.error === 'timeout' ? text.timeout : '⚠ ' + data.error);
                status.className = 'text-red';
                status.textContent = data.error === 'timeout' ? text.timeout : text.error;
                renderTests(tests.map(function () { return { ok: false }; }));
                return;
            }

            output.textContent = logs || text.noOutput;
            renderTests(data.results);

            const passed = data.results.filter(function (result) { return result.ok; }).length;
            const allPassed = passed === tests.length && tests.length > 0;
            status.className = allPassed ? 'text-green fw-bold' : 'text-orange';
            status.textContent = text.summary.replace(':passed', passed).replace(':total', tests.length);

            if (allPassed && !solvedReported) {
                solvedReported = true;
                fetch(root.dataset.solveUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                }).then(function (response) { return response.ok ? response.json() : Promise.reject(response); })
                  .then(function (body) {
                      status.textContent = body.message;
                      const badge = root.querySelector('[data-lab-solved]');
                      if (badge) { badge.classList.remove('d-none'); }
                  })
                  .catch(function () { solvedReported = false; });
            }
        }
    }

    document.querySelectorAll('[data-code-lab]').forEach(setupLab);
})();
