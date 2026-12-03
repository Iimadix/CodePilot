let pyodideInstance = null;

const PYTHON_HARNESS = `
import json, io, sys, time, traceback

def __cp_run_tests__(user_code, fn_name, tests_json):
    tests = json.loads(tests_json)
    ns = {}
    try:
        exec(compile(user_code, "<solution>", "exec"), ns)
    except Exception:
        return json.dumps({"compile_error": traceback.format_exc()})

    if fn_name not in ns or not callable(ns[fn_name]):
        return json.dumps({"compile_error": f"Функция '{fn_name}' не найдена. Не переименовывайте её!"})

    fn = ns[fn_name]
    results = []
    for t in tests:
        buf = io.StringIO()
        old_stdout = sys.stdout
        sys.stdout = buf
        t0 = time.perf_counter()
        try:
            args = json.loads(json.dumps(t["args"]))
            actual = fn(*args)
            dt = int(round((time.perf_counter() - t0) * 1000))
            sys.stdout = old_stdout
            results.append({
                "id": t["id"],
                "actual": actual,
                "stdout": buf.getvalue(),
                "error": None,
                "ms": dt
            })
        except Exception:
            dt = int(round((time.perf_counter() - t0) * 1000))
            sys.stdout = old_stdout
            results.append({
                "id": t["id"],
                "actual": None,
                "stdout": buf.getvalue(),
                "error": traceback.format_exc(limit=3),
                "ms": dt
            })
    return json.dumps({"results": results}, default=str)
`;

self.onmessage = async function (e) {
    const msg = e.data;

    if (msg.type === 'init') {
        try {
            const mod = await import(msg.baseUrl + 'pyodide.mjs');
            pyodideInstance = await mod.loadPyodide({ indexURL: msg.baseUrl });
            await pyodideInstance.runPythonAsync(PYTHON_HARNESS);
            self.postMessage({ type: 'ready' });
        } catch (err) {
            self.postMessage({ type: 'init_error', error: String(err) });
        }
        return;
    }

    if (msg.type === 'run') {
        try {
            if (!pyodideInstance) {
                self.postMessage({ type: 'run_error', error: 'Python еще загружается' });
                return;
            }
            const runner = pyodideInstance.globals.get('__cp_run_tests__');
            const rawJson = runner(msg.code, msg.fnName, JSON.stringify(msg.tests));
            runner.destroy();
            self.postMessage({ type: 'result', payload: JSON.parse(rawJson) });
        } catch (err) {
            self.postMessage({ type: 'run_error', error: String(err) });
        }
    }
};