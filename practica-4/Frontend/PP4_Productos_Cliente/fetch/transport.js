// Cliente Fetch: JavaScript nativo. HTTP 4xx/5xx no rechazan por si mismos la promesa.
window.request = async function(method, path, body, token) {
    const headers = {};
    if (token) headers.Authorization = 'Bearer ' + token;
    if (body !== undefined) headers['Content-Type'] = 'application/json';
    const response = await fetch(CONFIG.api + path, {
        method, headers, credentials: 'omit',
        body: body === undefined ? undefined : JSON.stringify(body),
        signal: AbortSignal.timeout(10000)
    });
    const data = response.status === 204 ? null : await response.json();
    return {status:response.status, data};
};
