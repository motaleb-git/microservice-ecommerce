# Scripts

Utility scripts for local development, CI/CD, and operations.

## Available Scripts

| Script | Platform | Purpose |
|--------|----------|---------|
| `verify-infrastructure.ps1` | PowerShell | Verify all Docker containers are healthy |
| `verify-infrastructure.sh` | Bash | Verify all Docker containers are healthy |
| `run-tests.ps1` | PowerShell | Run PHPUnit (+ optional frontend / Playwright) |
| `run-tests.sh` | Bash | Run PHPUnit (+ optional frontend / Playwright) |

## Usage

```powershell
# PowerShell (Windows)
.\scripts\verify-infrastructure.ps1
.\scripts\run-tests.ps1
.\scripts\run-tests.ps1 -Frontend
.\scripts\run-tests.ps1 -E2E
```

```bash
# Bash (Linux/macOS)
chmod +x scripts/verify-infrastructure.sh scripts/run-tests.sh
./scripts/verify-infrastructure.sh
./scripts/run-tests.sh
./scripts/run-tests.sh --frontend
./scripts/run-tests.sh --e2e
```

Flags: `--frontend` (Vitest), `--e2e` (Playwright), `--skip-missing` (ignore suites without vendor/node_modules).

See [docs/TESTING.md](../docs/TESTING.md).

## Planned Scripts (Future Phases)

| Script | Phase | Purpose |
|--------|-------|---------|
| `setup.sh` | Phase 4+ | Initial project setup |
| `seed-dev-data.sh` | Phase 6+ | Seed development data |
