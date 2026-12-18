export const BASE_URL = import.meta.env.DEV
  ? '/api'
  : window.location.origin + (window.location.pathname.includes('/admin')
      ? window.location.pathname.split('/admin')[0] + '/admin/api'
      : '/admin/api');

export async function apiFetch(path, options = {}) {
  const token = localStorage.getItem('ennkha_token');

  let res;
  try {
    res = await fetch(`${BASE_URL}${path}`, {
      headers: {
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      ...options,
    });
  } catch (networkError) {
    throw new Error('Cannot connect to server. Make sure XAMPP is running.');
  }

const raw = await res.text();
const cleanRaw = raw.replace(/^\uFEFF+/, '').trim();
const data = cleanRaw ? JSON.parse(cleanRaw) : {};

// 401 with an existing token = session expired → redirect to login
// 401 without a token = wrong credentials during login → throw normally
  if (res.status === 401 && token) {
    localStorage.removeItem('ennkha_token');
    localStorage.removeItem('ennkha_user');
    window.location.href = window.location.pathname.includes('/admin')
      ? window.location.pathname.split('/admin')[0] + '/admin/login'
      : '/login';
    throw new Error('Session expired. Please log in again.');
  }

  if (!res.ok) {
    throw new Error(data.error || `Request failed (${res.status})`);
  }

  return data;
}

async function fetchDoc(path) {
  const token = localStorage.getItem('ennkha_token');
  const res = await fetch(`${BASE_URL}${path}`, {
    headers: token ? { Authorization: `Bearer ${token}` } : {},
  });
  if (!res.ok) {
    const data = await res.json().catch(() => ({}));
    throw new Error(data.error || `Failed (${res.status})`);
  }
  return res;
}

/** Open document in a new tab */
export async function openPdf(path) {
  const res  = await fetchDoc(path);
  const blob = await res.blob();
  const url  = URL.createObjectURL(blob);
  window.open(url, '_blank');
}

/** Open in a new window and trigger the browser print dialog */
export async function printPdf(path) {
  const win  = window.open('', '_blank');
  if (!win) { alert('Allow pop-ups to use Print.'); return; }

  win.document.write('<!doctype html><title>Preparing print...</title><body style="font-family:system-ui,sans-serif;padding:24px">Preparing document...</body>');
  win.document.close();

  try {
    const res = await fetchDoc(path);
    const type = res.headers.get('content-type') || '';

    if (type.includes('application/pdf')) {
      const blob = await res.blob();
      const url = URL.createObjectURL(blob);
      win.location.href = url;
      win.focus();
      setTimeout(() => {
        try { win.print(); } catch (_) {}
        setTimeout(() => URL.revokeObjectURL(url), 30000);
      }, 1000);
      return;
    }

    const html = await res.text();
    win.document.open();
    win.document.write(html);
    win.document.close();
    win.focus();
    win.addEventListener('load', () => { win.print(); }, { once: true });
    setTimeout(() => { try { win.print(); } catch (_) {} }, 800);
  } catch (error) {
    win.close();
    throw error;
  }
}

/**
 * Downloads any authenticated endpoint as a file, taking the filename from the
 * server's Content-Disposition header when it supplies one.
 */
export async function downloadFile(path, fallbackName) {
  const res  = await fetchDoc(path);
  const blob = await res.blob();

  let filename = fallbackName;
  const disposition = res.headers.get('content-disposition') || '';
  const match = /filename="?([^";]+)"?/i.exec(disposition);
  if (match) filename = match[1];

  const url = URL.createObjectURL(blob);
  const a   = document.createElement('a');
  a.href     = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}

/** Download as a file */
export async function downloadPdf(path, filename) {
  const res  = await fetchDoc(path);
  const blob = await res.blob();
  const url  = URL.createObjectURL(blob);
  const a    = document.createElement('a');
  a.href     = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}

export const api = {
  get:    (path)       => apiFetch(path),
  post:   (path, body) => apiFetch(path, { method: 'POST',   body: JSON.stringify(body) }),
  put:    (path, body) => apiFetch(path, { method: 'PUT',    body: JSON.stringify(body) }),
  delete: (path)       => apiFetch(path, { method: 'DELETE' }),

  upload: (path, formData) => {
    const token = localStorage.getItem('ennkha_token');
    return fetch(`${BASE_URL}${path}`, {
      method: 'POST',
      headers: token ? { Authorization: `Bearer ${token}` } : {},
      body: formData,
    }).then(r => r.json());
  },
};
