import { McpServer } from '@modelcontextprotocol/server';
import * as z from 'zod';
import { TOOLS } from './tools.js';
import { FETCH_TOOL, SEARCH_TOOL, runFetch, runSearch } from './chatgpt.js';

// Every tool is a read of public data: no writes, same answer for the same call.
const READ_ONLY = { readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: true };

function pick(args, keys) {
    const out = {};
    for (const key of keys) {
        if (args[key] !== undefined) {
            out[key] = args[key];
        }
    }
    return out;
}

export function createServer({ api, version = '0.0.0' }) {
    const server = new McpServer({ name: 'unifisika', version });

    for (const tool of TOOLS) {
        server.registerTool(
            tool.name,
            {
                title: tool.title,
                description: tool.description,
                inputSchema: z.object(tool.input),
                annotations: READ_ONLY,
            },
            async (args) => {
                let response;
                try {
                    response = await api.get(tool.path(args), pick(args, tool.query));
                } catch (error) {
                    return {
                        content: [{ type: 'text', text: `UNIFISIKA API unreachable at ${api.root}: ${error.message}` }],
                        isError: true,
                    };
                }
                // The API body goes out byte-for-byte; an API error (404/422/429/5xx
                // envelope) becomes a tool error carrying that same envelope.
                const result = { content: [{ type: 'text', text: response.body }] };
                if (!response.ok) {
                    result.isError = true;
                }

                return result;
            },
        );
    }

    // ChatGPT deep research / company knowledge: search + fetch (src/chatgpt.js).
    for (const [tool, run] of [[SEARCH_TOOL, runSearch], [FETCH_TOOL, runFetch]]) {
        server.registerTool(
            tool.name,
            {
                title: tool.title,
                description: tool.description,
                inputSchema: z.object(tool.input),
                outputSchema: z.object(tool.output),
                annotations: READ_ONLY,
            },
            (args) => run(api, args),
        );
    }

    return server;
}
