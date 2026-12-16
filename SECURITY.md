# Security Policy

## Supported versions

| Version | Supported |
|---|---|
| 0.1.x | yes |

## Reporting a vulnerability

Please **do not** open a public issue for security problems. Report them privately through **GitHub Security Advisories**: on the repository page, open the "Security" tab and choose "Report a vulnerability".

Include the library version, the PHP version and a minimal **synthetic** input that reproduces the problem.

We aim to acknowledge reports within 5 business days.

## Scope

Of special interest:

- an input that makes encoding or rendering use time or memory beyond the documented bounds;
- content injected into SVG or PNG output through colours or other options;
- encoded data revealed by an exception message;
- a symbol that decodes to something other than the input.

Out of scope, by design: what the encoded content means. The library does not visit, execute or check URLs, payment strings or any other content, and a scanned code must be treated as untrusted input.
