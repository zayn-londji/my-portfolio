import { readFile } from 'node:fs/promises';
import path from 'node:path';

const MIME_BY_EXT = {
  '.webp': 'image/webp',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.gif': 'image/gif',
  '.avif': 'image/avif',
  '.svg': 'image/svg+xml',
  '.mp4': 'video/mp4',
  '.webm': 'video/webm',
  '.mov': 'video/quicktime',
  '.mp3': 'audio/mpeg',
  '.m4a': 'audio/mp4',
  '.ogg': 'audio/ogg',
  '.wav': 'audio/wav',
  '.pdf': 'application/pdf',
};

export class ZaynApiError extends Error {
  constructor(message, { status = 0, payload = null } = {}) {
    super(message);
    this.name = 'ZaynApiError';
    this.status = status;
    this.payload = payload;
  }
}

export class ZaynApiClient {
  constructor({
    baseUrl = process.env.ZAYN_API_URL || 'http://zaynlondji.test',
    token = process.env.ZAYN_API_TOKEN || '',
    timeoutMs = Number(process.env.ZAYN_API_TIMEOUT_MS || 30000),
    fetchImpl = globalThis.fetch,
  } = {}) {
    this.baseUrl = String(baseUrl).replace(/\/+$/, '');
    this.token = String(token).trim();
    this.timeoutMs = Number.isFinite(timeoutMs) && timeoutMs > 0 ? timeoutMs : 30000;
    this.fetchImpl = fetchImpl;
  }

  buildUrl(endpoint, query = undefined) {
    const cleanEndpoint = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
    const url = new URL(`${this.baseUrl}${cleanEndpoint}`);
    if (query && typeof query === 'object') {
      for (const [key, value] of Object.entries(query)) {
        if (value === undefined || value === null || value === '') {
          continue;
        }
        url.searchParams.set(key, String(value));
      }
    }
    return url;
  }

  assertToken() {
    if (!this.token) {
      throw new ZaynApiError(
        'Variable ZAYN_API_TOKEN manquante. Générez un token via `php artisan zayn:api-token` et renseignez-le dans mcp_config.json.',
      );
    }
  }

  formatErrorMessage(status, payload, rawText) {
    const parts = [`API HTTP ${status}`];
    if (payload && typeof payload === 'object') {
      if (typeof payload.message === 'string' && payload.message.trim() !== '') {
        parts.push(payload.message.trim());
      }
      if (payload.errors && typeof payload.errors === 'object') {
        const details = Object.entries(payload.errors)
          .map(([field, messages]) => {
            const list = Array.isArray(messages) ? messages.join(', ') : String(messages);
            return `${field}: ${list}`;
          })
          .join(' | ');
        if (details) {
          parts.push(`Détails: ${details}`);
        }
      }
    } else if (rawText && rawText.trim() !== '') {
      parts.push(rawText.trim().slice(0, 300));
    }
    return parts.join(' — ');
  }

  async parseResponse(response) {
    const rawText = await response.text();
    let payload = null;
    if (rawText) {
      try {
        payload = JSON.parse(rawText);
      } catch {
        payload = null;
      }
    }

    if (!response.ok) {
      throw new ZaynApiError(
        this.formatErrorMessage(response.status, payload, rawText),
        { status: response.status, payload },
      );
    }

    return payload ?? { raw: rawText };
  }

  async request(method, endpoint, { query, body } = {}) {
    this.assertToken();

    const url = this.buildUrl(endpoint, query);
    const headers = {
      Accept: 'application/json',
      Authorization: `Bearer ${this.token}`,
    };

    const init = {
      method: method.toUpperCase(),
      headers,
      signal: AbortSignal.timeout(this.timeoutMs),
    };

    if (body !== undefined) {
      headers['Content-Type'] = 'application/json';
      init.body = JSON.stringify(body);
    }

    const response = await this.fetchImpl(url, init);
    return this.parseResponse(response);
  }

  async uploadMedia(filePath, { directory, optimizeWebp = true } = {}) {
    this.assertToken();

    const absolutePath = path.resolve(filePath);
    const filename = path.basename(absolutePath);
    const ext = path.extname(filename).toLowerCase();
    const mimeType = MIME_BY_EXT[ext] || 'application/octet-stream';
    const fileBuffer = await readFile(absolutePath);

    const form = new FormData();
    form.append('file', new Blob([fileBuffer], { type: mimeType }), filename);
    if (directory) {
      form.append('directory', String(directory));
    }
    form.append('optimize_webp', optimizeWebp ? '1' : '0');

    const url = this.buildUrl('/api/v1/media');
    const response = await this.fetchImpl(url, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        Authorization: `Bearer ${this.token}`,
      },
      body: form,
      signal: AbortSignal.timeout(this.timeoutMs),
    });

    return this.parseResponse(response);
  }
}
