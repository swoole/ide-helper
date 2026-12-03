# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repository is

This package provides IDE helper ("stub") files for [Swoole](https://github.com/swoole/swoole-src), the PHP
coroutine/async C extension. It contains no executable logic of its own — method bodies are empty, apart from a few
that hold explanatory pseudocode (see the `@pseudocode-included` convention below). The sole purpose of each file is
to give IDEs (PhpStorm, VS Code, etc.) accurate autocompletion, type hints, and inline documentation for
classes/functions/constants that are actually implemented in C by the Swoole extension (and, for one subtree, in the
companion `swoole/library` PHP package).

## Branches and release lines

Each Swoole minor line is documented on its own branch, and this project's releases mirror Swoole's version numbers
(release `X.Y.Z` of this package documents Swoole `vX.Y.Z`):

- `master` — the newest Swoole minor line, currently **6.3.x** (Swoole 6.3).
- `6.2.x` — the Swoole 6.2 line.
- `6.1.x` — the Swoole 6.1 line.

Older lines (`5.1.x`, `5.0.x`, `4.8.x`, …) have branches of their own too. A release `X.Y.Z` is always prepared,
committed, and tagged on the branch that owns `X.Y` — `X.Y.x` if that branch exists, otherwise `master` — never on
another branch, even when two branches happen to hold the same stubs (right after a branch is cut, for instance).
When `master` moves on to a new minor line, cut the old line off as an `X.Y.x` branch from `master` first, then
prepare the new minor on `master`. A few files say which branch they're on, so a newly cut branch needs its own
wording, and `master` keeps its own (see `6.2.x` for the maintenance-branch wording):

- README's version-examples paragraph about branches: `master` tracks the latest minor line and points at
  `dev-master`, while an `X.Y.x` branch says its releases come from that maintenance branch and points at
  `X.Y.x-dev`. The "Contributing" link to `CLAUDE.md` names the branch's own `blob/<branch>/CLAUDE.md`.
- This file's "README maintenance" rule for version examples, worded for that branch.

Once `master` holds the new minor's stubs, don't merge an `X.Y.x` branch into `master`, or the other way round: the
two lines carry different version constants, version notes, and README values. Port a change on its own instead,
and re-check it against the other line's own Swoole release before committing it there. That applies to stub fixes
too: when a release update documents a fix that swoole-src also shipped on another maintained line (as it often
does, e.g. 6.1.14 and 6.2.7 carried the same fixes), the same docblock change usually belongs on that line's branch,
anchored to that line's own release.

Changes that aren't tied to one Swoole version (this file, `.claude/` agents and skills, CI workflows, coding-style
config) are made on `master` and then ported to the maintained branches. When porting, keep each branch's own
values — its minimum supported PHP version, its Swoole version, and the README parts derived from them — rather
than copying `master`'s.

There are two distinct kinds of source under `src/`, and they are maintained very differently:

- `src/swoole/` — pure stubs for the Swoole C extension. Every class/method/function here mirrors a symbol exported
  by the extension. Method/function bodies are empty (`{ }`), except for the few that carry `@pseudocode-included`
  explanatory code; all information lives in PHPDoc blocks.
- `src/swoole_library/` — a verbatim copy of the PHP userland source from https://github.com/swoole/library (the
  `swoole/library` package that ships inside the Swoole extension via `swoole.enable_library`). This is real,
  runnable PHP code, not stubs. It gets updated by copying files over from that upstream repo, not by hand-editing
  individual signatures.

Layout inside `src/swoole/`:
- `constants.php` — all `SWOOLE_*` constant definitions.
- `functions.php` — global `swoole_*()` procedural functions.
- `shortnames.php` — `class_alias()` calls for short names (e.g. `Co\Channel` → `Swoole\Coroutine\Channel`), active
  only when the `swoole.use_shortname` ini directive is on.
- `Swoole/**` — one file per class, in a directory structure mirroring the `Swoole\...` namespace (e.g.
  `Swoole/Coroutine/Http/Client.php` defines `Swoole\Coroutine\Http\Client`).

## Commands

There is no local PHP toolchain expected to be installed (`composer.json` declares no dependencies). CI and local
checks both run through the `jakzal/phpqa` Docker image.

**Minimum supported PHP version on this branch: 8.1.** It mirrors the minimum PHP version Swoole itself enforces at
build time — the `#if PHP_VERSION_ID < 80100` / `#error "require PHP version 8.1 or later"` check in
`ext-src/php_swoole_private.h` at the swoole-src tag this branch supports (`package.xml`'s `<min>` should agree).
The same file also caps the version (`#elif PHP_VERSION_ID >= 80500` / `#error "require PHP version 8.4 or
earlier"`): Swoole 6.1 doesn't build on PHP 8.5, so the PHP matrix in `.github/workflows/syntax_checks.yml` stops at
8.4 and must not include 8.5. Everything below that depends on the minimum must match it: the oldest entry of that
PHP matrix in
`.github/workflows/syntax_checks.yml`, the image of the syntax-check command below, the "Inline declarations"
convention, and the README parts listed under "README maintenance". Each branch keeps its own value (this `6.1.x`
maintenance branch stays on PHP 8.1 because Swoole 6.1 does, while `6.2.x` requires PHP 8.2 because Swoole 6.2 does),
so never copy this value across branches.

That cap is mirrored the same way as the minimum: the newest entry of that PHP matrix, and the "through X.Y" end of
the PHP range in README's `php-requirements` block, follow it (`package.xml`'s `<max>` should agree). A patch release
can raise the cap without touching the minimum, so check it on every release.

Check coding style (dry run, matches CI):
```bash
docker run -q --rm -v "$(pwd):/project" -w /project -i jakzal/phpqa:php8.5-alpine php-cs-fixer fix --dry-run
```

Auto-fix coding style:
```bash
docker run -q --rm -v "$(pwd):/project" -w /project -i jakzal/phpqa:php8.5-alpine php-cs-fixer fix
```

Check PHP syntax (CI runs this for 8.1, 8.2, 8.3, and 8.4 — see `.github/workflows/syntax_checks.yml`):
```bash
docker run -q --rm -v "$(pwd):/project" -w /project -i jakzal/phpqa:php8.1-alpine phplint src
```

Locally, run the syntax check against `php8.1-alpine` (the minimum supported version) specifically. PHP's parser is
backward-permissive: a construct only PHP 8.2+ understands (e.g., a standalone `false` return type) parses fine under
8.4 but fails under 8.1, so 8.1 is the only version whose parser actually enforces the "inline declarations must be
valid PHP 8.1 syntax" convention below. Swap the version segment of the image tag to check any other supported
version.

There is no test suite — correctness here means "the stub's signature/docblock matches upstream Swoole," not
behavior, since no method body ever executes.

`php-cs-fixer` rules are defined in `.php-cs-fixer.dist.php` and explicitly exclude `swoole_library/` (that
directory keeps upstream's own formatting since it's copied verbatim).

## Stub-writing conventions

This is the main recurring task in this repository. When bringing the stubs up to date with a Swoole release,
compare against the actual C source/headers in https://github.com/swoole/swoole-src for that release, and examine
the actual implementation and changes of that PHP class/method/function in the release (and
https://github.com/swoole/library for anything under `src/swoole_library/`). **Never ever** use or trust the
`.stub.php` files shipped in a Swoole release — they are not a reliable source for this work. Then apply these
conventions consistently — they are what every existing file already follows and what reviewers expect:

- **Above all, write for a PHP developer, not a C developer.** Comments/stubs are meant to be easy to understand,
  unless the technical detail being documented genuinely can't be explained accurately in plain, simple words —
  don't reach for jargon or low-level precision the reader didn't ask for.
- **Stay at the PHP level whenever possible.** When accuracy requires mentioning a system call or another piece of
  the underlying implementation (e.g., `msgget(2)`, `ftok(3)`, `mmap()`, a row/hashtable struct layout), phrase it in
  plain language a PHP developer can follow without prior C/POSIX knowledge, and add a `@see` link to a man page or
  other reference so a reader who wants the full technical depth can dig further on their own — the docblock itself
  should not require that background to be understood.
- **Completeness and typing is the baseline, not a special case.** A symbol existing in the stub isn't enough —
  every public property must carry a native PHP type declaration that accurately reflects what swoole-src actually
  stores there (nullable/union types where applicable; never leave a bare, untyped `public $x;` just because the
  underlying C property is loosely typed or populated dynamically), and every property, class constant, method, and
  function needs at least a one-line docblock description, even when nothing else about it warrants a special tag —
  this description requirement applies regardless of visibility (`public`, `protected`, or `private`); only the
  native-type requirement above is scoped to public properties. A docblock made up of only `@tag` lines (`@param`,
  `@return`, `@see`, `@alias`, `@readonly`, `@since`, etc.) and/or a bare `{@inheritDoc}` does **not** satisfy this
  requirement — `{@inheritDoc}` tells a reader nothing without also opening the parent, so there must be an actual
  descriptive sentence of the symbol's own, even when `{@inheritDoc}` or other tags are present too. Likewise, every
  method/function parameter needs a matching `@param` tag (type + description) and every non-`void` return needs an
  `@return` tag (type + description) — a native type declaration on the signature is not a substitute for the
  PHPDoc tag, since the tag is what carries the description. When reviewing a file, treat an undocumented,
  annotations-only, or untyped-but-present member exactly like a missing one: it still needs to be fixed, not
  skipped because "it's already there."
- **Inline declarations must be valid PHP 8.1 syntax** (this branch's minimum supported PHP version; see
  "Commands" above). Anything only PHP 8.2+ understands must never be used inline — e.g., a standalone
  `true`/`false`/`null` type or a DNF (disjunctive normal form) type like `(A&B)|C` (both PHP 8.2), a typed class
  constant (`const string FOO = ...`, PHP 8.3), or a property hook or asymmetric visibility
  (`public private(set) int $x`, PHP 8.4) — since it would break on the oldest supported version. When swoole-src's
  real, fully-accurate type needs such a construct, fall back to the closest PHP-8.1-compatible native declaration
  instead (e.g., `bool` in place of a standalone `false`), or omit the native declaration entirely if nothing
  8.1-compatible fits (e.g., `Swoole\Process\Pool::start()`, whose accurate return type would be `?false`, declares
  no native return type), and document the precise type via a `@param`/`@return`/`@var` tag instead — PHPDoc's type
  syntax isn't constrained by what a given PHP version can parse inline. The same goes for attributes: mirror one
  only when swoole-src declares it at this branch's tag and PHP 8.1 understands it; e.g., `#[\SensitiveParameter]`
  (PHP 8.2) is not declared by Swoole 6.1 and must not be added, and PHP 8.4's `#[\Deprecated]` is covered by the
  `@deprecated` rule below.
- **New class/method/function/constant**: add an `@since X.Y.Z` tag (see existing usage in `functions.php` and
  `constants.php` for the exact placement — as a PHPDoc tag for methods/functions/classes, or as a trailing
  `// @since X.Y.Z` line comment for `define()` constants). Write the version bare, with no `v` prefix
  (`@since 6.2.0`, not `@since v6.2.0`) — that's what the overwhelming majority of the codebase and every
  `@deprecated` tag already use; a handful of older entries still carry the `v` form, so correct those to the bare
  form whenever you happen to touch the surrounding file.
- **Deprecated but still-present class/method/function/constant**: when swoole-src still exports a symbol but flags
  it as deprecated (e.g., it triggers an `E_DEPRECATED` notice at runtime, or upstream's own docs/changelog call it
  deprecated), add a `@deprecated X.Y.Z <what to use instead>` tag — same placement rule as `@since` (a PHPDoc tag
  for classes/methods/functions, or a trailing `// @deprecated X.Y.Z ...` line comment for `define()` constants) —
  plus a `@see` tag pointing at the replacement, so a reader lands on the alternative regardless of which symbol they
  open first (see `Swoole\Event::rshutdown()` for an existing example). Use the PHPDoc tag, not PHP 8.4's native
  `#[\Deprecated]` attribute: like the PHP 8.2+ constructs above, that attribute isn't understood by this branch's
  minimum supported PHP version (8.1), while the PHPDoc tag is version-independent and already understood
  by every IDE/tool this project targets. This is distinct from the "Removed" rule below: only mark something
  `@deprecated` while swoole-src still exports it — once swoole-src actually removes the symbol, delete the stub
  outright instead of leaving a deprecated stub behind.
- **Changed method/function arguments**: don't just silently update the signature — add a comment documenting what
  the signature looked like before and what it looks like now, so readers can see the history at a glance.
- **Non-serializable classes**: add `@not-serializable Objects of this class cannot be serialized.` in the class-level
  docblock (see `Swoole\Table` for an example).
- **Readonly properties**: add a `@readonly` tag in the property's docblock (see `Swoole\Process::$pid` or
  `Swoole\Coroutine\Socket::$fd` for examples).
- **Methods/functions explainable via pseudocode**: include a PHP implementation in the body annotated with
  `@pseudocode-included This is a built-in method in Swoole. The PHP code included inside this method is for
  explanation purpose only.` (see `Swoole\Runtime::enableCoroutine()`).
- **Sample/usage code in a docblock**: use a Markdown fenced code block (` ```php ... ``` `) inline in the
  description, not the `@example` tag. `@example` is meant to point at a separate example *file* (phpDocumentor's
  documented meaning for the tag), which this repo doesn't have; a fenced block, by contrast, is the convention that
  actually renders with syntax highlighting in PhpStorm/VS Code hover tooltips and in phpDocumentor output, since
  both parse the description as Markdown. Lead into it with a short clause ending in "e.g.,", and place it as part
  of the flowing description (before any tags), not off to the side after `@return`/`@since`/etc. (see
  `Swoole\Http\Cookie` or `Swoole\Http\Request::$cookie` for examples).
- **Removed class/method/function/constant**: delete it outright — do not deprecate or leave stale stubs behind.
- **Symbols gated behind a build option**: document the requirement plainly in the header/docblock, e.g. for
  `\Swoole\Thread\Atomic`: "This class is available only when PHP is compiled with Zend Thread Safety (ZTS) enabled
  and Swoole is installed with the `--enable-swoole-thread` configuration option." Follow the same phrasing pattern
  for other `--enable-*`/`--with-*` gated features (see the `SWOOLE_HOOK_PDO_*` constants in `constants.php` for
  more examples of build-flag-gated symbols).
- **Aliases**: when a method/function/class is an alias of another one (or has one), add both an `@alias` tag and a
  `@see` tag to the docblocks of *both* sides of the pair, so a reader lands on the same information regardless of
  which one they open first. The `@alias` wording differs depending on which side is being documented (e.g., "This
  method has an alias of ..." vs. "Alias of method ..."; see `Swoole\Table::del()`/`Swoole\Table::delete()` for a
  method pair, and `swoole_mime_type_get()`/`swoole_get_mime_type()` in `functions.php` for a function pair). For a
  class that is aliased via `class_alias()` in `shortnames.php`, add `@alias`/`@see` only on the real class, worded
  as conditional on the `swoole.use_shortname` ini directive (see `Swoole\Coroutine\Channel` for an example, since it
  has two shortname aliases).
- Cross-reference other related symbols with `@see` tags too (interface methods being implemented, related
  classes/constants, etc.) — this is used heavily throughout the codebase and helps IDE users navigate.
- **Inherited methods explicitly re-listed in a child class**: if a method is inherited from a parent class but the
  child class explicitly lists it too, add a `{@inheritDoc}` line in its docblock.
- **Group same-type PHPDoc tags together within a comment block**, rather than interleaving different tag types line
  by line. For example, change:
  ```text
  /**
   * @see classA
   * @alias Alias of function functionA.
   * @see classB
   * @alias Alias of function functionB.
   */
  ```
  to:
  ```text
  /**
   * @see classA
   * @see classB
   * @alias Alias of function functionA.
   * @alias Alias of function functionB.
   */
  ```
- **`@see` tags pointing at a line of code in a tagged swoole-src release** (e.g.
  `@see https://github.com/swoole/swoole-src/blob/v6.0.2/ext-src/swoole_server.cc#L53`, as used in
  `Swoole\Server::on()`): when bringing stubs up to date with a new release, re-verify every such link against that
  release's tag and update both the version segment of the URL and the line number — the referenced code routinely
  moves to a different line even when it hasn't changed conceptually, so don't just bump the tag without checking
  the line still points at the right place.
- **Prose that ties a claim about current behavior to a Swoole version** (e.g. "Since Swoole X.Y.Z, this class is
  registered but not thrown anywhere by Swoole" in `Swoole\Client\Exception`, or the "is never updated by" notes on
  `Swoole\Coroutine\Http2\Client`'s properties): anchor the claim to the **first** release where it holds, as
  "Since Swoole X.Y.Z, ...". Never write "As of Swoole X.Y.Z" naming the release the stubs were last checked
  against: every later patch release makes such a note look outdated even when it's still true, and re-anchoring it
  on every release is pure churn. To find X.Y.Z, trace the claim through swoole-src's history, e.g. with
  `git log -S`/`git blame` on the code it depends on, then `git tag --contains <commit>` for the earliest stable
  `vX.Y.Z` tag. If the claim has held for as long as the symbol has existed, X.Y.Z is the release that introduced the
  symbol. If you can't trace it with confidence, don't guess: leave the note as it is and report it. Whenever you
  touch a file that still has an "As of Swoole X.Y.Z" note, convert it this way. On a release, a "Since" note needs
  no version bump, but it does need re-checking: grep `src/swoole/` for "Since Swoole" (and any remaining "As of
  Swoole") and confirm each claim still holds in the new release. If one no longer holds, rewrite it as history
  instead (e.g. "From Swoole 6.1.0 to 6.1.13, ..." or "Before Swoole 6.1.14, ..."). Prose that already records
  history (e.g. "Since Swoole 6.1.2, false is also returned while the connection is still in the process of being
  closed", as used in `Swoole\Server::exists()`) stays pinned to the version where the behavior actually changed.
  A version named in such a note is read as covering every later release, so on each branch it must be true for that
  branch's own line. swoole-src fixes each minor line separately, so the same fix lands as different commits in
  different releases, and `git tag --contains` only follows one of them. The first release of a new minor line on
  `master` (`X.Y.0`) inherits every note from the previous line: re-check each against `vX.Y.0` by reading its code,
  not by following commits. A "Since Swoole 6.2.7" claim stays only if `v6.3.0` behaves that way too. If the new line
  got the change later, anchor the note to the release on the new line that has it ("Since Swoole 6.3.1"). If the new
  line doesn't have it at all, drop the note or rewrite it for what the new line actually does. All of this is about
  prose in docblocks; the `@since X.Y.Z` tag on a new symbol is covered above, and README's per-entry versions are
  covered in "README maintenance".
- After editing, run the coding style and syntax check commands above before committing.

## README maintenance

`README.md` is mostly hand-written prose, but a few parts of it are derived from swoole-src or from the version this
branch supports, so they go stale on a release unless re-checked. The largest are wrapped in HTML comment markers
(`<!-- BEGIN: version-examples -->` … `<!-- END: version-examples -->`,
`<!-- BEGIN: php-requirements -->` … `<!-- END: php-requirements -->`, and `<!-- BEGIN: ini-directives -->` …
`<!-- END: ini-directives -->`) to show where automated updates belong:

- **Version examples** (inside the `version-examples` markers, e.g. "version `X.Y.Z` of this package documents
  Swoole `vX.Y.Z`", `composer require --dev swoole/ide-helper:~X.Y.Z`, "currently `X.Y.Z`"; plus the `vX.Y.Z` tag
  example in the "Contributing" section): must name the version the current branch supports (`SWOOLE_VERSION` in
  `src/swoole/constants.php`). This is the `6.1.x` maintenance branch, so that's always this branch's own 6.1 line,
  never master's.
- **PHP configuration settings** (inside the `ini-directives` markers): must match the `PHP_INI_BEGIN()` …
  `PHP_INI_END()` block in `ext-src/php_swoole.cc` at that release's tag — every directive listed (none extra, none
  missing), with its real type, default, and where it can be set (`PHP_INI_ALL` = anywhere; `PHP_INI_SYSTEM` = `php.ini`
  only), and its own version in the table's "Since" column. Describe each directive in plain language for a PHP
  developer, like a stub docblock; don't state a default you can't trace to source. On a release, diff that block
  between the previous and new tags as well as comparing the whole list, so a changed default or mode isn't missed. See
  "Per-entry versions" below for what the "Since" column holds.
- **Supported PHP versions** (inside the `php-requirements` markers, plus the "valid PHP X.Y syntax" bullet and the
  `phplint` image in "Contributing"): must match "Minimum supported PHP version on this branch" in "Commands" above,
  and the newest PHP version CI checks (also in "Commands"), including the pointer telling users on an older PHP version
  which release line of this package to use instead. These sentences also name the Swoole minor line itself ("Swoole
  6.2 requires PHP 8.2 or later"), which changes when `master` moves to a new minor line even if the PHP versions
  don't.
- **Build options** ("Features that depend on build options"): a complete list of every `--enable-*`/`--with-*`
  configure option from swoole-src's `config.m4` that the stubs name, each with what it gates in PHP terms. On a
  release, diff `config.m4` between the previous and new tags and re-verify the whole list against the new tag: add an
  option that newly gates something the stubs document, drop or rename one that swoole-src dropped or renamed (leaving a
  short note that the feature is now always built in, or gone, since the version that changed it — see the OpenSSL note
  there), and fix a description that no longer matches what the option gates. Each option carries its own "(since Swoole
  X.Y.Z)" right after its name; see "Per-entry versions" below. Pure compiler/debug flags that gate nothing PHP-visible
  stay off the list. A dropped or renamed option also means rewriting every stub docblock that names it. An option that
  only compiles a copy of a standard PHP extension into Swoole under its original names (`--enable-swoole-ftp`,
  `--with-swoole-ssh2`) gets a README bullet saying so and noting any divergence from the original (such as a missing
  function), not stubs: the IDE's own stubs for that extension already cover the API, and a copy here would only produce
  duplicate-declaration warnings.
- **Per-entry versions** (the ini table's "Since" column and each build option's "(since Swoole X.Y.Z)"): every entry
  names the first release from which that entry, as written, is accurate: the directive or option exists under that
  name, with the stated type, default, and mode, or gating what the bullet says it gates. This is the same rule as
  version-anchored prose in the stubs (see "Stub-writing conventions"), applied per entry rather than to a whole list:
  never put a single version on a whole list, since most entries are older than whatever changed last. Trace each
  version through swoole-src's history (`git show vX.Y.Z:config.m4`, `git log -S`, `git tag --contains`). A release that
  leaves an entry accurate doesn't touch its version. A new entry gets the release that added it; an entry whose name,
  type, default, mode, or gating changed gets the release that changed it. A dropped entry is removed (with a history
  note where the section already has one, like the OpenSSL note).
- **"What's included"**: must still describe what's under `src/`. Update it only when a top-level file or directory
  is added, removed, or changes role.

Everything else in `README.md` (intro, installation, requirements, IDE setup, best practices, docblock conventions,
contributing, badges) is hand-written: don't rewrite it as part of a stub update or review, and keep edits inside
the derived parts to what the source actually requires — add, remove, or rename entries and fix facts, rather than
rewording entries that are still correct. When bringing the stubs up to date with a release, re-verify the derived
parts above against the new tag in full (not just the diff since the previous release — the README has drifted
before); when a deep review finds them wrong for the currently supported version, fix them.
