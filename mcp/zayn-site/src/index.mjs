#!/usr/bin/env node
import { McpServer } from '@modelcontextprotocol/sdk/server/mcp.js';
import { StdioServerTransport } from '@modelcontextprotocol/sdk/server/stdio.js';
import { ZaynApiClient } from './client.mjs';
import { registerTools } from './tools.mjs';

export function createServer(client = new ZaynApiClient()) {
  const server = new McpServer({
    name: 'zayn-site',
    version: '1.0.0',
  });

  registerTools(server, client);
  return server;
}

async function main() {
  const client = new ZaynApiClient();
  const server = createServer(client);
  const transport = new StdioServerTransport();
  await server.connect(transport);
  console.error(`[zayn-site-mcp] Connecté (API: ${client.baseUrl})`);
}

main().catch((error) => {
  console.error('[zayn-site-mcp] Erreur fatale:', error);
  process.exit(1);
});
