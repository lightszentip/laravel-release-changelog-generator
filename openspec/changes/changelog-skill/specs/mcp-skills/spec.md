# Spec Delta

## Purpose
Defines how the MCP server provides the skill of the package to clients that support skills over MCP.

## ADDED Requirements

### Requirement: The server declares the skills extension
The capabilities in `server/discover` SHALL contain `resources` and the extension `io.modelcontextprotocol/skills`. The response to `initialize` MUST NOT contain them.

#### Scenario: Capabilities
- **WHEN** a client sends `server/discover`
- **THEN** the capabilities contain `tools`, `resources` and `extensions` with `io.modelcontextprotocol/skills`

### Requirement: Skills can be listed
`skills/list` SHALL return the skill `changelog-management` with its `uri`, its complete front matter and all files with `uri`, `digest` and `size`. `skills/get` SHALL return the same entry for its URI. Digest and size MUST match the bytes that `resources/read` delivers.

#### Scenario: Digest matches the content
- **WHEN** a client sends `skills/list` and reads every listed file with `resources/read`
- **THEN** the SHA-256 hash and the number of bytes of each file match the entry

#### Scenario: Single skill
- **WHEN** a client sends `skills/get` with the URI from the list
- **THEN** the result contains the same entry as the list

### Requirement: Skill files can be read
`resources/read` SHALL return the content of a listed skill file. The content MUST be identical to the file in the package. `resources/list` SHALL be answered with an empty list.

#### Scenario: Read the skill
- **WHEN** a client sends `resources/read` with `skill://changelog-management/SKILL.md`
- **THEN** the result contains the unchanged text and the MIME type `text/markdown`

### Requirement: Only listed files are delivered
`resources/read` and `skills/get` SHALL answer every URI that is not part of the list with the error code `-32602`. The server MUST NOT derive a file path from the URI.

#### Scenario: Path outside the skill
- **WHEN** a client sends `resources/read` with `skill://changelog-management/../../../composer.json`
- **THEN** the error has the code `-32602` and contains no file content

### Requirement: Tools work without the skill
If the skill files are missing or invalid, `skills/list` SHALL return an empty list and the server SHALL write the reason to stderr. All tools MUST keep working.

#### Scenario: Missing file
- **WHEN** the skill file does not exist and a client calls `skills/list` and `get_version`
- **THEN** the list is empty and `get_version` returns the version

### Requirement: The Docker image provides the skill
The Docker image SHALL provide the same skill as the package.

#### Scenario: Skill in the container
- **WHEN** a client sends `skills/list` to the server in the Docker image
- **THEN** the result contains `changelog-management`
