# CLAUDE.md

_Created: 03-07-2026 · Last updated: 2026-12-08 (trimmed to irreducible domain hazards and core pointers)_

## Core pointers

- **Canonical library:** Python (`py/sanskrit_util/__init__.py`) and JS (`js/index.mjs`) ports are behaviour-identical against `vectors/vectors.json`. Dedup map: [`SHARED_CODE.md`](https://github.com/gasyoun/github-spine/blob/main/SHARED_CODE.md).
- **PyPI:** `cdsl-sanskrit-util` (import `sanskrit_util`). PyPI lags `main` (0.12.0 vs 0.13.0 `sidecar`); out-of-estate consumers of `sanskrit_util.sidecar` need a GitHub/vendor install.
- **In-estate sibling consumption:** drop a thin re-export shim `sanskrit_util.py` loading `py/sanskrit_util/__init__.py` by relative path (example: [`SanskritLexicography/RussianTranslation/src/sanskrit_util.py`](https://github.com/gasyoun/SanskritLexicography/blob/main/RussianTranslation/src/sanskrit_util.py)). Never copy/fork the implementation, and never point new consumers at `WhitneyRoots/scripts/sanskrit_util.py` (that is the full donor copy).
- **Test commands:** `python -m pytest py/tests -q`, `cd js && npm test`, `python tools/gen_vectors.py`, `python tools/crosscheck.py`.
- **Non-API tools:** `tools/epistemic/` (epistemic registries), `tools/KeySwap/` (scholar typing toolkit; plugins under `tools/KeySwap/plugins/` are opt-in only via `--plugin` / `KEYSWAP_PLUGINS`).

## Irreducible domain hazards

- **Donor lock:** Python functions are extracted verbatim from `WhitneyRoots/scripts/sanskrit_util.py`; JS-origin helpers (`deva_to_iast`, `iast_to_devanagari`, `normalize_sanskrit`) come from WhitneyRoots `reader/reader.js` / `src/utils/linguistics.js`. Do not change shared behaviour without checking/updating the donor.
- **Five normalization keys exist on purpose:** `norm` (diacritic-insensitive search/index, NOT lexical identity), `nfold` (nasal-folded recall), `form_key` (length-preserving form comparison), `normalize_sanskrit` (lossy ASCII fold for v3-explorer parity), and SLP1-side (`slp1_norm`/`slp1_form_key`/`slp1_simplify`). Exact lexical joins use `to_slp1()`/`slp1_norm()`.
- **`form_key` nasal fold is POSITIONAL:** anusvāra folds to `m` word-finally and before labials (`p ph b bh m`), and to `n` everywhere else; final `-n` never merges into `-m`, and `ṅ/ñ/ṇ` are never rewritten to `m`. Any narrowing is a **key-era change** (affects ~12 repos): bump minor version, add cases to `STR_INPUTS` (`tools/gen_vectors.py`) and `EXOTIC` (`tools/crosscheck.py`), update the WhitneyRoots donor, and document consumer rebuilds.
- **SLP1 case is phonemic** (`R`=ṇ, `S`=ś, `T`=th). Only `slp1_simplify` folds case; every other SLP1 function preserves it.
- **`iast_to_devanagari` is a real transcode** (`slp1_to_devanagari(to_slp1(s))`); do not re-wrap `to_slp1` → `slp1_to_devanagari` or treat it as display-only.
- **Existing library APIs (do not re-roll):** `classify_german_metalanguage` + `GERMAN_*` inventories; `linkid_*` functions (locked against `TYPED_LINK_ID_GRAMMAR.md` / `kosha`).
- **KeySwap sync & cascade:** new/changed KeySwap plugins require updating `tools/KeySwap/plugins/README.md`, `tools/KeySwap/ROADMAP_KEYSWAP_V2_V3.md`, architecture memo status, root README "Related tools", and `CHANGELOG.md` in the same PR. `network_autocomplete` must cascade after offline fuzzy (never always-on network autocomplete on default startup).

_Гасунс_
