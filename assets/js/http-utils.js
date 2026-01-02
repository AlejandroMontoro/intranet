// http-utils.js - Utilidades HTTP compartidas
(function(){
  'use strict';

  function ensureBaseUrl() {
    var raw = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
    if (typeof window !== 'undefined') {
      window.BASE_URL = raw.endsWith('/') ? raw : (raw + '/');
    }
    return window.BASE_URL;
  }

  function resolveUrl(url) {
    ensureBaseUrl();
    if (!url) return '';
    var s = String(url);
    if (/^https?:\/\//i.test(s)) return s;
    var clean = s.replace(/^\/+/, '').replace(/^(\.\.\/+)+/, '').replace(/^\.\//, '');
    try {
      return new URL(clean, window.BASE_URL).toString();
    } catch (_) {
      return window.BASE_URL + clean;
    }
  }

  function buildOptions(opts) {
    var options = Object.assign({ method: 'GET' }, opts || {});
    options.headers = Object.assign({ 'X-Requested-With': 'XMLHttpRequest' }, options.headers || {});

    var body = options.body;
    if (body && !(body instanceof FormData)) {
      if (body instanceof URLSearchParams) {
        options.headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
      } else if (typeof body === 'object') {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
      }
    }
    return options;
  }

  async function standardFetch(url, opts) {
    var target = resolveUrl(url);
    var options = buildOptions(opts);

    var res;
    try {
      res = await fetch(target, options);
    } catch (e) {
      throw new Error('Error de red o conexión');
    }

    var contentType = res.headers && res.headers.get ? res.headers.get('content-type') : '';
    var isJson = contentType && contentType.indexOf('application/json') !== -1;

    if (!res.ok) {
      var errorText = 'Error ' + res.status;
      try {
        var errPayload = isJson ? await res.json() : await res.text();
        if (isJson && errPayload && errPayload.message) {
          errorText = errPayload.message;
        } else if (typeof errPayload === 'string' && errPayload.trim().length > 0) {
          errorText = errPayload.trim();
        }
      } catch(_) {}
      throw new Error(errorText);
    }

    try {
      return isJson ? await res.json() : await res.text();
    } catch (e) {
      // Si se esperaba JSON pero no parsea, devolver texto crudo
      try {
        var raw = await res.text();
        return raw;
      } catch(_) {
        throw new Error('Respuesta inválida del servidor');
      }
    }
  }


  // Exponer globalmente
  if (typeof window !== 'undefined') {
    window.standardFetch = standardFetch;
    window.resolveUrl = resolveUrl;
  }
})();
