# CLAUDE.md

_Created: 03-07-2026 · Last updated: 30-11-2026 (H8660: R1 truth pass — sibling-shim pointer re-aimed, PyPI/tag lag and changelog-lint facts added; the H8042 exact-vs-folded text landed 11-11-2026 without a header bump)_

**PyPI packaging (#80, merged 22-09-2026):** the Python port publishes to PyPI as
**`cdsl-sanskrit-util`** (the `sanskrit-util` name is taken there; the import
package stays `sanskrit_util`). `pip install cdsl-sanskrit-util` is the
canonical out-of-estate consumption path; sibling re-export shims remain
fine for in-estate use. **PyPI lags the repo:** the latest release there is
0.12.0 (uploaded 22-09-2026) — `sanskrit_util.sidecar` (0.13.0) is not on
PyPI yet, so out-of-estate consumers of the sidecar gate need a vendor/GitHub
install until the next publish.

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What This Repository Is

`sanskrit-util` is the **one canonical implementation** of the Sanskrit string
helpers (IAST ⇄ SLP1 ⇄ Devanāgarī transcoding, plus normalization keys for
search/index/form-comparison) that were previously re-typed across ~20+
Sanskrit-Lexicon/CDSL repos (a census found `transcoder.py` in 62 copies /
7 versions). Consumed by other repos as a library, not run standalone. Python
and JavaScript ports are **behaviour-identical**, proved on every commit
against a shared golden-vector set. See
[`SHARED_CODE.md`](https://github.com/gasyoun/github-spine/blob/main/SHARED_CODE.md)
for the full cross-repo dedup map this repo replaces.

## Common commands

```bash
pip install -e py                     # editable Python install, from repo root
python tools/gen_vectors.py           # regenerate vectors/vectors.json + donor/set/round-trip regressions
python py/tests/test_units.py         # Python pitfall unit tests
python py/tests/test_vectors.py       # Python == golden vectors
node   js/test/vectors.test.mjs       # JS == golden vectors (== Python)
node   js/test/units.test.mjs         # JS unit tests (== Python literals)
node   js/test/global.test.mjs        # browser global build == ESM == Python (window.SanskritUtil)
node   js/build-global.mjs --check    # verify browser global build isn't stale
python tools/crosscheck.py            # adversarial Python == JS check (exotic/BOM/whitespace inputs)
python -m pytest py/tests -q          # full Python suite (as CI runs it)
cd js && npm test                     # full JS suite (as CI runs it)
```

## Key directories / files

| Path | Purpose |
|---|---|
| `py/sanskrit_util/__init__.py` | Python implementation, importable as `sanskrit_util` |
| `py/sanskrit_util/sidecar.py` | Data-layer provenance sidecar (H6979): `write_sidecar` / `validate_sidecar` / `sidecar_path_for` / `load_sidecar` — the `<layer>.meta.json` gate beside every derived layer |
| `py/tests/` | Python unit + golden-vector tests + `test_sidecar.py` (23 cases; run by pytest, no `__main__`) |
| `js/index.mjs` | JS implementation (ESM) |
| `js/sanskrit-util.global.js` | **Generated** browser global build (`window.SanskritUtil`) — do not hand-edit, see below |
| `js/test/` | JS unit + golden-vector tests |
| `vectors/vectors.json` | Golden outputs shared by both test suites — regenerate via `tools/gen_vectors.py`, don't hand-edit |
| `vectors/slp1_roundtrip_sample.txt` | 1000 real MW `<k1>` headwords used for the SLP1⇄Devanāgarī round-trip property test |
| `tools/gen_vectors.py` | Regenerates vectors + locks `SLP1_VOWELS/MARKS/CONSONANTS` against the SanskritSpellCheck `slp1util.py` donor + runs the round-trip test |
| `tools/crosscheck.py` / `tools/crosscheck_js.mjs` | Cross-language adversarial-input parity checks |
| `tools/epistemic/` | Builders for the seven epistemic sibling registries (H356) — dashboard, staleness, provenance, seeded gaps/contradictions. **Not** part of the library API |
| `tools/KeySwap/` | Optional scholar typing toolkit (AHK/PWA/Apple + Cologne check). **Not** part of the `sanskrit_util` library API / PyPI / npm |
| `tools/KeySwap/plugins/` | v3 **opt-in only** heavy packs (`offline_fuzzy` V3-2, `network_autocomplete` V3-7). Enable via `--plugin` / `KEYSWAP_PLUGINS` (id parsing only in `plugins/discovery.py`, which never imports plugin code) — never import from default `windows/KeySwap.ahk` or install scripts |

## CI workflows

| Workflow | Trigger | Purpose |
|---|---|---|
| `ci.yml` | push to `main`, PR | Installs both ports, runs Python pitfall+vector tests, regenerates `vectors.json` and the browser global build expecting **no diff** (staleness gate), runs JS tests, runs the cross-language adversarial check |
| `changelog-lint.yml` | push to `main`/`master`, PR | Two guards, copies of the github-spine changelog guard (do not fork): no duplicated entries (`scripts/changelog_duplicate_bullets.py`) and released headings are append-only (`scripts/changelog_released_headings.py`). ⚠️ the duplicate-entry job is **red on `main` since 22-11-2026** (the H8042 bullet sits twice under `[0.12.1]`, a side effect of PRs #93 + #94 both landing branch `h8042-exact-vs-folded-lookup`) — pre-existing on every PR until someone de-duplicates the changelog |
| `dependabot-auto-merge.yml` | Dependabot PRs | Auto-merges non-major dependency bumps once checks pass; majors left open for human review |
| `f821-gate.yml` | push to `main`/`master`, PR | Undefined-name (F821) ruff gate, ruff 0.16.5 pinned (H7243) |

## Conventions

- **Python functions are extracted verbatim from `WhitneyRoots/scripts/sanskrit_util.py`**
  (regression-locked against that donor) — the JS-origin helpers (`deva_to_iast`,
  `iast_to_devanagari`, `normalize_sanskrit`) come from WhitneyRoots `reader/reader.js` /
  `src/utils/linguistics.js` (the latter is now a thin re-export over this package).
  Changing shared behavior here without checking the donor risks silently diverging
  from the repo everyone else still points at.
- **Five normalization keys exist on purpose, each for a different job** — do
  not collapse them or add a sixth without reading the README's "Which key do
  I want?" and "Exact lookup vs folded recall" sections: `norm` (search/index
  lookup, diacritic-insensitive — exact *per spelling after* dropping diacritics,
  so `norm("śiva") == norm("siva")`, NOT lexical identity), `nfold` (recall
  fallback, nasal-folded), `form_key`
  (length-preserving form comparison), `normalize_sanskrit` (lossy ASCII fold,
  kept only for v3-explorer parity), plus the SLP1-side family
  (`slp1_norm`/`slp1_form_key`/`slp1_simplify`) for CDSL SLP1-native headwords.
  Exact lexical joins use `to_slp1()`/`slp1_norm()` (SLP1 case is phonemic).
- **`form_key`'s nasal fold is POSITIONAL, and changing it changes stored keys in ~12 repos.**
  Anusvāra folds to `m` word-finally (0.11.0, H3911) and before a labial `p ph b bh m`
  (0.12.0, H3975) — those are the two positions where the homorganic nasal actually *is* `m`;
  everywhere else it folds to `n` (`saṃskṛta == sanskṛta`, `saṃvatsara → sanvatsara`). Final
  `-n` is never merged into `-m` (`rājan != rājam`), and the real letters `ṅ/ñ/ṇ` are never
  rewritten to `m`. Any further narrowing is a **key-era change**: bump the minor version, add
  the case to `STR_INPUTS` in `tools/gen_vectors.py` **and** `EXOTIC` in `tools/crosscheck.py`
  (a class absent from both passes the staleness and donor gates green — that is how the 0.12.0
  edit initially moved zero of the then-611 vectors; 717 on `main` today), update the WhitneyRoots donor in the same pass,
  and write the migration note naming the consumers that must rebuild derived keys.
- **In standard SLP1, case is phonemic** (`R`=ṇ, `S`=ś, `T`=th — distinct from
  lowercase `r`/`s`/`t`). `slp1_simplify` deliberately folds these for fuzzy
  matching; every other SLP1 function preserves case. Forgetting `R`→`n` in a
  fuzzy match misreads `guṇa` (`guRa`) as `gūna`.
- **`iast_to_devanagari` is now a real transcode** (H1394, 21-07-2026): implemented
  as `slp1_to_devanagari(to_slp1(s))`, so it is virāma/mātrā aware and shares
  `slp1_to_devanagari`'s round-trip properties. It was previously a naive
  character-substitution wrong on 9 of 9 basic words — if you see a comment or
  doc elsewhere still calling it "display-only" or "broken", that's stale.
  (The same composition is the public function; do not skip `iast_to_devanagari`
  in favour of a hand-rolled `to_slp1` → `slp1_to_devanagari` wrapper.)
- **German lexicographic-apparatus detection is library API** (H2876 / changelog
  0.9.0): `classify_german_metalanguage(text)` plus the harvested
  `GERMAN_*` inventories. Do not keep a second private token table in a
  PWG/PW DE→RU/EN pipeline.
- **linkid is library API** (H3341 / changelog 0.10.0): `linkid_build_anchor_id` /
  `linkid_parse_anchor_id` / `linkid_build_target_locus` / `linkid_parse_target_locus` /
  `linkid_validate_link_record` implement Uprava's
  [`TYPED_LINK_ID_GRAMMAR.md`](https://github.com/gasyoun/Uprava/blob/main/TYPED_LINK_ID_GRAMMAR.md)
  (Type-D grammar↔non-grammar link IDs). The prefix/type/tier constants are locked
  against the spec's canonical validator, `kosha/scripts/typed_link_lint.py` +
  `concordance_core.py`, by `tools/gen_vectors.py`'s `linkid_donor_regression()` — a
  Type-D builder should call these, not re-roll the grammar per pilot. Library package
  versions are **0.13.0** (`py/pyproject.toml`, `js/package.json`, `__version__` — all
  three in sync; changelog 0.13.0 dated 2026-10-18. The `v0.13.0` tag is still not cut — the
  latest tag/release is `v0.12.1` (2026-11-18, a changelog-only cut whose `[0.12.1]` section
  sits above `[0.13.0]`; the package version stayed 0.13.0). Bump all three in the same commit.
- **`CHANGELOG.md` is queue-fed (H3355):** entries land as one file under `changelog_queue/`
  and are consumed at release-cut by `cut_release.py` — a direct bullet under `## [Unreleased]`
  is hook-blocked (see the HTML comment there).
- **Consumption in a sibling repo without publishing:** drop a small re-export
  shim named `sanskrit_util.py` that loads this package's `py/sanskrit_util/__init__.py`
  by relative path — the working example is
  [`SanskritLexicography/RussianTranslation/src/sanskrit_util.py`](https://github.com/gasyoun/SanskritLexicography/blob/main/RussianTranslation/src/sanskrit_util.py)
  (sibling load, vendored copy as CI fallback). **`WhitneyRoots/scripts/sanskrit_util.py`
  is NOT that shim** — it is the full donor copy named above; pointing a new consumer at
  it copies the implementation. Do not copy/fork the implementation into a new repo —
  that's exactly the duplication this package exists to end.

## KeySwap (tools/) — agent rules

- **Core shell stays light** (hooks + seed wordlist + Cologne link-outs). Heavy
  capabilities are plugins under `tools/KeySwap/plugins/<id>/` with
  `"never_autoload": true` — see
  [KEYSWAP_V3_PLUGIN_ARCHITECTURE.md](https://github.com/sanskrit-lexicon/sanskrit-util/blob/main/tools/KeySwap/docs/KEYSWAP_V3_PLUGIN_ARCHITECTURE.md).
- **Sync rule:** any new/changed KeySwap plugin ⇒ update
  `tools/KeySwap/plugins/README.md`, the Version 3 status row in
  `tools/KeySwap/ROADMAP_KEYSWAP_V2_V3.md`, architecture
  memo status, root README “Related tools”, and `CHANGELOG.md` in the **same PR**.
  Never wire plugins into `packaging/install-windows.ps1` or default tray without
  an explicit opt-in path.
- **V3-7 cascade:** `network_autocomplete` implies offline fuzzy first; network
  only when local is not confident. Do not reintroduce always-on network
  autocomplete on the default Startup path.

## What not to touch

- `js/sanskrit-util.global.js` — generated from `index.mjs` via
  `node js/build-global.mjs`; CI fails (`--check`) if it drifts from source.
- `vectors/vectors.json` — generated by `tools/gen_vectors.py`; hand-editing
  breaks the cross-language parity guarantee both test suites assert against.

_Гасунс_
