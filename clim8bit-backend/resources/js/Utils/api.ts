/** Fired when the server no longer recognises the session, so the UI can show the signed-out state. */
export const SESSION_EXPIRED_EVENT = 'clim8bit:session-expired';

function csrfToken(): string {
  // Laravel refreshes this cookie on every response, so it stays valid after logging out and back in.
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
  return match ? decodeURIComponent(match[1]) : '';
}

function send(url: string, method: string, body?: unknown): Promise<Response> {
  return fetch(url, {
    method,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-XSRF-TOKEN': csrfToken(),
    },
    credentials: 'same-origin',
    body: body === undefined ? undefined : JSON.stringify(body),
  });
}

/** Calls the Laravel backend and returns the parsed JSON, or throws an Error with a readable message. */
export async function api<T = any>(method: string, url: string, body?: unknown): Promise<T> {
  let response = await send(url, method, body);

  // 419: the page was open longer than the session. Loading the home page issues a new token.
  if (response.status === 419) {
    await fetch('/', { credentials: 'same-origin' });
    response = await send(url, method, body);
  }

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    if (response.status === 401) {
      window.dispatchEvent(new Event(SESSION_EXPIRED_EVENT));
      throw new Error('Your session has expired. Please log in again.');
    }
    if (response.status === 429) {
      throw new Error('Too many attempts. Please wait a minute and try again.');
    }
    throw new Error(data.message || data.error || 'Something went wrong. Please try again.');
  }

  return data;
}
