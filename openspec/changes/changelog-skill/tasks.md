# Tasks

Write the tests for each task first, derived from the scenarios in the specs. Group 1 can be released without the other groups.

## 1. Skill and Laravel Boost (`changelog-skill`)

- [ ] 1.1 Write `resources/boost/skills/changelog-management/SKILL.md`; verify with a test for the front matter and a test that all named commands, options, MCP tools and version types exist
- [ ] 1.2 Check the content of the package archive; verify that `git archive` contains the skill
- [ ] 1.3 Install the package as a path repository in `require-dev` of a new Laravel application with Laravel Boost and run `boost:install`; verify that the skill is offered and installed unchanged
- [ ] 1.4 Describe the installation with Boost and copying the file to `.claude/skills/` in `README.md`, and the location of the skill in `AGENTS.md`; verify that the documented commands work in the application from 1.3
- [ ] 1.5 Let an agent with the skill add an entry, finish a refactoring and prepare a release in the application from 1.3; verify that it follows the instructions and improve the text if not

## 2. Protocol Revision 2026-07-28 (`mcp-protocol`)

- [ ] 2.1 Record the current responses to `initialize`, `ping`, `tools/list` and `tools/call` in a test; verify that it passes before any change to the server
- [ ] 2.2 Decide the revision for each request and check the version and capabilities in `_meta`; verify with process tests for unknown versions, missing capabilities and mixed requests
- [ ] 2.3 Implement `server/discover` and add `resultType`, `serverInfo` and the cache fields to the results of the new revision; verify with process tests, and that the test from 2.1 still passes

## 3. Skills in the MCP Server (`mcp-skills`)

- [ ] 3.1 Create a framework-free class in `src/Util/` that reads the skill files, front matter, digests and sizes; verify with unit tests, including the comparison with `symfony/yaml` and missing or invalid files
- [ ] 3.2 Implement `skills/list`, `skills/get`, `resources/list` and `resources/read` and declare the extension; verify with process tests for digests, unknown URIs and paths outside the skill
- [ ] 3.3 Add the skill to `Dockerfile` and `.dockerignore`; verify that the container answers `skills/list` with the skill
- [ ] 3.4 Check the server with the MCP Inspector or another independent client; verify that tools and skills are listed without protocol errors
- [ ] 3.5 Check the server from `.mcp.json` in Claude Code 2.1.353 or later; verify that `/mcp` shows protocol 2026-07-28 and that the skill can be loaded
- [ ] 3.6 Describe the skill, its requirements and environments without support in the MCP section of `README.md`, and recommend either Boost or MCP; verify that the text matches the result of 3.5

## 4. Integration Checks

- [ ] 4.1 Prepare the release notes; verify that they name both ways and that existing MCP clients need no change
- [ ] 4.2 Run `composer test`, `composer analyse`, Psalm and the code style check; verify that all pass
