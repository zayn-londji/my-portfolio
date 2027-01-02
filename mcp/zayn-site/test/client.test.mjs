import assert from 'node:assert/strict';
import http from 'node:http';
import { mkdtemp, rm, writeFile } from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import test from 'node:test';
import { Client } from '@modelcontextprotocol/sdk/client/index.js';
import { InMemoryTransport } from '@modelcontextprotocol/sdk/inMemory.js';
import { McpServer } from '@modelcontextprotocol/sdk/server/mcp.js';
import { ZaynApiClient, ZaynApiError } from '../src/client.mjs';
import { registerTools } from '../src/tools.mjs';

test('ZaynApiClient builds query strings, sends Bearer token, and formats Laravel errors', async () => {
  const requests = [];
  const server = http.createServer(async (req, res) => {
    const chunks = [];
    for await (const chunk of req) {
      chunks.push(chunk);
    }
    const body = Buffer.concat(chunks).toString('utf8');
    requests.push({
      method: req.method,
      url: req.url,
      auth: req.headers.authorization,
      accept: req.headers.accept,
      contentType: req.headers['content-type'],
      body,
    });

    if (req.url?.startsWith('/api/v1/posts?')) {
      res.writeHead(200, { 'Content-Type': 'application/json' });
      res.end(JSON.stringify({ data: [{ slug: 'hello-world' }] }));
      return;
    }

    if (req.url === '/api/v1/media' && req.method === 'POST') {
      res.writeHead(201, { 'Content-Type': 'application/json' });
      res.end(JSON.stringify({ storage_path: 'media/test.webp', relative_url: '/storage/media/test.webp' }));
      return;
    }

    res.writeHead(422, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ message: 'Validation failed', errors: { title: ['Le titre est requis.'] } }));
  });

  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  const { port } = server.address();
  const baseUrl = `http://127.0.0.1:${port}`;
  const tmpDir = await mkdtemp(path.join(os.tmpdir(), 'zayn-mcp-'));

  try {
    const client = new ZaynApiClient({ baseUrl, token: 'secret-token' });

    const list = await client.request('GET', '/api/v1/posts', {
      query: { status: 'draft', per_page: 10, empty: '' },
    });
    assert.deepEqual(list, { data: [{ slug: 'hello-world' }] });
    assert.equal(requests[0].url, '/api/v1/posts?status=draft&per_page=10');
    assert.equal(requests[0].auth, 'Bearer secret-token');
    assert.equal(requests[0].accept, 'application/json');

    const filePath = path.join(tmpDir, 'sample.png');
    await writeFile(filePath, Buffer.from([0x89, 0x50, 0x4e, 0x47]));
    const uploaded = await client.uploadMedia(filePath, {
      directory: 'blog/covers',
      optimizeWebp: true,
    });
    assert.equal(uploaded.storage_path, 'media/test.webp');
    assert.match(requests[1].contentType ?? '', /^multipart\/form-data;/);
    assert.match(requests[1].body, /blog\/covers/);
    assert.match(requests[1].body, /sample\.png/);

    await assert.rejects(
      () => client.request('POST', '/api/v1/case-studies', { body: {} }),
      (err) => {
        assert.ok(err instanceof ZaynApiError);
        assert.equal(err.status, 422);
        assert.match(err.message, /Validation failed/);
        assert.match(err.message, /title: Le titre est requis\./);
        return true;
      },
    );
  } finally {
    await rm(tmpDir, { recursive: true, force: true });
    await new Promise((resolve) => server.close(resolve));
  }
});

test('MCP server registers all 32 content & proposal tools with valid schemas', async () => {
  const fakeClient = new ZaynApiClient({
    baseUrl: 'http://127.0.0.1:1',
    token: 'fake-token',
    fetchImpl: async () => new Response(JSON.stringify({ ok: true }), { status: 200 }),
  });

  const server = new McpServer({ name: 'zayn-site-test', version: '1.0.0' });
  registerTools(server, fakeClient);

  const client = new Client({ name: 'test-client', version: '1.0.0' });
  const [clientTransport, serverTransport] = InMemoryTransport.createLinkedPair();

  await Promise.all([
    server.connect(serverTransport),
    client.connect(clientTransport),
  ]);

  try {
    const { tools } = await client.listTools();
    const names = tools.map((t) => t.name).sort();
    const expected = [
      'create_case_study',
      'create_course',
      'create_course_lesson',
      'create_post',
      'create_proposal',
      'delete_case_study',
      'delete_course',
      'delete_course_lesson',
      'delete_media',
      'delete_post',
      'delete_proposal',
      'duplicate_proposal',
      'get_case_study',
      'get_course',
      'get_post',
      'get_proposal',
      'list_case_studies',
      'list_course_lessons',
      'list_courses',
      'list_media',
      'list_posts',
      'list_proposal_bricks',
      'list_proposal_proofs',
      'list_proposal_templates',
      'list_proposals',
      'reorder_course_lessons',
      'update_case_study',
      'update_course',
      'update_course_lesson',
      'update_post',
      'update_proposal',
      'upload_media',
    ];

    assert.deepEqual(names, expected);

    const callRes = await client.callTool({
      name: 'list_posts',
      arguments: { status: 'draft' },
    });
    assert.equal(callRes.isError, undefined);
    assert.match(callRes.content[0].text, /"ok": true/);
  } finally {
    await Promise.all([client.close(), server.close()]);
  }
});
