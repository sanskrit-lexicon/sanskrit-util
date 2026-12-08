"""Repository-level mechanical invariants (version sync, KeySwap plugin isolation)."""

import json
import re
from pathlib import Path

try:
    import tomllib
except ModuleNotFoundError:  # Python < 3.11
    import tomli as tomllib

REPO_ROOT = Path(__file__).resolve().parents[2]


def test_package_versions_in_sync():
    pyproject = tomllib.loads((REPO_ROOT / "py" / "pyproject.toml").read_text(encoding="utf-8"))
    py_version = pyproject["project"]["version"]

    package_json = json.loads((REPO_ROOT / "js" / "package.json").read_text(encoding="utf-8"))
    js_version = package_json["version"]

    init_text = (REPO_ROOT / "py" / "sanskrit_util" / "__init__.py").read_text(encoding="utf-8")
    match = re.search(r'^__version__\s*=\s*["\']([^"\']+)["\']', init_text, re.MULTILINE)
    assert match is not None, "__version__ not found in py/sanskrit_util/__init__.py"
    init_version = match.group(1)

    assert py_version == js_version == init_version, (
        f"Version mismatch: pyproject={py_version!r}, package.json={js_version!r}, "
        f"__init__.py={init_version!r}"
    )


def test_keyswap_plugins_never_autoload():
    plugins_dir = REPO_ROOT / "tools" / "KeySwap" / "plugins"
    manifests = sorted(plugins_dir.glob("*/manifest.json"))
    assert manifests, "Expected at least one KeySwap plugin manifest.json"
    for manifest_path in manifests:
        data = json.loads(manifest_path.read_text(encoding="utf-8"))
        assert data.get("never_autoload") is True, (
            f"{manifest_path.relative_to(REPO_ROOT)} must set 'never_autoload': true"
        )


def test_keyswap_installer_does_not_wire_plugins():
    installer = REPO_ROOT / "tools" / "KeySwap" / "packaging" / "install-windows.ps1"
    content = installer.read_text(encoding="utf-8")
    plugins_dir = REPO_ROOT / "tools" / "KeySwap" / "plugins"
    plugin_names = [p.name for p in plugins_dir.iterdir() if p.is_dir() and not p.name.startswith("__")]
    assert "plugins/" not in content and "plugins\\" not in content, (
        "install-windows.ps1 must not wire KeySwap plugins by default"
    )
    for name in plugin_names:
        assert name not in content, f"install-windows.ps1 must not reference plugin {name!r}"
