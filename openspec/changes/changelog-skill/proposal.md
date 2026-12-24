# Proposal

## Why

AI agents see the commands and MCP tools of the package, but not how to use them well: when an entry is useful, which type fits, or that a release needs a check first. A skill can provide this knowledge. Laravel Boost installs skills directly from Composer packages, and since December 2026 Claude Code loads skills from MCP servers without a beta flag.

## What Changes

- New skill `changelog-management` with instructions for adding entries and creating releases, for Artisan and for the MCP server
- Laravel Boost offers the skill in `boost:install` and `boost:update`, because it is stored in `resources/boost/skills/`
- The MCP server supports protocol revision `2026-07-28` in addition to the current handshake
- The MCP server provides the same skill through the extension `io.modelcontextprotocol/skills`
- The Docker image contains the skill
- The README describes the three ways to use the skill: Laravel Boost, MCP, or copying the file

No breaking change. Clients that use the `initialize` handshake get the same responses as before.

## Capabilities

### New Capabilities

- `changelog-skill`: content and location of the skill, and installation with Laravel Boost
- `mcp-protocol`: protocol revisions supported by the MCP server
- `mcp-skills`: delivery of the skill through the MCP server

### Modified Capabilities

None. The behaviour of the existing MCP tools does not change.

## Impact

- `resources/boost/skills/changelog-management/SKILL.md`: new
- `bin/changelog-mcp`: second protocol revision and new methods
- `src/Util/`: new framework-free class that reads the skill files
- `Dockerfile`, `.dockerignore`: the skill must be part of the image
- `README.md`, `AGENTS.md`
- No new dependency; Laravel Boost is optional
- Independent of the change `json-version-file`; both change `bin/changelog-mcp`, so they should be implemented one after the other
- Part of a minor release
