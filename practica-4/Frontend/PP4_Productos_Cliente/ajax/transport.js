// Cliente AJAX: jQuery transforma la respuesta JSON y gestiona callbacks.
window.request = function(method, path, body, token) {
    const headers = token ? { Authorization: 'Bearer ' + token } : {};
    return new Promise((resolve, reject) => {
        $.ajax({
            url: CONFIG.api + path, method, headers, dataType: 'json',
            contentType: body === undefined ? false : 'application/json',
            data: body === undefined ? undefined : JSON.stringify(body),
            processData: false, timeout: 10000,
            success(data, textStatus, xhr) { resolve({status:xhr.status, data:data ?? null}); },
            error(xhr) { if (xhr.status) resolve({status:xhr.status, data:xhr.responseJSON ?? null});
                else reject(new Error('Sin respuesta accesible: revise red, puerto y CORS (Origin: null en modo archivo local).')); }
        });
    });
};
