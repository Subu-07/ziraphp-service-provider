# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/). Until 1.0, minor versions
may contain breaking changes.

## [0.1.0] - 2026-12-04

### Added

- `ServiceProvider` base class with empty `register()` and `boot()`.
- `PackageDiscovery`: providers from `extra.ziraphp.providers` in installed
  packages and the root `composer.json`, with `dont-discover`.
- `ProviderManifest`: a self-refreshing PHP cache of discovered providers.
- `Config\Repository` and `ConfigInterface`: dot-notation access and typed
  getters.
- `Config\ConfigLoader` with per-environment overrides, `Config\ConfigCache`,
  and `Config\Env`.
- `Bootstrapper`: loads configuration into the container and registers
  discovered and configured providers.
