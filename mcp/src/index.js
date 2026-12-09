#!/usr/bin/env node
// Entry point: MCP server over stdio, run on the user's machine (docs/08 "Server MCP").
// stdout carries the MCP protocol, so diagnostics go to stderr only.

import { readFileSync } from 'node:fs';
import { StdioServerTransport } from '@modelcontextprotocol/server/stdio';
import { createApiClient } from './api.js';
import { createServer } from './server.js';

const { version } = JSON.parse(readFileSync(new URL('../package.json', import.meta.url), 'utf8'));

let api;
try {
    api = createApiClient({ baseUrl: process.env.UNIFISIKA_API_URL });
} catch (error) {
    process.stderr.write(`unifisika-mcp: ${error.message}\n`);
    process.exit(1);
}

const server = createServer({ api, version });
await server.connect(new StdioServerTransport());
