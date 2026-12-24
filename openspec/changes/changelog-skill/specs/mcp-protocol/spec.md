# Spec Delta

## Purpose
Defines which revisions of the Model Context Protocol the MCP server supports and how it treats clients of different revisions.

## ADDED Requirements

### Requirement: Existing clients keep working
Requests without a protocol version in `_meta` SHALL be answered as before, including `initialize` with revision `2024-11-05`, `ping`, `tools/list` and `tools/call`.

#### Scenario: Client with a handshake
- **WHEN** a client sends `initialize`, `tools/list` and `tools/call` without `_meta`
- **THEN** the responses have the same content as in the previous version of the package

### Requirement: Discovery
The server SHALL answer `server/discover` with `supportedVersions` containing `2026-07-28`, its capabilities including `tools`, its name and version, and the fields `resultType`, `ttlMs` and `cacheScope`.

#### Scenario: Client probes the server
- **WHEN** a client sends `server/discover` with revision `2026-07-28` and its capabilities in `_meta`
- **THEN** the result contains `2026-07-28` in `supportedVersions`

### Requirement: Tools in revision 2026-07-28
The existing tools SHALL be available without a handshake if a request contains the revision `2026-07-28` and the client capabilities in `_meta`. Every result SHALL contain `resultType` with the value `complete`, and `tools/list` additionally `ttlMs` and `cacheScope`.

#### Scenario: Tool call without a handshake
- **WHEN** a client sends `tools/call` for `add_entry` with revision `2026-07-28` as its first request
- **THEN** the entry is added and the result contains `resultType`

#### Scenario: Both kinds of requests
- **WHEN** the same process receives a request with and a request without a protocol version in `_meta`
- **THEN** each one is answered by the rules of its revision

### Requirement: Unsupported and malformed requests
The server SHALL answer a request with an unsupported protocol version with the error code `-32022` and list the supported and the requested version. It SHALL answer with `-32602` if the client capabilities are missing, or if `server/discover` has no protocol version. Neither MUST change a file.

#### Scenario: Unknown version
- **WHEN** a client sends `tools/call` for `add_entry` with the protocol version `1900-01-01`
- **THEN** the error has the code `-32022`, `data.supported` contains `2026-07-28` and no entry is added

#### Scenario: Missing capabilities
- **WHEN** a client sends a request with revision `2026-07-28` but without client capabilities
- **THEN** the error has the code `-32602`
