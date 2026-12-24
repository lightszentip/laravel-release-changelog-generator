# Design

## Context

`bin/changelog-mcp` is a single script without an MCP library. It answers `initialize` with revision `2024-11-05` and only offers tools. Claude Code lists skills only from servers that support `server/discover` and revision `2026-07-28`. This revision has no handshake: every request contains the protocol version and the client capabilities in `_meta`.

Checked in the source code of Laravel Boost 2.x and Laravel Roster 1.x: Boost finds skills in `resources/boost/skills/` of all direct dependencies, including `require-dev`. Packages that are only installed as a dependency of another package are ignored.

Sources: [Serve skills from your MCP server](https://claude.com/docs/connectors/building/skills.md), [Skills extension](https://modelcontextprotocol.io/extensions/skills), [Versioning](https://modelcontextprotocol.io/specification/2026-07-28/basic/versioning), [Laravel Boost](https://laravel.com/docs/13.x/boost.md)

## Goals / Non-Goals

**Goals:**
- One `SKILL.md` for all ways of delivery
- Existing MCP clients do not notice the change
- The skill can be released before the MCP part is finished

**Non-Goals:**
- Guidelines for Boost (`resources/boost/guidelines/`); they are always loaded and would use context in every session
- Other new features of revision `2026-07-28`, for example subscriptions
- The optional method `resources/directory/read`
- An HTTP transport
- Skills defined by the project itself

## Decisions

### 1. The skill is stored in the directory for Boost

`resources/boost/skills/changelog-management/SKILL.md` is the only copy. The MCP server reads it relative to its own script, so it works in `vendor/` and in the Docker image. A second copy for MCP would become outdated.

The file is plain Markdown, not Blade, because the MCP server cannot render Blade.

### 2. Boost first, then MCP

The skill for Boost needs no code and helps users of several AI tools. The MCP part needs the new protocol revision and reaches projects without Boost and users of the Docker image. The task groups follow this order, and the first one can be released alone.

### 3. Both protocol eras in one process

The specification allows servers to support both. The era is decided for each request: if `_meta` contains `io.modelcontextprotocol/protocolVersion` or the method is `server/discover`, the rules of `2026-07-28` apply, otherwise the current behaviour stays. The tools themselves are shared; only the surrounding result differs (`resultType`, `serverInfo`, cache fields).

Supporting only the new revision was rejected, because it would exclude older clients. An SDK was rejected as well: no support for the skills extension was found in the PHP SDK or in `laravel/mcp`, and the server must work without a Laravel bootstrap.

### 4. Simple front matter without a YAML parser

The list of skills must contain the same front matter as the file. `symfony/yaml` is going to be removed with version 2.0, so the server only reads single-line `key: value` pairs with text values. A test compares the result with `symfony/yaml`, so an unsupported front matter is found before a release.

### 5. Digest and size are calculated from the delivered bytes

Clients compare both with the content and reject the skill if they differ. They are calculated when the request is answered instead of being stored, so they cannot become outdated.

### 6. The skill asks before a release

Adding an entry is easy to undo, a release changes the version and deletes entry files. The skill therefore tells the agent to show the unreleased entries and the suggested type, and to continue only after the user has confirmed. This is an instruction, not a technical restriction.

## Risks / Trade-offs

- [Users of Boost and MCP get the skill twice] → Both contain the same text; the README recommends one way
- [The extension is still in the beta stage of the MCP project, although its proposal is final] → The code is limited to one class and a few methods; tools do not depend on it
- [Not all environments load MCP skills, for example `claude -p` and the Agent SDK] → All functions stay available as tools
- [The documentation of Claude Code does not state explicitly that skills from servers in `.mcp.json` are loaded] → Checked manually in task 3.5 before the README promises it
- [Agents follow the skill only partly] → Rules that must hold, such as allowed types and existing versions, are already checked by the package

## Migration Plan

Nothing to do for existing projects. To use the skill, run `php artisan boost:update` or restart the MCP server after the update. Docker users build the image again.

Rollback: install the previous version. No data is changed.
